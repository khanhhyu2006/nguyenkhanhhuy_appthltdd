<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_a_rental_invoice_and_payment(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy A', 'code' => 'P101', 'rent' => 2500000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $room = DB::table('rental_rooms')->value('id');
        $this->post('/rentals/maintenance', [
            'room_id' => $room, 'description' => 'Vệ sinh máy lạnh', 'scheduled_on' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $task = DB::table('rental_maintenance')->value('id');
        $this->actingAs($other)->post("/rentals/maintenance/{$task}/finish", ['cost' => 150000])->assertNotFound();
        $this->actingAs($owner)->post("/rentals/maintenance/{$task}/finish", ['cost' => 150000])->assertRedirect();
        $this->assertDatabaseHas('rental_maintenance', ['id' => $task, 'cost' => 150000]);
        $lease = ['room_id' => $room, 'tenant' => 'Khách A', 'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31', 'deposit' => 2500000];
        $this->post('/rentals/leases', $lease)->assertSessionHasNoErrors();
        $this->post('/rentals/leases', $lease)->assertSessionHasErrors('room_id');
        $invoice = ['lease_id' => DB::table('rental_leases')->value('id'), 'period' => '2026-12',
            'due_on' => '2026-12-10', 'electricity' => 100, 'water' => 4, 'service_cost' => 90000];
        $this->post('/rentals/invoices', $invoice)->assertSessionHasNoErrors();
        $this->post('/rentals/invoices', $invoice)->assertSessionHasErrors('period');
        $id = DB::table('rental_invoices')->value('id');
        $this->get('/rentals/invoices')->assertOk()->assertSee('3.000.000');
        $this->actingAs($other)->post("/rentals/invoices/{$id}/paid")->assertNotFound();
        $this->get('/rentals/rooms')->assertOk()->assertDontSee('Dãy A · P101')->assertSee('Chưa có phòng.');
        $this->actingAs($owner)->post("/rentals/invoices/{$id}/paid")->assertRedirect();
        $this->assertNotNull(DB::table('rental_invoices')->where('id', $id)->value('paid_at'));
    }

    public function test_validation_errors_are_in_vietnamese_and_invoice_includes_room_rent(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($owner)->post('/rentals/rooms', [
            'building' => 'Dãy V', 'code' => 'P501', 'rent' => 2800000,
            'electricity_rate' => 3500, 'water_rate' => 15000,
        ])->assertSessionHasNoErrors();
        $roomId = (int) DB::table('rental_rooms')->value('id');
        $this->post('/rentals/leases', [
            'room_id' => $roomId, 'tenant' => 'Nguyễn Kiểm Thử',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'deposit' => 2800000,
        ])->assertSessionHasNoErrors();
        $leaseId = (int) DB::table('rental_leases')->value('id');

        $invalid = $this->post('/rentals/invoices', [
            'lease_id' => $leaseId,
            'period' => '2026-12',
            'due_on' => '2026-12-10',
            'electricity' => 'abc',
            'water' => '1.5',
            'service_cost' => 'khong-hop-le',
        ]);
        $invalid->assertSessionHasErrors(['electricity', 'water', 'service_cost']);
        $errors = session('errors')->getBag('default');
        $this->assertStringContainsString('phải là số nguyên', $errors->first('electricity'));
        $this->assertStringContainsString('chỉ số điện', $errors->first('electricity'));
        $this->assertStringContainsString('phải là số nguyên', $errors->first('water'));
        $this->assertStringContainsString('phải là số nguyên', $errors->first('service_cost'));

        // Tạo phiếu thu hợp lệ phải tự cộng sẵn tiền phòng 2.800.000 đ vào tổng.
        $created = $this->post('/rentals/invoices', [
            'lease_id' => $leaseId,
            'period' => '2026-12',
            'due_on' => '2026-12-10',
            'electricity' => 100,
            'water' => 4,
            'service_cost' => 90000,
        ])->assertSessionHasNoErrors();

        $this->assertStringContainsString('2.800.000', (string) $created->getSession()->get('status'));
        $this->assertStringContainsString('3.300.000', (string) $created->getSession()->get('status'));
        $this->assertDatabaseHas('rental_invoices', [
            'lease_id' => $leaseId,
            'rent' => 2800000,
            'electricity_cost' => 350000,
            'water_cost' => 60000,
            'service_cost' => 90000,
        ]);
    }
}
