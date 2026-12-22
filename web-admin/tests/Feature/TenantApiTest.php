<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_login_returns_read_and_write_access_for_the_app(): void
    {
        $tenant = $this->tenant();

        $response = $this->postJson('/api/v1/tenant/login', [
            'email' => 'tenant@example.test',
            'password' => 'tenant-password',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->withToken($response->json('token'))->getJson('/api/v1/tenant/overview')->assertOk();
        $this->assertContains('tenant:read', $tenant->tokens()->first()->abilities);
        $this->assertContains('tenant:write', $tenant->tokens()->first()->abilities);
    }

    public function test_read_only_tenant_token_cannot_write_and_forbidden_actions_do_not_revoke_it(): void
    {
        $tenant = $this->tenant();
        $token = $tenant->createToken('read-only-app', ['tenant:read'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/tenant/overview')->assertOk();
        $this->withToken($token)->postJson('/api/v1/tenant/logout')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/tenant/overview')->assertOk();
    }

    public function test_tenant_api_requires_a_valid_token(): void
    {
        $this->getJson('/api/v1/tenant/overview')->assertUnauthorized();
    }

    public function test_expo_web_development_origin_can_call_the_api(): void
    {
        $this->withHeaders([
            'Origin' => 'http://localhost:8081',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/v1/tenant/login')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8081');
    }

    public function test_admin_created_rental_data_is_visible_in_the_tenant_app_api(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy API', 'code' => 'P101', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(30)->toDateString(),
            'ends_on' => today()->addMonths(3)->toDateString(), 'deposit' => 2500000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();
        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId, 'period' => today()->format('Y-m'), 'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 100, 'water' => 4, 'service_cost' => 80000,
        ])->assertSessionHasNoErrors();

        $login = $this->postJson('/api/v1/tenant/login', [
            'email' => $tenant->email, 'password' => 'tenant-password',
        ])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($login->json('token'))->getJson('/api/v1/tenant/overview')
            ->assertOk()->assertJsonPath('leases.0.code', 'P101')
            ->assertJsonPath('latest_invoice.rent', 2500000)
            ->assertJsonPath('latest_invoice.electricity_cost', 350000)
            ->assertJsonPath('latest_invoice.total', 2990000);
    }

    public function test_landlord_creates_tenant_and_roommate_accounts_during_lease_and_member_registration(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy C', 'code' => 'P301', 'rent' => 2700000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        // 1. Tạo hợp đồng kèm email & mật khẩu -> tự tạo tài khoản người thuê chính.
        $this->post('/rentals/leases', [
            'room_id' => $roomId,
            'tenant' => 'Nguyễn Văn Mới',
            'starts_on' => today()->subDays(5)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(),
            'deposit' => 2700000,
            'tenant_email' => 'khachmoi@phongtro.local',
            'tenant_password' => 'MatKhauMoi2026',
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'khachmoi@phongtro.local',
            'full_name' => 'Nguyễn Văn Mới',
            'role' => 'user',
            'is_active' => true,
        ]);
        $leaseId = (int) DB::table('rental_leases')->value('id');

        // 2. Thêm người ở ghép với email mới -> tự tạo tài khoản app cho người ở ghép.
        $this->post("/rentals/leases/{$leaseId}/members", [
            'full_name' => 'Trần Bạn Ở Ghép',
            'email' => 'oghep@phongtro.local',
            'password' => 'OGhepMoi2026',
            'phone' => '0988777666',
            'joined_on' => today()->toDateString(),
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $roommateUserId = (int) DB::table('users')->where('email', 'oghep@phongtro.local')->value('id');
        $this->assertGreaterThan(0, $roommateUserId);
        $this->assertDatabaseHas('rental_lease_members', [
            'lease_id' => $leaseId,
            'user_id' => $roommateUserId,
            'email' => 'oghep@phongtro.local',
        ]);

        // 3. Không cho dùng email của admin để cấp làm tài khoản người thuê.
        $this->post("/rentals/leases/{$leaseId}/tenant", [
            'email' => $owner->email,
        ])->assertSessionHasErrors('email');

        // 4. Cả người thuê chính lẫn người ở ghép vừa được chủ trọ tạo đều đăng nhập app được ngay.
        $this->app['auth']->forgetGuards();
        $tenantLogin = $this->postJson('/api/v1/tenant/login', [
            'email' => 'khachmoi@phongtro.local',
            'password' => 'MatKhauMoi2026',
        ])->assertOk();
        $this->withToken($tenantLogin->json('token'))->getJson('/api/v1/tenant/overview')
            ->assertOk()->assertJsonPath('leases.0.code', 'P301');

        $this->app['auth']->forgetGuards();
        $roommateLogin = $this->postJson('/api/v1/tenant/login', [
            'email' => 'oghep@phongtro.local',
            'password' => 'OGhepMoi2026',
        ])->assertOk();
        $this->withToken($roommateLogin->json('token'))->getJson('/api/v1/tenant/overview')
            ->assertOk()->assertJsonPath('leases.0.code', 'P301');
    }

    public function test_landlord_can_auto_generate_password_when_provisioning_tenant_account(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy D', 'code' => 'P401', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId,
            'tenant' => 'Lê Tự Sinh',
            'starts_on' => today()->subDays(2)->toDateString(),
            'ends_on' => today()->addMonths(4)->toDateString(),
            'deposit' => 2500000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');

        $response = $this->post("/rentals/leases/{$leaseId}/tenant", [
            'email' => 'tusinh@phongtro.local',
        ])->assertSessionHasNoErrors();

        $status = (string) $response->getSession()->get('status');
        $this->assertStringContainsString('tusinh@phongtro.local', $status);
        $this->assertStringContainsString('Mật khẩu:', $status);
        $this->assertDatabaseHas('users', [
            'email' => 'tusinh@phongtro.local',
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    public function test_tenant_can_pay_rent_invoice_directly_from_app_and_prevent_double_payment(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();
        $outsider = new User;
        $outsider->full_name = 'Outsider';
        $outsider->email = 'outsider-pay@example.test';
        $outsider->password = Hash::make('outsider-pass');
        $outsider->role = 'user';
        $outsider->is_active = true;
        $outsider->save();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy P', 'code' => 'P601', 'rent' => 2600000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(10)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(), 'deposit' => 2600000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();
        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId, 'period' => today()->format('Y-m'),
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 100, 'water' => 4, 'service_cost' => 80000,
        ])->assertSessionHasNoErrors();
        $invoiceId = (int) DB::table('rental_invoices')->value('id');

        $tenantToken = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $outsiderToken = $outsider->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;

        // Người không thuộc hợp đồng không thể thanh toán hóa đơn của người khác.
        $this->app['auth']->forgetGuards();
        $this->withToken($outsiderToken)->postJson("/api/v1/tenant/invoices/{$invoiceId}/pay", [
            'payment_method' => 'momo',
        ])->assertNotFound();

        // Người thuê thanh toán trực tiếp qua app thành công và lưu xuống MySQL.
        $this->app['auth']->forgetGuards();
        $this->withToken($tenantToken)->postJson("/api/v1/tenant/invoices/{$invoiceId}/pay", [
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'VCB-20261208-P601',
            'payment_note' => 'Chuyển khoản tiền phòng tháng này',
        ])->assertOk()
            ->assertJsonPath('invoice.payment_method', 'bank_transfer')
            ->assertJsonPath('invoice.payment_reference', 'VCB-20261208-P601')
            ->assertJsonPath('invoice.total', 3090000);

        $this->assertDatabaseHas('rental_invoices', [
            'id' => $invoiceId,
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'VCB-20261208-P601',
            'paid_by_user_id' => $tenant->id,
        ]);

        // Không cho thanh toán trùng phiếu đã trả.
        $this->withToken($tenantToken)->postJson("/api/v1/tenant/invoices/{$invoiceId}/pay", [
            'payment_method' => 'momo',
        ])->assertStatus(409);

        // Overview trả về biên lai và xóa khỏi danh sách nhắc nợ.
        $this->withToken($tenantToken)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('latest_invoice.payment_method', 'bank_transfer')
            ->assertJsonPath('latest_invoice.payment_reference', 'VCB-20261208-P601')
            ->assertJsonCount(0, 'alerts');
    }

    public function test_tenant_can_schedule_preferred_time_when_reporting_repair_and_admin_sees_it(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy H', 'code' => 'P701', 'rent' => 2600000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(5)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(), 'deposit' => 2600000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $tomorrow = today()->addDay()->toDateString();

        // Không cho hẹn ngày trong quá khứ.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/tenant/repairs', [
            'lease_id' => $leaseId,
            'title' => 'Quạt hút nhà tắm kêu to',
            'description' => 'Kêu rất ồn khi bật công tắc.',
            'preferred_date' => today()->subDay()->toDateString(),
            'preferred_time_slot' => '18:00 - 20:00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['preferred_date']);

        // Gửi báo bảo trì kèm ngày & khung giờ có mặt thành công.
        $this->withToken($token)->postJson('/api/v1/tenant/repairs', [
            'lease_id' => $leaseId,
            'title' => 'Quạt hút nhà tắm kêu to',
            'description' => 'Kêu rất ồn khi bật công tắc.',
            'preferred_date' => $tomorrow,
            'preferred_time_slot' => '18:00 - 20:00',
        ])->assertCreated();

        $this->assertTrue(
            DB::table('rental_repairs')
                ->where('lease_id', $leaseId)
                ->where('title', 'Quạt hút nhà tắm kêu to')
                ->whereDate('preferred_date', $tomorrow)
                ->where('preferred_time_slot', '18:00 - 20:00')
                ->exists(),
        );

        // App nhận lại lịch hẹn trong overview.
        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('repairs.0.preferred_date', $tomorrow)
            ->assertJsonPath('repairs.0.preferred_time_slot', '18:00 - 20:00');

        // Admin thấy rõ lịch hẹn trên trang danh sách sửa chữa.
        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->get('/rentals/repairs')
            ->assertOk()
            ->assertSee($tomorrow)
            ->assertSee('18:00 - 20:00');
    }

    public function test_usage_alerts_include_exact_electricity_and_water_numbers(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy U', 'code' => 'P801', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subMonths(4)->startOfMonth()->toDateString(),
            'ends_on' => today()->addMonths(4)->endOfMonth()->toDateString(), 'deposit' => 2500000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        foreach ([3 => [100, 4], 2 => [100, 4], 1 => [100, 4], 0 => [180, 9]] as $monthsAgo => [$kwh, $m3]) {
            $period = today()->startOfMonth()->subMonths($monthsAgo);
            $this->post('/rentals/invoices', [
                'lease_id' => $leaseId,
                'period' => $period->format('Y-m'),
                'due_on' => $period->copy()->addDays(10)->toDateString(),
                'electricity' => $kwh,
                'water' => $m3,
                'service_cost' => 80000,
            ])->assertSessionHasNoErrors();
        }

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('usage_alerts.0.label', 'Điện')
            ->assertJsonPath('usage_alerts.0.current', 180)
            ->assertJsonPath('usage_alerts.0.average', 100)
            ->assertJsonPath('usage_alerts.0.unit', 'kWh')
            ->assertJsonPath('usage_alerts.0.cost', 630000)
            ->assertJsonPath('usage_alerts.1.label', 'Nước')
            ->assertJsonPath('usage_alerts.1.current', 9)
            ->assertJsonPath('usage_alerts.1.unit', 'm³')
            ->assertJsonPath('usage_alerts.1.cost', 135000);
    }

    public function test_tenant_can_change_password_and_revoke_other_device_tokens(): void
    {
        Cache::flush();
        $tenant = $this->tenant();
        $activeToken = $tenant->createToken('phone-a', ['tenant:read', 'tenant:write'])->plainTextToken;
        $otherDeviceToken = $tenant->createToken('phone-b', ['tenant:read', 'tenant:write'])->plainTextToken;

        $this->withToken($activeToken)->postJson('/api/v1/tenant/password', [
            'current_password' => 'wrong-password',
            'new_password' => 'NewSecret2026',
            'new_password_confirmation' => 'NewSecret2026',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Mật khẩu hiện tại không đúng.');

        $this->app['auth']->forgetGuards();
        $this->withToken($activeToken)->postJson('/api/v1/tenant/password', [
            'current_password' => 'tenant-password',
            'new_password' => 'NewSecret2026',
            'new_password_confirmation' => 'NewSecret2026',
        ])->assertOk()
            ->assertJsonPath('message', 'Đã đổi mật khẩu thành công. Các thiết bị khác đã được đăng xuất.');

        // Phiên hiện tại vẫn dùng được, token thiết bị khác đã bị thu hồi.
        $this->app['auth']->forgetGuards();
        $this->withToken($activeToken)->getJson('/api/v1/tenant/overview')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherDeviceToken)->getJson('/api/v1/tenant/overview')->assertUnauthorized();

        // Đăng nhập lại bằng mật khẩu mới thành công, mật khẩu cũ bị từ chối.
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/tenant/login', [
            'email' => $tenant->email,
            'password' => 'tenant-password',
        ])->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/tenant/login', [
            'email' => $tenant->email,
            'password' => 'NewSecret2026',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    private function tenant(): User
    {
        $tenant = new User;
        $tenant->full_name = 'Tenant Test';
        $tenant->email = 'tenant@example.test';
        $tenant->password = Hash::make('tenant-password');
        $tenant->role = 'user';
        $tenant->is_active = true;
        $tenant->save();

        return $tenant;
    }
}
