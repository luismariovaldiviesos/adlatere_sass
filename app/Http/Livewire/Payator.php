<?php

namespace App\Http\Livewire;

use Carbon\Carbon;
use App\Models\Plan;
use App\Models\Tenant;
use Livewire\Component;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

// Placeholder for VerifyEmail if it doesn't exist yet, avoiding verify error.
// If User wants it, we'll create the Mailable later.
// use App\Mail\VerifyEmail; 

class Payator extends Component
{
    public $plans;
    public $selectedPlan;
    public $name; // Admin User Name
    public $email;
    public $password;
    public $password_confirmation;
    public $company_name; // Mapped to storename/name in Tenant
    public $storename; // Legacy variable from facta, we'll use consistent naming or map it.
    public $tenant_id; // Subdomain
    public $amount;
    public $description;
    public $ci;
    public $phone;
    public $paymentUrl = null;

    protected $rules = [
        'company_name' => 'required|string|min:3|max:255',
        'name' => 'nullable|string|min:3|max:255',
        'tenant_id' => 'required|string|alpha_dash|min:3|max:50|unique:tenants,id',
        'email' => 'required|email|max:255',
        'password' => 'required|string|min:8|confirmed',
        'ci' => 'required|string|min:10|max:13',
        'phone' => 'nullable|string|max:15',
    ];

    public function mount()
    {
        $this->plans = Plan::orderBy('price', 'asc')->get();
        // Default to first plan or logic to select
        if($this->plans->count() > 0) {
            $this->selectPlan($this->plans->first()->id);
        }
    }

    public function updatedTenantId($value)
    {
        $this->tenant_id = Str::slug($value);
    }

    public function selectPlan($planId)
    {
        $plan = $this->plans->find($planId);
        if ($plan) {
            $this->selectedPlan = $plan;
            $this->amount = $plan->price;
            $this->description = "Suscripción al plan " . $plan->name;
            $this->dispatchBrowserEvent('open-modal');
        }
    }

    public function register()
    {
        $this->validate();
        
        Log::info('Register Attempt', [
            'plan' => $this->selectedPlan->name ?? 'None',
            'amount' => $this->amount,
            'tenant' => $this->tenant_id
        ]);

        try {
            // 1. Create Tenant (Pending Payment/Activation)
            // 'status' => 0 (Inactive) until payment is confirmed
            $tenant = Tenant::create([
                'id' => $this->tenant_id,
                'name' => $this->company_name,
                'suscription_type' => $this->selectedPlan->name ?? 'Demo',
                'amount' => $this->amount ?? 0,
                'bill_date' => Carbon::now()->addDays($this->daysToAdd()),
                'status' => 0 // Inactive
            ]);
            
            // 2. Create Domain (Dynamic Host)
            $host = request()->getHost();
            $domain = $this->tenant_id . '.' . $host; 
            $tenant->domains()->create(['domain' => $domain]);

            // 3. PERSIST DATA FOR LATER (Post-Payment Setup)
            // We store critical registration data to create the admin user ONLY after payment.
            $tenant->update([
                'pending_data' => [
                    'admin_name' => $this->name ?: null,
                    'admin_email' => $this->email,
                    'admin_password' => $this->password, // Will be hashed during actual user creation
                    'admin_ci' => $this->ci,
                    'admin_phone' => $this->phone,
                    'company_name' => $this->company_name,
                    'domain' => $domain
                ]
            ]);

            $shortTenant = substr($this->tenant_id, 0, 35);
            $reference = $shortTenant . '---' . time();

            // 4. Los planes gratuitos usan el simulador; los pagados van a Payphone.
            if ($this->amount > 0) {
                try {
                    $paymentService = new \App\Services\Payments\PayphoneService();

                    $response = $paymentService->preparePayment(
                        $this->amount,
                        $reference,
                        [
                            'email' => $this->email,
                            'phone' => $this->phone,
                            'ci' => $this->ci,
                            'name' => $this->company_name,
                            'reference' => 'Adlatere - ' . ($this->selectedPlan->name ?? 'Plan'),
                        ]
                    );

                    if ($response['success']) {
                        Log::info('Payment URL Generated', ['url' => $response['url']]);
                        $this->paymentUrl = $response['url'];
                        $this->dispatchBrowserEvent('init-payment', ['url' => $response['url']]);
                        return;
                    }

                    $tenant->delete();
                    $this->addError('tenant_id', 'Error iniciando pago: ' . $response['message']);
                    return;
                } catch (\Exception $e) {
                    $tenant->delete();
                    $this->addError('tenant_id', 'Error de Conexión Pago: ' . $e->getMessage());
                    return;
                }
            }

            $this->paymentUrl = route('payment.simulate', [
                'domain' => request()->getHost(),
                'reference' => $reference,
            ]);
            $this->dispatchBrowserEvent('init-payment', ['url' => $this->paymentUrl]);
            return;

        } catch (\Exception $e) {
            $this->addError('tenant_id', 'Error: ' . $e->getMessage());
        }
    }

    function daysToAdd()
    {
        if (empty($this->selectedPlan)) {
            return 0;
        }

        return $this->selectedPlan->durationDays();
    }

    public function render()
    {
        return view('livewire.payator');
    }
}
