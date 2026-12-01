<?php

namespace Tests\Feature;

use App\Services\Payments\PayphoneService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayphoneServiceTest extends TestCase
{
    public function test_prepare_payment_sends_payphone_production_payload()
    {
        config([
            'app.url' => 'https://adlatere.facta.ec',
            'services.payphone.token' => 'test-token',
            'services.payphone.store_id' => 'test-store',
        ]);

        Http::fake([
            'pay.payphonetodoesposible.com/api/button/Prepare' => Http::response([
                'paymentId' => 'PAY-123',
                'payWithCard' => 'https://pay.payphonetodoesposible.com/card/PAY-123',
                'payWithPayPhone' => 'https://pay.payphonetodoesposible.com/phone/PAY-123',
            ]),
        ]);

        $result = (new PayphoneService())->preparePayment(1.00, 'tenant---123', [
            'email' => 'cliente@example.com',
            'phone' => '0991234567',
            'ci' => '1712345678',
            'reference' => 'Prueba Adlatere',
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame('https://pay.payphonetodoesposible.com/card/PAY-123', $result['url']);

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://pay.payphonetodoesposible.com/api/button/Prepare'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $data['amount'] === 100
                && $data['amountWithoutTax'] === 100
                && $data['storeId'] === 'test-store'
                && $data['clientTransactionId'] === 'tenant---123'
                && $data['responseUrl'] === 'https://adlatere.facta.ec/payment/response'
                && $data['phoneNumber'] === '+593991234567';
        });
    }

    public function test_confirm_payment_uses_v2_endpoint_and_detects_approval()
    {
        config([
            'services.payphone.token' => 'test-token',
            'services.payphone.store_id' => 'test-store',
        ]);

        Http::fake([
            'pay.payphonetodoesposible.com/api/button/V2/Confirm' => Http::response([
                'statusCode' => 3,
                'transactionStatus' => 'Approved',
                'amount' => 100,
                'clientTransactionId' => 'tenant---123',
            ]),
        ]);

        $service = new PayphoneService();
        $result = $service->confirmPayment('12345', 'tenant---123');

        $this->assertTrue($result['success']);
        $this->assertTrue($service->isApproved($result['data']));

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === 'https://pay.payphonetodoesposible.com/api/button/V2/Confirm'
                && $data['id'] === 12345
                && $data['clientTxId'] === 'tenant---123';
        });
    }
}
