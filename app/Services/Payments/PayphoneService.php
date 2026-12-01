<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayphoneService implements PaymentGatewayInterface
{
    protected $baseUrl;
    protected $token;
    protected $storeId;

    public function __construct()
    {
        $this->baseUrl = 'https://pay.payphonetodoesposible.com/api';
        $this->token = config('services.payphone.token');
        $this->storeId = config('services.payphone.store_id');
    }

    public function preparePayment(float $amount, string $reference, array $clientData): array
    {
        if (empty($this->token)) {
            return [
                'success' => false,
                'message' => 'Payphone no está configurado: falta PAYPHONE_TOKEN.',
            ];
        }

        if ($amount <= 0) {
            return [
                'success' => false,
                'message' => 'Payphone no procesa montos menores o iguales a cero.',
            ];
        }

        $amountInCents = (int) round($amount * 100);

        $cleanPhone = preg_replace('/[^0-9]/', '', $clientData['phone'] ?? '');

        if (str_starts_with($cleanPhone, '0') && strlen($cleanPhone) === 10) {
            $cleanPhone = '593' . substr($cleanPhone, 1);
        }

        if (!str_starts_with($cleanPhone, '593') && strlen($cleanPhone) === 9) {
            $cleanPhone = '593' . $cleanPhone;
        }

        $documentId = preg_replace('/[^0-9]/', '', $clientData['ci'] ?? '');
        $identificationType = strlen($documentId) === 13 ? 2 : 1;

        $baseUrl = rtrim((string) config('app.url'), '/');

        if (!app()->environment('local') && !str_starts_with($baseUrl, 'https://')) {
            $baseUrl = 'https://' . preg_replace('#^https?://#', '', $baseUrl);
        }

        $responseUrl = $baseUrl . '/payment/response';
        $cancellationUrl = $baseUrl . '/payment/cancel';

        $payload = [
            'amount' => $amountInCents,
            'amountWithoutTax' => $amountInCents,
            'amountWithTax' => 0,
            'tax' => 0,
            'service' => 0,
            'tip' => 0,
            'clientTransactionId' => $reference,
            'reference' => $clientData['reference'] ?? 'Suscripción Adlatere',
            'currency' => 'USD',
            'responseUrl' => $responseUrl,
            'cancellationUrl' => $cancellationUrl,
            'email' => $clientData['email'],
            'lang' => 'es',
            'timeZone' => -5,
        ];

        if (strlen($cleanPhone) >= 10) {
            $payload['phoneNumber'] = '+' . $cleanPhone;
        }

        if ($documentId !== '') {
            $payload['documentId'] = $documentId;
            $payload['identificationType'] = $identificationType;
        }

        if (!empty($this->storeId)) {
            $payload['storeId'] = $this->storeId;
        } else {
            Log::warning('[PAYPHONE_CONFIG] PAYPHONE_STORE_ID no está configurado.');
        }

        Log::info('[PAYPHONE_REQUEST] Preparando pago', [
            'clientTransactionId' => $reference,
            'amount' => $amountInCents,
            'responseUrl' => $responseUrl,
            'storeId_configured' => !empty($this->storeId),
        ]);

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(30)
                ->post("{$this->baseUrl}/button/Prepare", $payload);

            if ($response->successful()) {
                $data = $response->json();
                $url = $data['payWithCard'] ?? ($data['payWithPayPhone'] ?? null);

                if (!$url) {
                    Log::error('[PAYPHONE_RESPONSE] Sin URL de pago', ['body' => $response->body()]);

                    return [
                        'success' => false,
                        'message' => 'Payphone no devolvió una URL de pago.',
                    ];
                }

                Log::info('[PAYPHONE_RESPONSE] Pago preparado', [
                    'paymentId' => $data['paymentId'] ?? null,
                ]);

                return [
                    'success' => true,
                    'paymentId' => $data['paymentId'] ?? null,
                    'url' => $url,
                    'message' => 'Payment prepared successfully',
                ];
            }

            Log::error('[PAYPHONE_RESPONSE] Error:', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'message' => 'Error comunicando con Payphone: ' . $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('[PAYPHONE_EXCEPTION]', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Error de conexión con Payphone: ' . $e->getMessage(),
            ];
        }
    }

    public function confirmPayment(string $id, string $clientTxId): array
    {
        if (empty($this->token)) {
            return [
                'success' => false,
                'message' => 'Payphone no está configurado: falta PAYPHONE_TOKEN.',
            ];
        }

        try {
            $response = Http::withToken($this->token)
                ->acceptJson()
                ->timeout(30)
                ->post("{$this->baseUrl}/button/V2/Confirm", [
                    'id' => (int) $id,
                    'clientTxId' => $clientTxId,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('[PAYPHONE_CONFIRM] Respuesta', [
                    'statusCode' => $data['statusCode'] ?? null,
                    'transactionStatus' => $data['transactionStatus'] ?? null,
                    'clientTransactionId' => $data['clientTransactionId'] ?? null,
                ]);

                return [
                    'success' => true,
                    'data' => $data,
                ];
            }

            Log::error('[PAYPHONE_CONFIRM] Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'message' => 'Error confirmando el pago: ' . $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('[PAYPHONE_CONFIRM] Excepción', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Error de conexión confirmando el pago: ' . $e->getMessage(),
            ];
        }
    }

    public function isApproved(array $data): bool
    {
        return (int) ($data['statusCode'] ?? 0) === 3
            || strcasecmp((string) ($data['transactionStatus'] ?? ''), 'Approved') === 0;
    }
}
