<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\RepairImage;
use App\Models\ResidentProfile;
use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminExtensionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_metrics_and_csv_export_work_within_owner_scope(): void
    {
        $owner = $this->newAdmin('report-owner@example.test');
        $otherOwner = $this->newAdmin('report-other@example.test');

        $room1 = $this->createRoom($owner, 'Dãy A', 'P101', 2500000);
        $this->createRoom($owner, 'Dãy A', 'P102', 2700000);
        $lease1 = $this->createLease($room1, 'Khách Báo Cáo', null, 2500000);

        $otherRoom = $this->createRoom($otherOwner, 'Dãy Z', 'P999', 4000000);
        $otherLease = $this->createLease($otherRoom, 'Khách Chủ Khác', null, 4000000);

        Invoice::create([
            'lease_id' => $lease1->id,
            'period' => today()->format('Y-m').'-01',
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 50,
            'water' => 3,
            'rent' => 2500000,
            'electricity_cost' => 175000,
            'water_cost' => 45000,
            'service_cost' => 50000,
            'deposit_offset_amount' => 0,
        ]);

        Invoice::create([
            'lease_id' => $otherLease->id,
            'period' => today()->format('Y-m').'-01',
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 99,
            'water' => 9,
            'rent' => 4000000,
            'electricity_cost' => 346500,
            'water_cost' => 135000,
            'service_cost' => 0,
            'deposit_offset_amount' => 0,
        ]);

        $this->actingAs($owner)->get('/rentals')
            ->assertOk()
            ->assertSee('1/2 (50%)')
            ->assertSee('Biểu đồ')
            ->assertSee('2.500.000 ₫');

        $csv = $this->actingAs($owner)->get('/rentals/reports/invoices.csv?building='.urlencode('Dãy A'));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Khách Báo Cáo', $content);
        $this->assertStringNotContainsString('Khách Chủ Khác', $content);
        $this->assertDatabaseHas('rental_audit_logs', ['owner_id' => $owner->id, 'action' => 'report.export_csv']);
    }

    public function test_resident_cccd_and_temporary_residence_crud_with_owner_scope(): void
    {
        $owner = $this->newAdmin('cccd-owner@example.test');
        $otherOwner = $this->newAdmin('cccd-other@example.test');

        $room = $this->createRoom($owner, 'Dãy B', 'P201', 2600000);
        $lease = $this->createLease($room, 'Trần Tạm Trú');

        $this->actingAs($owner)->post('/rentals/residents', [
            'lease_id' => $lease->id,
            'full_name' => 'Trần Tạm Trú',
            'role_type' => 'primary',
            'phone' => '0901234567',
            'cccd_number' => '079200012345',
            'residence_status' => 'pending',
        ])->assertSessionHasNoErrors();

        $profile = ResidentProfile::query()->firstOrFail();
        $this->assertSame('079200012345', $profile->cccd_number);

        $this->actingAs($otherOwner)->put("/rentals/residents/{$profile->id}", [
            'full_name' => 'Hacker',
            'role_type' => 'primary',
            'cccd_number' => '000',
            'residence_status' => 'declared',
        ])->assertNotFound();

        $this->actingAs($owner)->put("/rentals/residents/{$profile->id}", [
            'full_name' => 'Trần Tạm Trú',
            'role_type' => 'primary',
            'phone' => '0901234567',
            'cccd_number' => '079200012345',
            'residence_status' => 'declared',
            'residence_expires_on' => today()->addMonths(12)->toDateString(),
            'note' => 'Đã khai báo VNeID',
        ])->assertSessionHasNoErrors();

        $this->assertSame('declared', $profile->fresh()->residence_status);

        $this->actingAs($owner)->delete("/rentals/residents/{$profile->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('rental_resident_profiles', ['id' => $profile->id]);
    }

    public function test_checkout_settlement_reconciles_deposit_and_deactivates_tenant_account(): void
    {
        $owner = $this->newAdmin('checkout-owner@example.test');
        $tenant = User::create([
            'full_name' => 'Lê Trả Phòng',
            'email' => 'checkout-tenant@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->assertNotEmpty($token);

        $room = $this->createRoom($owner, 'Dãy C', 'P301', 2500000);
        RoomAsset::create([
            'room_id' => $room->id,
            'name' => 'Máy lạnh Panasonic',
            'quantity' => 1,
            'condition' => 'good',
            'estimated_value' => 7000000,
        ]);

        $lease = $this->createLease($room, $tenant->full_name, $tenant->id, 3000000);

        Invoice::create([
            'lease_id' => $lease->id,
            'period' => today()->format('Y-m').'-01',
            'due_on' => today()->addDays(3)->toDateString(),
            'electricity' => 0,
            'water' => 0,
            'rent' => 1000000,
            'electricity_cost' => 0,
            'water_cost' => 0,
            'service_cost' => 0,
            'deposit_offset_amount' => 0,
        ]);

        $this->actingAs($owner)->get("/rentals/leases/{$lease->id}/checkout")
            ->assertOk()
            ->assertSee('Máy lạnh Panasonic')
            ->assertSee('1.000.000 ₫');

        // 1.000.000 nợ + (20 * 3500 = 70.000 điện) + (2 * 15000 = 30.000 nước) + 100.000 vệ sinh + 200.000 hư hại = 1.400.000 -> Hoàn 1.600.000.
        $this->actingAs($owner)->post("/rentals/leases/{$lease->id}/checkout", [
            'checkout_date' => today()->toDateString(),
            'final_electricity' => 20,
            'final_water' => 2,
            'cleaning_fee' => 100000,
            'damage_fee' => 200000,
            'note' => 'Trả phòng đúng hạn',
            'deactivate_account' => '1',
        ])->assertRedirect("/rentals/records/lease/{$lease->id}")->assertSessionHasNoErrors();

        $freshLease = $lease->fresh();
        $this->assertNotNull($freshLease->settled_at);
        $this->assertSame(0, (int) $freshLease->deposit_balance);
        $this->assertSame(1400000, (int) $freshLease->settlement_summary['deducted_from_deposit']);
        $this->assertSame(1600000, (int) $freshLease->settlement_summary['refund_to_tenant']);
        $this->assertDatabaseHas('rental_deposit_transactions', ['lease_id' => $lease->id, 'type' => 'deduction', 'amount' => -1400000]);
        $this->assertDatabaseHas('rental_deposit_transactions', ['lease_id' => $lease->id, 'type' => 'refund', 'amount' => -1600000]);
        $this->assertFalse((bool) $tenant->fresh()->is_active);
        $this->assertSame(0, $tenant->tokens()->count());
    }

    public function test_announcements_sync_with_matching_building_in_tenant_overview_and_pin_toggle(): void
    {
        $owner = $this->newAdmin('ann-owner@example.test');
        $otherOwner = $this->newAdmin('ann-other@example.test');
        $tenant = User::create([
            'full_name' => 'Cư Dân Dãy A',
            'email' => 'ann-tenant@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $roomA = $this->createRoom($owner, 'Dãy A', 'P101', 2500000);
        $this->createLease($roomA, $tenant->full_name, $tenant->id, 2500000);

        $this->actingAs($owner)->post('/rentals/announcements', [
            'building' => 'Dãy A',
            'title' => 'Bảo trì nước Dãy A',
            'body' => 'Cắt nước 14h-16h hôm nay.',
            'priority' => 'urgent',
            'is_pinned' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/rentals/announcements', [
            'building' => '',
            'title' => 'Thông báo chung toàn khu',
            'body' => 'Tổng vệ sinh Chủ nhật.',
            'priority' => 'normal',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/rentals/announcements', [
            'building' => 'Dãy B',
            'title' => 'Chỉ riêng Dãy B',
            'body' => 'Không hiển thị ở Dãy A.',
            'priority' => 'normal',
        ])->assertSessionHasNoErrors();

        Announcement::create([
            'owner_id' => $otherOwner->id,
            'building' => null,
            'title' => 'Thông báo chủ khác',
            'body' => 'Không được lộ sang chủ này.',
            'priority' => 'normal',
            'is_pinned' => false,
        ]);

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $overview = $this->withToken($token)->getJson('/api/v1/tenant/overview');
        $overview->assertOk()
            ->assertJsonCount(2, 'announcements')
            ->assertJsonPath('announcements.0.title', 'Bảo trì nước Dãy A')
            ->assertJsonPath('announcements.0.is_pinned', true)
            ->assertJsonPath('announcements.1.title', 'Thông báo chung toàn khu');

        $annId = (int) $overview->json('announcements.1.id');
        $this->actingAs($owner)->post("/rentals/announcements/{$annId}/pin")->assertSessionHasNoErrors();
        $this->assertTrue((bool) Announcement::findOrFail($annId)->is_pinned);
    }

    public function test_room_inventory_assets_and_audit_logs_enforce_owner_scope(): void
    {
        $owner = $this->newAdmin('asset-owner@example.test');
        $otherOwner = $this->newAdmin('asset-other@example.test');
        $room = $this->createRoom($owner, 'Dãy D', 'P401', 2900000);

        $this->actingAs($owner)->post("/rentals/rooms/{$room->id}/assets", [
            'name' => 'Tủ lạnh Toshiba 180L',
            'quantity' => 1,
            'condition' => 'new',
            'estimated_value' => 4500000,
            'note' => 'Bàn giao mới',
        ])->assertSessionHasNoErrors();

        $asset = RoomAsset::query()->firstOrFail();

        $this->actingAs($otherOwner)->put("/rentals/rooms/{$room->id}/assets/{$asset->id}", [
            'condition' => 'damaged',
            'quantity' => 1,
        ])->assertNotFound();

        $this->actingAs($owner)->put("/rentals/rooms/{$room->id}/assets/{$asset->id}", [
            'condition' => 'fair',
            'quantity' => 1,
            'note' => 'Trầy nhẹ cửa tủ',
        ])->assertSessionHasNoErrors();

        $this->assertSame('fair', $asset->fresh()->condition);

        $this->actingAs($owner)->get('/rentals/records/room/'.$room->id)
            ->assertOk()
            ->assertSee('Tủ lạnh Toshiba 180L');

        AuditLog::create([
            'owner_id' => $otherOwner->id,
            'actor_id' => $otherOwner->id,
            'action' => 'room.create',
            'target_type' => 'room',
            'summary' => 'Nhật ký bí mật của chủ khác',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)->get('/rentals/audit-logs')
            ->assertOk()
            ->assertSee('room_asset.update')
            ->assertDontSee('Nhật ký bí mật của chủ khác');

        $this->actingAs($owner)->delete("/rentals/rooms/{$room->id}/assets/{$asset->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('rental_room_assets', ['id' => $asset->id]);
    }

    public function test_all_dedicated_action_pages_render_cleanly_outside_index_pages(): void
    {
        $owner = $this->newAdmin('pages-owner@example.test');
        $room = $this->createRoom($owner, 'Dãy E', 'P501', 2800000);
        $lease = $this->createLease($room, 'Khách Trang Riêng');

        $profile = ResidentProfile::create([
            'owner_id' => $owner->id,
            'lease_id' => $lease->id,
            'full_name' => 'Nguyễn Hồ Sơ',
            'role_type' => 'primary',
            'cccd_number' => '079200099999',
            'residence_status' => 'pending',
        ]);

        $announcement = Announcement::create([
            'owner_id' => $owner->id,
            'building' => 'Dãy E',
            'title' => 'Thông báo mẫu',
            'body' => 'Nội dung mẫu.',
            'priority' => 'normal',
            'is_pinned' => false,
        ]);

        $asset = RoomAsset::create([
            'room_id' => $room->id,
            'name' => 'Giường gỗ',
            'quantity' => 1,
            'condition' => 'good',
            'estimated_value' => 2000000,
        ]);

        foreach ([
            '/rentals/reports',
            '/rentals/residents/create',
            "/rentals/residents/{$profile->id}/edit",
            "/rentals/residents/{$profile->id}/delete",
            '/rentals/announcements/create',
            "/rentals/announcements/{$announcement->id}/edit",
            "/rentals/announcements/{$announcement->id}/delete",
            "/rentals/rooms/{$room->id}/assets/create",
            "/rentals/rooms/{$room->id}/assets/{$asset->id}/edit",
            "/rentals/rooms/{$room->id}/assets/{$asset->id}/delete",
            '/rentals/deposits/run-overdue',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        $this->actingAs($owner)->put("/rentals/announcements/{$announcement->id}", [
            'building' => 'Dãy E',
            'title' => 'Thông báo đã sửa',
            'body' => 'Nội dung đã cập nhật.',
            'priority' => 'important',
            'is_pinned' => '1',
        ])->assertRedirect('/rentals/announcements')->assertSessionHasNoErrors();

        $this->assertSame('Thông báo đã sửa', $announcement->fresh()->title);
        $this->assertTrue((bool) $announcement->fresh()->is_pinned);
    }

    public function test_overview_action_queue_and_one_click_vacant_room_lease_prefill(): void
    {
        $owner = $this->newAdmin('convenience-owner@example.test');
        $vacantRoom = $this->createRoom($owner, 'Dãy F', 'P601', 2600000);
        $occupiedRoom = $this->createRoom($owner, 'Dãy F', 'P602', 2800000);
        $lease = $this->createLease($occupiedRoom, 'Nguyễn Quá Hạn');

        Invoice::create([
            'lease_id' => $lease->id,
            'period' => today()->subMonth()->format('Y-m').'-01',
            'due_on' => today()->subDays(5)->toDateString(),
            'electricity' => 50,
            'water' => 3,
            'rent' => 2800000,
            'electricity_cost' => 175000,
            'water_cost' => 45000,
            'service_cost' => 0,
            'deposit_offset_amount' => 0,
        ]);

        $this->actingAs($owner)->get('/rentals')
            ->assertOk()
            ->assertSee('Phiếu thu đã quá hạn thanh toán')
            ->assertSee('CÔNG VIỆC CẦN XỬ LÝ HÔM NAY');

        $this->actingAs($owner)->get('/rentals/rooms')
            ->assertOk()
            ->assertSee('+ Cho thuê')
            ->assertSee('room_id='.$vacantRoom->id);

        $this->actingAs($owner)->get('/rentals/records/lease/create?room_id='.$vacantRoom->id)
            ->assertOk()
            ->assertSee('value="'.$vacantRoom->id.'" selected', false);
    }

    public function test_tenant_overview_includes_room_rates_assets_masked_cccd_and_repair_photos(): void
    {
        Storage::fake('public');

        $owner = $this->newAdmin('app3-owner@example.test');
        $tenant = User::create([
            'full_name' => 'Phạm Người Thuê',
            'email' => 'app3-tenant@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $room = $this->createRoom($owner, 'Dãy G', 'P701', 3100000);
        RoomAsset::create([
            'room_id' => $room->id,
            'name' => 'Máy nước nóng Ariston',
            'quantity' => 1,
            'condition' => 'new',
            'estimated_value' => 2800000,
        ]);

        $lease = $this->createLease($room, $tenant->full_name, $tenant->id, 3100000);
        ResidentProfile::create([
            'owner_id' => $owner->id,
            'lease_id' => $lease->id,
            'full_name' => $tenant->full_name,
            'role_type' => 'primary',
            'cccd_number' => '079200012345',
            'residence_status' => 'declared',
            'residence_expires_on' => today()->addMonths(6)->toDateString(),
        ]);

        $token = $tenant->createToken('app', ['tenant:read', 'tenant:write'])->plainTextToken;
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7+1N8AAAAASUVORK5CYII=', true);
        $photo = UploadedFile::fake()->createWithContent('ong-nuoc.png', $pngBytes ?: '');

        $this->app['auth']->forgetGuards();
        $repairRes = $this->withToken($token)->post('/api/v1/tenant/repairs', [
            'lease_id' => $lease->id,
            'title' => 'Rò rỉ ống nước bồn rửa',
            'description' => 'Nước nhỏ giọt liên tục dưới tủ bếp.',
            'preferred_date' => today()->addDay()->toDateString(),
            'preferred_time_slot' => '18:00 - 20:00',
            'images' => [$photo],
        ], ['Accept' => 'application/json']);

        $repairRes->assertCreated()->assertJsonCount(1, 'images');
        $repairId = (int) $repairRes->json('id');
        $imageUrl = (string) $repairRes->json('images.0.url');

        $repairImage = RepairImage::query()->where('repair_id', $repairId)->firstOrFail();
        Storage::disk('public')->assertExists($repairImage->path);
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', $repairImage->mime_type);

        $overview = $this->withToken($token)->getJson('/api/v1/tenant/overview');
        $overview->assertOk()
            ->assertJsonPath('leases.0.rent', 3100000)
            ->assertJsonPath('leases.0.electricity_rate', 3500)
            ->assertJsonPath('leases.0.water_rate', 15000)
            ->assertJsonPath('leases.0.assets.0.name', 'Máy nước nóng Ariston')
            ->assertJsonPath('leases.0.resident_profiles.0.cccd_masked', '********2345')
            ->assertJsonPath('leases.0.resident_profiles.0.residence_status', 'declared')
            ->assertJsonPath('repairs.0.images.0.url', $imageUrl);

        $this->actingAs($owner)->get("/rentals/records/repair/{$repairId}")
            ->assertOk()
            ->assertSee($imageUrl);
    }

    private function newAdmin(string $email): User
    {
        return User::factory()->create(['email' => $email, 'role' => 'admin', 'is_active' => true]);
    }

    private function createRoom(User $owner, string $building, string $code, int $rent): Room
    {
        return Room::create([
            'owner_id' => $owner->id,
            'building' => $building,
            'code' => $code,
            'rent' => $rent,
            'electricity_rate' => 3500,
            'water_rate' => 15000,
        ]);
    }

    private function createLease(Room $room, string $tenant, ?int $tenantUserId = null, int $deposit = 2500000): Lease
    {
        return Lease::create([
            'room_id' => $room->id,
            'tenant' => $tenant,
            'tenant_user_id' => $tenantUserId,
            'starts_on' => today()->subDays(10)->toDateString(),
            'ends_on' => today()->addDays(20)->toDateString(),
            'deposit' => $deposit,
            'deposit_balance' => $deposit,
        ]);
    }
}
