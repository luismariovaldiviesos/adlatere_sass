<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\PaymentHistory;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function response(Request $request)
    {
        $paymentId = (string) $request->query('id');
        $clientTxId = (string) $request->query('clientTransactionId');

        Log::info('[PAYPHONE_RESPONSE] Incoming:', [
            'id' => $paymentId,
            'clientTransactionId' => $clientTxId,
        ]);

        if ($paymentId === '' || $clientTxId === '') {
            $errorMsg = $request->query('msg') ?? $request->query('message');

            if ($errorMsg) {
                return redirect('/')->with('error', 'Payphone: ' . urldecode($errorMsg));
            }

            return redirect('/')->with('error', 'Respuesta de pago inválida.');
        }

        $tenantId = $this->tenantIdFromReference($clientTxId);
        $tenant = $tenantId ? Tenant::find($tenantId) : null;

        if (!$tenant) {
            return redirect('/')->with('error', 'Tenant no encontrado.');
        }

        $payphone = new \App\Services\Payments\PayphoneService();
        $verification = $payphone->confirmPayment($paymentId, $clientTxId);

        if (!$verification['success']) {
            Log::error('[PAYMENT_VERIFY_ERROR]', [
                'tenant' => $tenant->id,
                'paymentId' => $paymentId,
                'message' => $verification['message'] ?? 'Error desconocido',
            ]);

            return redirect('/')->with('error', 'No se pudo verificar el pago con Payphone. No se activó el espacio.');
        }

        $payphoneData = $verification['data'] ?? [];

        if (!$payphone->isApproved($payphoneData)) {
            Log::warning('[PAYMENT_NOT_APPROVED]', [
                'tenant' => $tenant->id,
                'paymentId' => $paymentId,
                'statusCode' => $payphoneData['statusCode'] ?? null,
                'transactionStatus' => $payphoneData['transactionStatus'] ?? null,
            ]);

            return redirect('/')->with('error', 'El pago no fue aprobado por Payphone.');
        }

        $paidAmount = (int) ($payphoneData['amount'] ?? 0);
        $expectedAmount = (int) round(((float) $tenant->amount) * 100);

        if ($paidAmount > 0 && $expectedAmount > 0 && $paidAmount !== $expectedAmount) {
            Log::error('[PAYMENT_AMOUNT_MISMATCH]', [
                'tenant' => $tenant->id,
                'paymentId' => $paymentId,
                'paid' => $paidAmount,
                'expected' => $expectedAmount,
            ]);

            return redirect('/')->with('error', 'El monto pagado no coincide con el plan. Contacta a soporte.');
        }

        $returnedClientTxId = (string) ($payphoneData['clientTransactionId'] ?? $clientTxId);
        if ($returnedClientTxId !== $clientTxId) {
            Log::error('[PAYMENT_REFERENCE_MISMATCH]', [
                'tenant' => $tenant->id,
                'paymentId' => $paymentId,
                'expected' => $clientTxId,
                'returned' => $returnedClientTxId,
            ]);

            return redirect('/')->with('error', 'La referencia del pago no coincide. Contacta a soporte.');
        }

        try {
            $existingPayment = PaymentHistory::where('stripe_id', $paymentId)->first();

            if (!$existingPayment) {
                PaymentHistory::create([
                    'tenant_id' => $tenant->id,
                    'amount' => $paidAmount ?: ($tenant->amount ? (int) round($tenant->amount * 100) : 0),
                    'stripe_id' => $paymentId,
                    'payment_data' => array_merge([
                        'clientTransactionId' => $clientTxId,
                        'gateway' => 'payphone',
                    ], $payphoneData),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('[PAYMENT_HISTORY_ERROR]', [
                'tenant' => $tenant->id,
                'paymentId' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return redirect('/')->with('error', 'El pago se verificó, pero no se pudo registrar. Contacta a soporte.');
        }

        if ((int) $tenant->status === 1) {
            if ($existingPayment) {
                return redirect($this->tenantUrl(optional($tenant->domains->first())->domain, '/dash'))
                    ->with('success', 'Este pago ya fue registrado.');
            }

            $plan = $this->planForTenant($tenant);
            $days = $plan ? $plan->durationDays() : 30;
            $currentBillDate = $tenant->bill_date
                ? \Carbon\Carbon::parse($tenant->bill_date)
                : now();
            $newBillDate = $currentBillDate->gt(now())
                ? $currentBillDate->copy()->addDays($days)
                : now()->addDays($days);

            $tenant->update([
                'bill_date' => $newBillDate,
                'last_payment_date' => now(),
                'next_payment_due' => $newBillDate,
            ]);

            Log::info('[PAYMENT_SUCCESS] Renewal Complete. New bill date: ' . $newBillDate);

            return redirect($this->tenantUrl(optional($tenant->domains->first())->domain, '/dash'))
                ->with('success', 'Tu suscripción ha sido renovada hasta el ' . $newBillDate->format('d/m/Y'));
        }

        return $this->finalizePendingTenant($tenant);
    }

    public function cancel(Request $request)
    {
        return redirect('/')->with('error', 'El proceso de pago fue cancelado.');
    }

    /**
     * Genera un link de pago de Payphone para renovar una suscripción existente.
     */
    public function createRenewal($tenantId)
    {
        Log::info('[RENEWAL_START] Attempt for tenant: ' . $tenantId);
        $tenant = Tenant::findOrFail($tenantId);
        
        $plan = $this->planForTenant($tenant);
        $amount = $plan ? (float) $plan->price : 0;

        if ($amount <= 0) {
            Log::warning('[RENEWAL_ERROR] Plan price not found or 0', [
                'tenant' => $tenant->id,
                'plan' => $tenant->suscription_type,
            ]);

            return back()->with('error', "No se pudo determinar el precio para el plan: {$tenant->suscription_type}. Contacta a soporte.");
        }

        $paymentGateway = new \App\Services\Payments\PayphoneService();
        $clientTxId = substr($tenant->id, 0, 35) . '---' . time();

        $pending = $tenant->pending_data;
        if (is_string($pending)) {
            $pending = json_decode($pending, true);
        }

        $clientData = [
            'email' => $pending['admin_email'] ?? ($tenant->email ?? 'pago@adlatere.ec'),
            'phone' => $pending['admin_phone'] ?? null,
            'ci' => $pending['admin_ci'] ?? null,
            'name' => $tenant->name,
            'reference' => 'Renovación Adlatere - ' . $tenant->suscription_type,
        ];

        $response = $paymentGateway->preparePayment($amount, $clientTxId, $clientData);

        if ($response['success']) {
            return view('payments.redirect', ['url' => $response['url']]);
        }

        return back()->with('error', 'Error del pasarela de pago: ' . ($response['message'] ?? 'Desconocido'));
    }

    public function simulate(Request $request)
    {
        $reference = (string) $request->query('reference');
        $tenant = $this->tenantFromSimulationReference($reference);

        if (!$tenant) {
            return redirect('/')->with('error', 'No se encontró un plan de prueba válido para simular.');
        }

        if ((int) $tenant->status === 1) {
            return redirect($this->tenantUrl(optional($tenant->domains->first())->domain, '/dash'))
                ->with('success', 'Este espacio ya está activo.');
        }

        $plan = $this->planForTenant($tenant);

        return view('payments.paypal-simulate', [
            'tenant' => $tenant,
            'reference' => $reference,
            'amount' => $plan ? (float) $plan->price : 0,
        ]);
    }

    public function simulateApprove(Request $request)
    {
        $reference = (string) $request->input('reference');
        $tenant = $this->tenantFromSimulationReference($reference);

        if (!$tenant) {
            return redirect('/')->with('error', 'No se encontró un plan de prueba válido para simular.');
        }

        if ((int) $tenant->status === 1) {
            return redirect($this->tenantUrl(optional($tenant->domains->first())->domain, '/dash'))
                ->with('success', 'Este espacio ya está activo.');
        }

        $paymentId = 'SIM-' . strtoupper(substr(hash('sha256', $reference . microtime(true)), 0, 18));

        return $this->completeTenantPayment($tenant, 'simulator', $paymentId, [
            'gateway' => 'simulator',
            'reference' => $reference,
            'simulated' => true,
        ]);
    }

    public function paypalReturn(Request $request)
    {
        $reference = (string) $request->query('reference');
        $orderId = (string) ($request->query('token') ?: $request->query('order'));
        $tenantId = $this->tenantIdFromReference($reference);
        $tenant = $tenantId ? Tenant::find($tenantId) : null;

        if (!$tenant) {
            return redirect('/')->with('error', 'No se encontró el despacho asociado al pago.');
        }

        if (!$orderId) {
            return redirect('/')->with('error', 'PayPal no devolvió el identificador de la orden.');
        }

        $paypal = new \App\Services\Payments\PayPalService();
        $capture = $paypal->captureOrder($orderId);

        if (!$capture['success']) {
            Log::error('[PAYPAL_RETURN_ERROR]', [
                'tenant' => $tenant->id,
                'order' => $orderId,
                'message' => $capture['message'] ?? 'Error desconocido',
            ]);

            return redirect('/')->with('error', $capture['message'] ?? 'No se pudo confirmar el pago con PayPal.');
        }

        return $this->completeTenantPayment($tenant, 'paypal', $orderId, [
            'gateway' => 'paypal',
            'reference' => $reference,
            'capture' => $capture['data'] ?? [],
        ]);
    }

    public function paypalCancel(Request $request)
    {
        return redirect('/')->with('error', 'El pago con PayPal fue cancelado.');
    }

    public function registrationComplete($tenantId)
    {
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            return redirect('/')->with('error', 'No se encontró el despacho registrado.');
        }

        $domain = optional($tenant->domains->first())->domain;

        if (!$domain) {
            return redirect('/')->with('error', 'El despacho no tiene un dominio configurado.');
        }

        $hosts = app(\App\Services\LocalHostsService::class)->ensure($domain);

        if ($hosts['ok'] || !app()->environment('local')) {
            return redirect($this->tenantUrl($domain, '/login'))
                ->with('success', 'Tu espacio está listo. Inicia sesión.');
        }

        $scriptUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'registration.hostsScript',
            now()->addHours(4),
            ['domain' => request()->getHost(), 'tenant' => $tenant->id]
        );

        return view('registro.tenant-listo', [
            'tenant' => $tenant,
            'domain' => $domain,
            'hostsEntry' => $hosts['entry'],
            'hostsPath' => $hosts['hosts_path'],
            'scriptUrl' => $scriptUrl,
        ]);
    }

    public function hostsScript(Request $request, $tenantId)
    {
        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            abort(404);
        }

        $domain = optional($tenant->domains->first())->domain;
        if (!$domain) {
            abort(404);
        }

        $content = app(\App\Services\LocalHostsService::class)->scriptFor($domain);
        $filename = 'hosts-' . preg_replace('/[^a-z0-9_-]/i', '-', $tenant->id) . '.bat';

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, ['Content-Type' => 'application/octet-stream']);
    }

    private function tenantIdFromReference(string $reference): ?string
    {
        if ($reference === '') {
            return null;
        }

        $delimiter = strpos($reference, '---');

        return $delimiter === false ? $reference : substr($reference, 0, $delimiter);
    }

    private function tenantFromSimulationReference(string $reference): ?Tenant
    {
        $tenantId = $this->tenantIdFromReference($reference);
        $tenant = $tenantId ? Tenant::find($tenantId) : null;

        if (!$tenant) {
            return null;
        }

        $plan = $this->planForTenant($tenant);

        if (!$plan || !$plan->usesSimulator()) {
            Log::warning('[SIMULATION_REJECTED]', [
                'tenant' => $tenant->id,
                'plan' => $tenant->suscription_type,
            ]);

            return null;
        }

        return $tenant;
    }

    private function planForTenant(Tenant $tenant): ?Plan
    {
        $plan = Plan::where('name', $tenant->suscription_type)->first();

        if (!$plan) {
            $plan = Plan::where('name', 'LIKE', $tenant->suscription_type)->first();
        }

        return $plan;
    }

    private function finalizePendingTenant(Tenant $tenant)
    {
        $pending = $tenant->pending_data;
        if (is_string($pending)) {
            $pending = json_decode($pending, true);
        }

        if ($pending && is_array($pending)) {
            $setupService = new \App\Services\TenantSetupService();
            $success = $setupService->finalize($tenant, $pending);

            if (!$success) {
                return redirect('/')->with('error', 'Pago procesado, pero hubo un error configurando tu sistema. Contacta a soporte.');
            }
        } else {
            Log::warning('[PAYMENT_SUCCESS] No pending data found for registration tenant: ' . $tenant->id);
            $tenant->update(['status' => 1]);
        }

        $domain = optional($tenant->domains->first())->domain;

        if (app()->environment('local') && $domain) {
            $hosts = app(\App\Services\LocalHostsService::class)->ensure($domain);
            if (!$hosts['ok']) {
                return redirect()->route('registration.complete', [
                    'domain' => request()->getHost(),
                    'tenant' => $tenant->id,
                ]);
            }
        }

        Log::info('[PAYMENT_SUCCESS] Registration Process Finished. Redirecting user.');

        return redirect($this->tenantUrl($domain, '/login'))
            ->with('success', 'Pago exitoso. ¡Bienvenido!');
    }

    private function completeTenantPayment(Tenant $tenant, string $gateway, string $paymentId, array $paymentData = [])
    {
        try {
            \App\Models\PaymentHistory::firstOrCreate(
                ['stripe_id' => $paymentId],
                [
                    'tenant_id' => $tenant->id,
                    'amount' => $tenant->amount ? $tenant->amount * 100 : 0,
                    'payment_data' => $paymentData,
                ]
            );
        } catch (\Throwable $e) {
            Log::error('[PAYMENT_HISTORY_ERROR]', ['tenant' => $tenant->id, 'error' => $e->getMessage()]);
        }

        if ((int) $tenant->status === 1) {
            $currentBillDate = $tenant->bill_date
                ? \Carbon\Carbon::parse($tenant->bill_date)
                : now();

            $newBillDate = $currentBillDate->gt(now())
                ? $currentBillDate->addMonth()
                : now()->addMonth();

            $tenant->update([
                'bill_date' => $newBillDate,
                'last_payment_date' => now(),
                'next_payment_due' => $newBillDate,
            ]);

            $domain = optional($tenant->domains->first())->domain;

            return redirect($this->tenantUrl($domain, '/dash'))
                ->with('success', 'Tu suscripción ha sido renovada hasta el ' . $newBillDate->format('d/m/Y'));
        }

        $pending = $tenant->pending_data;
        if (is_string($pending)) {
            $pending = json_decode($pending, true);
        }

        if ($pending && is_array($pending)) {
            $setup = new \App\Services\TenantSetupService();
            if (!$setup->finalize($tenant, $pending)) {
                return redirect('/')->with('error', 'Pago procesado, pero no se pudo configurar el sistema. Contacta a soporte.');
            }
        } else {
            Log::warning('[PAYMENT_COMPLETE] Tenant sin pending_data: ' . $tenant->id);
            $tenant->update(['status' => 1]);
        }

        $domain = optional($tenant->domains->first())->domain;

        if (app()->environment('local') && $domain) {
            $hosts = app(\App\Services\LocalHostsService::class)->ensure($domain);
            if (!$hosts['ok']) {
                return redirect()->route('registration.complete', [
                    'domain' => request()->getHost(),
                    'tenant' => $tenant->id,
                ]);
            }
        }

        return redirect($this->tenantUrl($domain, '/login'))
            ->with('success', 'Pago exitoso. Tu espacio está listo.');
    }

    private function tenantUrl(?string $domain, string $path = ''): string
    {
        if (!$domain) {
            return url($path ?: '/');
        }

        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME)
            ?: (request()->isSecure() ? 'https' : 'http');

        return $scheme . '://' . $domain . $path;
    }
}
