<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoMoPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_momo_payment_locks_net_invoice_amount_and_signs_request(): void
    {
        [$tenant, $invoiceId] = $this->seedInvoiceForTenant(depositOffset: 500000);
        // Gross = 2.600.000 + (100 * 3.500) + (4 * 15.000) + 80.000 = 3.090.000 ₫.
        // Net after deposit offset (500.000 ₫) = 2.590.000 ₫.

        Http::fake([
            'https://test-payment.momo.vn/v2/gateway/api/create' => function (ClientRequest $request) {
                $body = $request->data();
                $expectedRawHash = implode('&', [
                    'accessKey='.config('services.momo.access_key'),
                    'amount=2590000',
                    'extraData='.$body['extraData'],
                    'ipnUrl='.config('services.momo.ipn_url'),
                    'orderId='.$body['orderId'],
                    'orderInfo='.$body['orderInfo'],
                    'partnerCode='.config('services.momo.partner_code'),
                    'redirectUrl='.config('services.momo.redirect_url'),
                    'requestId='.$body['requestId'],
                    'requestType=captureWallet',
                ]);
                $expectedSignature = hash_hmac('sha256', $expectedRawHash, (string) config('services.momo.secret_key'));
                $this->assertSame($expectedSignature, $body['signature']);
                $this->assertSame(2590000, $body['amount']);

                return Http::response([
                    'partnerCode' => $body['partnerCode'],
                    'orderId' => $body['orderId'],
                    'requestId' => $body['requestId'],
                    'amount' => 2590000,
                    'resultCode' => 0,
                    'message' => 'Thành công.',
                    'payUrl' => 'https://test-payment.momo.vn/v2/gateway/pay?t=sample',
                    'deeplink' => 'momo://app?action=payWithApp&amount=2590000',
                    'qrCodeUrl' => 'https://test-payment.momo.vn/qr/sample',
                    'shortLink' => 'https://test-payment.momo.vn/s/sample',
                ], 200);
            },
        ]);

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson("/api/v1/tenant/invoices/{$invoiceId}/momo/create")
            ->assertOk()
            ->assertJsonPath('amount', 2590000)
            ->assertJsonPath('pay_url', 'https://test-payment.momo.vn/v2/gateway/pay?t=sample')
            ->assertJsonPath('deeplink', 'momo://app?action=payWithApp&amount=2590000')
            ->assertJsonPath('qr_code_url', 'https://test-payment.momo.vn/qr/sample')
            ->assertJsonStructure(['order_id', 'request_id', 'order_info']);
    }

    public function test_query_momo_marks_invoice_paid_when_gateway_returns_success(): void
    {
        [$tenant, $invoiceId] = $this->seedInvoiceForTenant();
        $orderId = 'NT'.$invoiceId.'_1700000000';
        DB::table('rental_invoices')->where('id', $invoiceId)->update(['payment_reference' => $orderId]);

        Http::fake([
            'https://test-payment.momo.vn/v2/gateway/api/query' => Http::response([
                'partnerCode' => config('services.momo.partner_code'),
                'orderId' => $orderId,
                'requestId' => $orderId.'_Q',
                'extraData' => '',
                'amount' => 3090000,
                'transId' => 4099887766,
                'payType' => 'qr',
                'resultCode' => 0,
                'message' => 'Thành công.',
            ], 200),
        ]);

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->postJson("/api/v1/tenant/invoices/{$invoiceId}/momo/query", ['order_id' => $orderId])
            ->assertOk()
            ->assertJsonPath('paid', true)
            ->assertJsonPath('invoice.payment_method', 'momo')
            ->assertJsonPath('invoice.payment_reference', '4099887766');

        $this->assertDatabaseHas('rental_invoices', [
            'id' => $invoiceId,
            'payment_method' => 'momo',
            'payment_reference' => '4099887766',
            'paid_by_user_id' => $tenant->id,
        ]);
    }

    public function test_momo_ipn_validates_signature_and_settles_invoice_idempotently(): void
    {
        [$tenant, $invoiceId] = $this->seedInvoiceForTenant();
        $orderId = 'NT'.$invoiceId.'_1700000123';
        $extraData = base64_encode(json_encode(['invoice_id' => $invoiceId, 'user_id' => $tenant->id], JSON_THROW_ON_ERROR));

        $payload = [
            'partnerCode' => (string) config('services.momo.partner_code'),
            'orderId' => $orderId,
            'requestId' => $orderId.'_R',
            'amount' => 3090000,
            'orderInfo' => 'Thanh toan tien phong P901',
            'orderType' => 'momo_wallet',
            'transId' => 9988776655,
            'resultCode' => 0,
            'message' => 'Thành công.',
            'payType' => 'qr',
            'responseTime' => 1700000200000,
            'extraData' => $extraData,
        ];

        // Chữ ký sai -> bị từ chối 400.
        $this->postJson('/api/v1/payments/momo/ipn', $payload + ['signature' => 'invalid-signature'])
            ->assertStatus(400);

        $rawHash = implode('&', [
            'accessKey='.config('services.momo.access_key'),
            'amount='.$payload['amount'],
            'extraData='.$payload['extraData'],
            'message='.$payload['message'],
            'orderId='.$payload['orderId'],
            'orderInfo='.$payload['orderInfo'],
            'orderType='.$payload['orderType'],
            'partnerCode='.$payload['partnerCode'],
            'payType='.$payload['payType'],
            'requestId='.$payload['requestId'],
            'responseTime='.$payload['responseTime'],
            'resultCode='.$payload['resultCode'],
            'transId='.$payload['transId'],
        ]);
        $signature = hash_hmac('sha256', $rawHash, (string) config('services.momo.secret_key'));

        $this->postJson('/api/v1/payments/momo/ipn', $payload + ['signature' => $signature])
            ->assertNoContent();

        $this->assertDatabaseHas('rental_invoices', [
            'id' => $invoiceId,
            'payment_method' => 'momo',
            'payment_reference' => '9988776655',
            'paid_by_user_id' => $tenant->id,
        ]);
    }

    /** @return array{0: User, 1: int} */
    private function seedInvoiceForTenant(int $depositOffset = 0): array
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = new User;
        $tenant->full_name = 'Tenant MoMo';
        $tenant->email = 'momo-tenant@example.test';
        $tenant->password = Hash::make('Secret1234!');
        $tenant->role = 'user';
        $tenant->is_active = true;
        $tenant->save();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy M',
            'code' => 'P901',
            'rent' => 2600000,
            'electricity_rate' => 3500,
            'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        $this->post('/rentals/leases', [
            'room_id' => $roomId,
            'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(10)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(),
            'deposit' => 2600000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId,
            'period' => today()->format('Y-m'),
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 100,
            'water' => 4,
            'service_cost' => 80000,
        ])->assertSessionHasNoErrors();
        $invoiceId = (int) DB::table('rental_invoices')->value('id');

        if ($depositOffset > 0) {
            DB::table('rental_invoices')->where('id', $invoiceId)->update(['deposit_offset_amount' => $depositOffset]);
        }

        return [$tenant, $invoiceId];
    }
}
