<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DepositLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lease_creation_records_initial_deposit_balance_and_ledger_entry(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy C',
            'code' => 'P301',
            'rent' => 2500000,
            'electricity_rate' => 3500,
            'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        $this->post('/rentals/leases', [
            'room_id' => $roomId,
            'tenant' => 'Nguyễn Tiền Cọc',
            'starts_on' => today()->subDays(5)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(),
            'deposit' => 2500000,
            'allow_last_month_offset' => 1,
            'move_out_notice_days' => 30,
            'auto_offset_overdue' => 1,
            'overdue_offset_days' => 10,
        ])->assertSessionHasNoErrors();

        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->assertDatabaseHas('rental_leases', [
            'id' => $leaseId,
            'deposit' => 2500000,
            'deposit_balance' => 2500000,
            'allow_last_month_offset' => 1,
            'move_out_notice_days' => 30,
            'auto_offset_overdue' => 1,
            'overdue_offset_days' => 10,
        ]);

        $this->assertDatabaseHas('rental_deposit_transactions', [
            'lease_id' => $leaseId,
            'type' => 'initial',
            'amount' => 2500000,
            'balance_after' => 2500000,
        ]);
    }

    public function test_move_out_notice_thirty_days_ahead_auto_offsets_final_month_invoice(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant('moveout@example.test', 'secret1234');

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy C',
            'code' => 'P302',
            'rent' => 2400000,
            'electricity_rate' => 3500,
            'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        $moveOutDate = today()->addDays(40);
        $this->post('/rentals/leases', [
            'room_id' => $roomId,
            'tenant' => $tenant->full_name,
            'starts_on' => today()->subMonths(2)->startOfMonth()->toDateString(),
            'ends_on' => $moveOutDate->copy()->endOfMonth()->toDateString(),
            'deposit' => 2400000,
            'allow_last_month_offset' => 1,
            'move_out_notice_days' => 30,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/tenant/lease-requests', [
            'lease_id' => $leaseId,
            'request_type' => 'move_out',
            'requested_date' => $moveOutDate->toDateString(),
            'note' => 'Báo trả phòng trước 40 ngày.',
        ])->assertCreated();
        $requestId = (int) DB::table('rental_lease_requests')->value('id');

        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->post("/rentals/lease-requests/{$requestId}/reply", [
            'status' => 'accepted',
            'owner_reply' => 'Đồng ý cấn trừ tiền cọc vào tháng cuối.',
        ])->assertRedirect();

        // Lập phiếu thu đúng tháng trả phòng -> tự động cấn trừ 2.400.000 ₫ tiền cọc.
        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId,
            'period' => $moveOutDate->format('Y-m'),
            'due_on' => $moveOutDate->toDateString(),
            'electricity' => 100,
            'water' => 4,
            'service_cost' => 80000,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rental_invoices', [
            'lease_id' => $leaseId,
            'deposit_offset_amount' => 2400000,
        ]);
        $this->assertDatabaseHas('rental_leases', [
            'id' => $leaseId,
            'deposit_balance' => 0,
        ]);
        $this->assertDatabaseHas('rental_deposit_transactions', [
            'lease_id' => $leaseId,
            'type' => 'last_month_offset',
            'amount' => -2400000,
            'balance_after' => 0,
        ]);

        // App nhận được số tiền còn lại = (2.400.000 + 350.000 + 60.000 + 80.000) - 2.400.000 = 490.000 ₫.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('leases.0.deposit_balance', 0)
            ->assertJsonPath('latest_invoice.deposit_offset_amount', 2400000)
            ->assertJsonPath('latest_invoice.total', 490000);
    }

    public function test_auto_offset_overdue_deducts_deposit_and_marks_invoice_paid_when_covered(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $tenant = $this->tenant('overdue@example.test', 'secret1234');

        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy C',
            'code' => 'P303',
            'rent' => 2000000,
            'electricity_rate' => 3500,
            'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');

        $this->post('/rentals/leases', [
            'room_id' => $roomId,
            'tenant' => $tenant->full_name,
            'starts_on' => today()->subMonths(2)->startOfMonth()->toDateString(),
            'ends_on' => today()->addMonths(4)->endOfMonth()->toDateString(),
            'deposit' => 3000000,
            'auto_offset_overdue' => 1,
            'overdue_offset_days' => 5,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');
        $this->post("/rentals/leases/{$leaseId}/tenant", ['email' => $tenant->email])->assertSessionHasNoErrors();

        $this->post('/rentals/invoices', [
            'lease_id' => $leaseId,
            'period' => today()->startOfMonth()->format('Y-m'),
            'due_on' => today()->subDays(10)->toDateString(),
            'electricity' => 50,
            'water' => 2,
            'service_cost' => 50000,
        ])->assertSessionHasNoErrors();
        $invoiceId = (int) DB::table('rental_invoices')->value('id');
        // Tổng = 2.000.000 + 175.000 + 30.000 + 50.000 = 2.255.000 ₫ <= 3.000.000 ₫ cọc.

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/tenant/overview')
            ->assertOk()
            ->assertJsonPath('leases.0.deposit_balance', 745000)
            ->assertJsonPath('latest_invoice.deposit_offset_amount', 2255000)
            ->assertJsonPath('latest_invoice.payment_method', 'deposit_offset')
            ->assertJsonPath('latest_invoice.total', 0)
            ->assertJsonPath('deposit_transactions.0.type', 'overdue_auto_offset');

        $invoiceRow = DB::table('rental_invoices')->where('id', $invoiceId)->first();
        $this->assertNotNull($invoiceRow->paid_at);
        $this->assertSame('deposit_offset', $invoiceRow->payment_method);
    }

    public function test_tenant_login_handles_non_bcrypt_password_safely_without_server_error(): void
    {
        $user = new User;
        $user->full_name = 'Legacy Password User';
        $user->email = 'legacy@example.test';
        $user->password = Hash::make('Temp123456!');
        $user->role = 'user';
        $user->is_active = true;
        $user->save();

        // Ghi đè mật khẩu thành chuỗi thuần (giống trường hợp sửa tay trong phpMyAdmin).
        DB::table('users')->where('id', $user->id)->update(['password' => 'PlainTextPass2026']);

        // Sai mật khẩu -> trả về 401 thay vì 500 Bcrypt RuntimeException.
        $this->postJson('/api/v1/tenant/login', [
            'email' => 'legacy@example.test',
            'password' => 'WrongPassword',
        ])->assertUnauthorized();

        // Đúng mật khẩu -> đăng nhập thành công và tự nâng cấp lên Bcrypt trong DB.
        $this->postJson('/api/v1/tenant/login', [
            'email' => 'legacy@example.test',
            'password' => 'PlainTextPass2026',
        ])->assertOk()->assertJsonStructure(['token']);

        $upgradedHash = (string) DB::table('users')->where('id', $user->id)->value('password');
        $this->assertSame('bcrypt', Hash::info($upgradedHash)['algoName'] ?? null);
    }

    private function tenant(string $email, string $password): User
    {
        $user = new User;
        $user->full_name = 'Tenant Deposit';
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = 'user';
        $user->is_active = true;
        $user->save();

        return $user;
    }
}
