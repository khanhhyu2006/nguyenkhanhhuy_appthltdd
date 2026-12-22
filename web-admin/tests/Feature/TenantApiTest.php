<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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

    public function test_residence_registration_accepts_vietnamese_date_format_after_multiple_overview_calls(): void
    {
        Cache::flush();
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy T', 'code' => 'P901', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(5)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(), 'deposit' => 2500000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();

        // Gọi overview 6 lần liên tiếp phải không chạm bộ đếm của /residence-profiles (5/phút).
        for ($i = 0; $i < 6; $i++) {
            $this->withToken($token)->getJson('/api/v1/tenant/overview')->assertOk();
        }

        $this->withToken($token)->postJson('/api/v1/tenant/residence-profiles', [
            'lease_id' => $leaseId,
            'full_name' => 'Nguyễn Khánh Huy',
            'date_of_birth' => '22/05/1998',
            'gender' => 'male',
            'phone' => '0945658864',
            'permanent_address' => '123 Lê Lợi, Q1, TP.HCM',
            'cccd_number' => '079098001234',
            'cccd_issued_on' => '22/05/2020',
            'cccd_issued_place' => 'Cục Cảnh sát QLHC về TTXH',
            'residence_expires_on' => today()->addYear()->format('d/m/Y'),
        ])->assertCreated()
            ->assertJsonPath('profile.residence_status', 'pending');

        $profile = DB::table('rental_resident_profiles')
            ->where('lease_id', $leaseId)
            ->where('tenant_user_id', $tenant->id)
            ->first();
        $this->assertNotNull($profile);
        $this->assertSame('1998-05-22', substr((string) $profile->date_of_birth, 0, 10));
        $this->assertSame('2020-05-22', substr((string) $profile->cccd_issued_on, 0, 10));
        $this->assertSame(today()->addYear()->toDateString(), substr((string) $profile->residence_expires_on, 0, 10));

        // Cập nhật lại chính hồ sơ đó bằng định dạng ISO YYYY-MM-DD -> không tạo bản ghi trùng.
        $updatedExpiry = today()->addMonths(6)->toDateString();
        $this->withToken($token)->postJson('/api/v1/tenant/residence-profiles', [
            'lease_id' => $leaseId,
            'full_name' => 'Nguyễn Khánh Huy',
            'date_of_birth' => '1999-06-15',
            'gender' => 'male',
            'phone' => '0945658864',
            'permanent_address' => '456 Nguyễn Huệ, Q1, TP.HCM',
            'cccd_number' => '079098001234',
            'cccd_issued_on' => '2021-07-10',
            'cccd_issued_place' => 'Cục Cảnh sát QLHC về TTXH',
            'residence_expires_on' => $updatedExpiry,
        ])->assertCreated()
            ->assertJsonPath('profile.residence_status', 'pending');

        $this->assertDatabaseCount('rental_resident_profiles', 1);
        $updated = DB::table('rental_resident_profiles')->first();
        $this->assertSame('1999-06-15', substr((string) $updated->date_of_birth, 0, 10));
        $this->assertSame('2021-07-10', substr((string) $updated->cccd_issued_on, 0, 10));
        $this->assertSame($updatedExpiry, substr((string) $updated->residence_expires_on, 0, 10));

        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('leases.0.resident_profiles.0.is_mine', true)
            ->assertJsonPath('leases.0.resident_profiles.0.residence_status', 'pending');

        // Ngày sai lịch (31/02) hoặc ngày sinh trong tương lai đều bị từ chối với lỗi tiếng Việt.
        $this->withToken($token)->postJson('/api/v1/tenant/residence-profiles', [
            'lease_id' => $leaseId,
            'full_name' => 'Nguyễn Khánh Huy',
            'date_of_birth' => '31/02/1998',
            'gender' => 'male',
            'phone' => '0945658864',
            'permanent_address' => '123 Lê Lợi, Q1, TP.HCM',
            'cccd_number' => '079098001234',
            'cccd_issued_on' => '22/05/2020',
            'cccd_issued_place' => 'Cục Cảnh sát QLHC về TTXH',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.date_of_birth.0', 'Ngày sinh chưa đúng định dạng DD/MM/YYYY.');

        $this->withToken($token)->postJson('/api/v1/tenant/residence-profiles', [
            'lease_id' => $leaseId,
            'full_name' => 'Nguyễn Khánh Huy',
            'date_of_birth' => today()->addDay()->format('d/m/Y'),
            'gender' => 'male',
            'phone' => '0945658864',
            'permanent_address' => '123 Lê Lợi, Q1, TP.HCM',
            'cccd_number' => '079098001234',
            'cccd_issued_on' => '22/05/2020',
            'cccd_issued_place' => 'Cục Cảnh sát QLHC về TTXH',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.date_of_birth.0', 'Ngày sinh không được lớn hơn hôm nay.');

        // Người ngoài hợp đồng không thể gửi hồ sơ tạm trú vào hợp đồng của người khác.
        $outsider = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $outsiderToken = $outsider->createToken('outsider', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($outsiderToken)->postJson('/api/v1/tenant/residence-profiles', [
            'lease_id' => $leaseId,
            'full_name' => 'Khách lạ',
            'date_of_birth' => '01/01/2000',
            'gender' => 'female',
            'phone' => '0900111222',
            'permanent_address' => 'TP.HCM',
            'cccd_number' => '079200009999',
            'cccd_issued_on' => '01/01/2022',
            'cccd_issued_place' => 'Cục Cảnh sát QLHC về TTXH',
        ])->assertNotFound();
    }

    public function test_tenant_payment_submission_stays_pending_until_landlord_confirms(): void
    {
        Cache::flush();
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy X', 'code' => 'P950', 'rent' => 2800000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(10)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(), 'deposit' => 2800000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();
        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId, 'period' => today()->format('Y-m'),
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 100, 'water' => 4, 'service_cost' => 50000,
        ])->assertSessionHasNoErrors();
        $invoiceId = (int) DB::table('rental_invoices')->value('id');

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;

        // 1. Người thuê gửi báo đã chuyển khoản -> trạng thái phải là pending_confirmation, paid_at vẫn null.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson("/api/v1/tenant/invoices/{$invoiceId}/pay", [
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'MB-PENDING-950',
            'payment_note' => 'Đã chuyển khoản chờ chủ trọ đối chiếu',
        ])->assertOk()
            ->assertJsonPath('invoice.payment_status', 'pending_confirmation')
            ->assertJsonPath('invoice.paid_at', null);

        $this->assertDatabaseHas('rental_invoices', [
            'id' => $invoiceId,
            'paid_at' => null,
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'MB-PENDING-950',
            'paid_by_user_id' => $tenant->id,
        ]);

        // 2. Overview trả về pending_confirmation và không cho gửi trùng.
        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('latest_invoice.payment_status', 'pending_confirmation')
            ->assertJsonPath('latest_invoice.paid_at', null);

        $this->withToken($token)->postJson("/api/v1/tenant/invoices/{$invoiceId}/pay", [
            'payment_method' => 'momo',
        ])->assertStatus(409);

        // 3. Chủ trọ xác nhận đã nhận tiền trên Web Admin -> paid_at được ghi và giữ nguyên thông tin giao dịch.
        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->post("/rentals/invoices/{$invoiceId}/paid")
            ->assertSessionHas('status');

        $confirmed = DB::table('rental_invoices')->where('id', $invoiceId)->first();
        $this->assertNotNull($confirmed->paid_at);
        $this->assertSame('bank_transfer', $confirmed->payment_method);
        $this->assertSame('MB-PENDING-950', $confirmed->payment_reference);

        // 4. App người thuê thấy hóa đơn đã chuyển sang trạng thái paid.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('latest_invoice.payment_status', 'paid')
            ->assertJsonPath('latest_invoice.payment_reference', 'MB-PENDING-950');
        $this->assertNotNull(
            $this->withToken($token)->getJson('/api/v1/tenant/overview')->json('latest_invoice.paid_at'),
        );
    }

    public function test_residence_profile_stores_private_cccd_front_and_back_images_for_admin_verification(): void
    {
        Storage::fake('local');
        Cache::flush();

        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $otherOwner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy C', 'code' => 'P102', 'rent' => 2600000,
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

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+1N8AAAAASUVORK5CYII=', true) ?: '';
        $front = UploadedFile::fake()->createWithContent('cccd-truoc.png', $pngBytes);
        $back = UploadedFile::fake()->createWithContent('cccd-sau.png', $pngBytes);

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();

        $res = $this->withToken($token)->post('/api/v1/tenant/residence-profiles', [
            'lease_id' => $leaseId,
            'full_name' => 'Nguyễn Khánh Huy',
            'date_of_birth' => '22/05/1998',
            'gender' => 'male',
            'phone' => '0945658864',
            'permanent_address' => '123 Lê Lợi, Q1, TP.HCM',
            'cccd_number' => '079098001234',
            'cccd_issued_on' => '22/05/2020',
            'cccd_issued_place' => 'Cục Cảnh sát QLHC về TTXH',
            'cccd_front_image' => $front,
            'cccd_back_image' => $back,
        ], ['Accept' => 'application/json'])->assertCreated();

        $profileId = (int) $res->json('profile.id');
        $frontUrl = (string) $res->json('profile.cccd_front_url');
        $backUrl = (string) $res->json('profile.cccd_back_url');
        $this->assertStringStartsWith('/api/v1/resident-cccd/', $frontUrl);
        $this->assertStringStartsWith('/api/v1/resident-cccd/', $backUrl);

        $profile = DB::table('rental_resident_profiles')->where('id', $profileId)->first();
        Storage::disk('local')->assertExists($profile->cccd_front_path);
        Storage::disk('local')->assertExists($profile->cccd_back_path);

        // Token URL trả ảnh hợp lệ, trang admin hiển thị đủ 2 mặt, chủ trọ khác bị chặn 404.
        $this->get($frontUrl)->assertOk();
        $this->get($backUrl)->assertOk();

        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->get("/rentals/residents/{$profileId}/edit")
            ->assertOk()
            ->assertSee('Mặt trước CCCD')
            ->assertSee('Mặt sau CCCD');
        $this->actingAs($owner)->get("/rentals/residents/{$profileId}/cccd/front")->assertOk();
        $this->actingAs($owner)->get("/rentals/residents/{$profileId}/cccd/back")->assertOk();

        $this->app['auth']->forgetGuards();
        $this->actingAs($otherOwner)->get("/rentals/residents/{$profileId}/cccd/front")->assertNotFound();
    }

    public function test_expo_push_notifications_dispatch_on_invoice_payment_and_repair_updates(): void
    {
        Cache::flush();
        Http::fake([
            'https://exp.host/--/api/v2/push/send' => Http::response([
                'data' => [['status' => 'ok', 'id' => 'ticket-1']],
            ], 200),
        ]);

        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant();

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy N', 'code' => 'P205', 'rent' => 2900000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => $tenant->full_name,
            'starts_on' => today()->subDays(5)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(), 'deposit' => 2900000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $pushToken = 'ExponentPushToken[test-device-12345]';

        // 1. Đăng ký push token từ app.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/tenant/push-tokens', [
            'token' => $pushToken,
            'platform' => 'android',
            'device_name' => 'Pixel 8',
        ])->assertOk();
        $this->assertDatabaseHas('rental_push_tokens', ['user_id' => $tenant->id, 'token' => $pushToken]);

        // 2. Chủ trọ phát hành hóa đơn mới -> bắn thông báo đẩy.
        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->post('/rentals/invoices', [
            'lease_id' => $leaseId, 'period' => today()->format('Y-m'),
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 80, 'water' => 3, 'service_cost' => 50000,
        ])->assertSessionHasNoErrors();
        $invoiceId = (int) DB::table('rental_invoices')->value('id');

        // 3. Chủ trọ xác nhận đã nhận tiền -> bắn thông báo đẩy.
        $this->actingAs($owner)->post("/rentals/invoices/{$invoiceId}/paid")->assertSessionHas('status');

        // 4. Người thuê báo hỏng, chủ trọ cập nhật tiến độ -> bắn thông báo đẩy.
        $this->app['auth']->forgetGuards();
        $repairId = (int) $this->withToken($token)->postJson('/api/v1/tenant/repairs', [
            'lease_id' => $leaseId,
            'title' => 'Đèn hành lang nhấp nháy',
            'description' => 'Bị chập chờn từ tối qua.',
        ])->assertCreated()->json('id');

        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->post("/rentals/repairs/{$repairId}/advance", ['status' => 'submitted'])
            ->assertSessionHas('status');

        Http::assertSentCount(3);
        Http::assertSent(fn ($req) => $req->url() === 'https://exp.host/--/api/v2/push/send'
            && ($req->data()[0]['to'] ?? null) === $pushToken
            && ($req->data()[0]['data']['type'] ?? null) === 'invoice_created');
        Http::assertSent(fn ($req) => ($req->data()[0]['data']['type'] ?? null) === 'invoice_paid');
        Http::assertSent(fn ($req) => ($req->data()[0]['data']['type'] ?? null) === 'repair_updated');

        // 5. Hủy đăng ký push token khi đăng xuất.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson('/api/v1/tenant/push-tokens', ['token' => $pushToken])->assertOk();
        $this->assertDatabaseMissing('rental_push_tokens', ['token' => $pushToken]);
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
