<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\LeaseRequest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_form_filters_by_building_and_marks_already_billed_rooms(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $period = today()->format('Y-m');

        $roomA = $this->createRoom($owner, 'Dãy A', 'P101', 2500000);
        $roomB = $this->createRoom($owner, 'Dãy B', 'P201', 3000000);

        $leaseA = $this->createLease($roomA, 'Khách A');
        $this->createLease($roomB, 'Khách B');

        Invoice::create([
            'lease_id' => $leaseA->id,
            'period' => $period.'-01',
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 60,
            'water' => 4,
            'rent' => 2500000,
            'electricity_cost' => 210000,
            'water_cost' => 60000,
            'service_cost' => 50000,
            'deposit_offset_amount' => 0,
        ]);

        $allResponse = $this->actingAs($owner)->get("/rentals/invoices/batch?period={$period}");
        $allResponse->assertOk()
            ->assertSee('P101')
            ->assertSee('P201')
            ->assertSee('Đã lập phiếu');

        $filteredResponse = $this->actingAs($owner)->get('/rentals/invoices/batch?'.http_build_query([
            'period' => $period,
            'building' => 'Dãy B',
        ]));
        $filteredResponse->assertOk()
            ->assertSee('P201')
            ->assertDontSee('P101');
    }

    public function test_batch_store_issues_invoices_applies_last_month_deposit_offset_and_skips_existing(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $period = today()->format('Y-m');
        $dueOn = today()->addDays(7)->toDateString();

        $room1 = $this->createRoom($owner, 'Dãy A', 'P101', 2500000);
        $room2 = $this->createRoom($owner, 'Dãy A', 'P102', 2800000);
        $room3 = $this->createRoom($owner, 'Dãy A', 'P103', 2400000);

        $tenant1 = User::factory()->create(['role' => 'user', 'is_active' => true]);

        // Phòng P101 đủ điều kiện cấn trừ cọc tháng cuối (đã duyệt báo nghỉ trước >= 30 ngày cho tháng hiện tại).
        $lease1 = Lease::create([
            'room_id' => $room1->id,
            'tenant' => 'Nguyễn Cuối Kỳ',
            'tenant_user_id' => $tenant1->id,
            'starts_on' => today()->subMonths(3)->startOfMonth()->toDateString(),
            'ends_on' => today()->endOfMonth()->toDateString(),
            'deposit' => 2500000,
            'deposit_balance' => 2500000,
            'allow_last_month_offset' => true,
            'move_out_notice_days' => 30,
        ]);
        $moveOutRequest = new LeaseRequest([
            'lease_id' => $lease1->id,
            'tenant_id' => $tenant1->id,
            'request_type' => 'move_out',
            'requested_date' => today()->endOfMonth()->toDateString(),
            'note' => 'Xin trả phòng cuối tháng này.',
            'status' => 'accepted',
            'owner_reply' => 'Đồng ý cấn trừ tiền cọc tháng cuối.',
        ]);
        $moveOutRequest->created_at = today()->subDays(35);
        $moveOutRequest->updated_at = today()->subDays(35);
        $moveOutRequest->save();

        // Phòng P102 lập mới bình thường.
        $lease2 = $this->createLease($room2, 'Trần Bình Thường');

        // Phòng P103 đã có hóa đơn kỳ này -> sẽ được bỏ qua an toàn.
        $lease3 = $this->createLease($room3, 'Lê Đã Lập');
        Invoice::create([
            'lease_id' => $lease3->id,
            'period' => $period.'-01',
            'due_on' => $dueOn,
            'electricity' => 20,
            'water' => 2,
            'rent' => 2400000,
            'electricity_cost' => 70000,
            'water_cost' => 30000,
            'service_cost' => 50000,
            'deposit_offset_amount' => 0,
        ]);

        $response = $this->actingAs($owner)->post('/rentals/invoices/batch', [
            'period' => $period,
            'due_on' => $dueOn,
            'rows' => [
                ['lease_id' => $lease1->id, 'selected' => '1', 'electricity' => 100, 'water' => 5, 'service_cost' => 50000],
                ['lease_id' => $lease2->id, 'selected' => '1', 'electricity' => 80, 'water' => 4, 'service_cost' => 100000],
                ['lease_id' => $lease3->id, 'selected' => '1', 'electricity' => 99, 'water' => 9, 'service_cost' => 99999],
            ],
        ]);

        $response->assertRedirect('/rentals/invoices')->assertSessionHasNoErrors();

        $invoice1 = Invoice::query()->where('lease_id', $lease1->id)->firstOrFail();
        $this->assertSame(2500000, (int) $invoice1->rent);
        $this->assertSame(350000, (int) $invoice1->electricity_cost);
        $this->assertSame(75000, (int) $invoice1->water_cost);
        $this->assertSame(50000, (int) $invoice1->service_cost);
        $this->assertSame(2500000, (int) $invoice1->deposit_offset_amount);
        $this->assertSame(0, (int) $lease1->fresh()->deposit_balance);

        $invoice2 = Invoice::query()->where('lease_id', $lease2->id)->firstOrFail();
        $this->assertSame(2800000, (int) $invoice2->rent);
        $this->assertSame(280000, (int) $invoice2->electricity_cost);
        $this->assertSame(60000, (int) $invoice2->water_cost);
        $this->assertSame(100000, (int) $invoice2->service_cost);

        $this->assertSame(1, Invoice::query()->where('lease_id', $lease3->id)->count());
        $this->assertSame(20, (int) Invoice::query()->where('lease_id', $lease3->id)->value('electricity'));
    }

    public function test_batch_store_requires_at_least_one_selected_room_and_enforces_owner_scope(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $otherOwner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $period = today()->format('Y-m');
        $dueOn = today()->addDays(5)->toDateString();

        $room = $this->createRoom($owner, 'Dãy A', 'P101', 2500000);
        $lease = $this->createLease($room, 'Khách A');

        $otherRoom = $this->createRoom($otherOwner, 'Dãy X', 'P901', 3000000);
        $otherLease = $this->createLease($otherRoom, 'Khách Khác');

        $this->actingAs($owner)->post('/rentals/invoices/batch', [
            'period' => $period,
            'due_on' => $dueOn,
            'rows' => [
                ['lease_id' => $lease->id, 'electricity' => 10, 'water' => 1, 'service_cost' => 0],
            ],
        ])->assertSessionHasErrors(['rows']);

        $this->actingAs($owner)->post('/rentals/invoices/batch', [
            'period' => $period,
            'due_on' => $dueOn,
            'rows' => [
                ['lease_id' => $otherLease->id, 'selected' => '1', 'electricity' => 10, 'water' => 1, 'service_cost' => 0],
            ],
        ])->assertNotFound();
    }

    public function test_owner_can_open_printable_receipt_while_other_owner_receives_404(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $otherOwner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $room = $this->createRoom($owner, 'Dãy A', 'P105', 2600000);
        $lease = $this->createLease($room, 'Phạm In Phiếu');

        $invoice = Invoice::create([
            'lease_id' => $lease->id,
            'period' => today()->format('Y-m').'-01',
            'due_on' => today()->addDays(5)->toDateString(),
            'electricity' => 70,
            'water' => 3,
            'rent' => 2600000,
            'electricity_cost' => 245000,
            'water_cost' => 45000,
            'service_cost' => 80000,
            'deposit_offset_amount' => 0,
        ]);

        $this->actingAs($owner)->get("/rentals/invoices/{$invoice->id}/print")
            ->assertOk()
            ->assertSee('PHIẾU THU TIỀN PHÒNG TRỌ')
            ->assertSee('Phạm In Phiếu')
            ->assertSee('2.970.000 ₫');

        $this->actingAs($otherOwner)->get("/rentals/invoices/{$invoice->id}/print")
            ->assertNotFound();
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

    private function createLease(Room $room, string $tenant): Lease
    {
        return Lease::create([
            'room_id' => $room->id,
            'tenant' => $tenant,
            'starts_on' => today()->subDays(10)->toDateString(),
            'ends_on' => today()->addMonths(6)->toDateString(),
            'deposit' => $room->rent,
            'deposit_balance' => $room->rent,
        ]);
    }
}
