<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RentalDemoSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@phongtro.local';

    public const ADMIN_PASSWORD = 'Admin@PhongTro2026';

    public const TENANT_EMAIL = 'tenant@phongtro.local';

    public const TENANT_PASSWORD = 'NguoiThue@2026!';

    public const ROOMMATE_EMAIL = 'roommate@phongtro.local';

    public const ROOMMATE_PASSWORD = 'NguoiOChung@2026!';

    /** Tạo dữ liệu mẫu admin, người thuê, phòng, hợp đồng, hóa đơn và yêu cầu liên quan. */
    public function run(): void
    {
        DB::transaction(function (): void {
            $adminId = $this->user(self::ADMIN_EMAIL, 'Quản trị phòng trọ', 'admin', self::ADMIN_PASSWORD);
            $tenantId = $this->user(self::TENANT_EMAIL, 'Nguyễn Minh Anh', 'user', self::TENANT_PASSWORD);
            $roommateId = $this->user(self::ROOMMATE_EMAIL, 'Lê Hoàng Nam', 'user', self::ROOMMATE_PASSWORD);
            $now = now();

            $roomId = $this->room($adminId, 'Dãy A', 'P101', [
                'rent' => 2600000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => 'DayA-Resident', 'wifi_password' => 'PhongTroDemo2026',
                'emergency_contact_name' => 'Ban quản lý', 'emergency_phone' => '0901234567',
                'fire_safety_notes' => 'Bình chữa cháy cạnh cầu thang tầng 1. Lối thoát hiểm ở cuối hành lang.',
                'house_rules' => 'Giữ yên tĩnh sau 22:00. Khóa cổng sau khi ra vào và phân loại rác đúng nơi quy định.',
            ]);
            $leaseId = $this->lease($roomId, $tenantId, 'Nguyễn Minh Anh', today()->subMonths(2)->startOfMonth(), today()->addMonths(9)->endOfMonth(), 2600000);
            DB::table('rental_lease_members')->updateOrInsert(
                ['lease_id' => $leaseId, 'email' => self::ROOMMATE_EMAIL],
                ['user_id' => $roommateId, 'full_name' => 'Lê Hoàng Nam', 'phone' => null,
                    'joined_on' => today()->subMonth()->toDateString(), 'left_on' => null,
                    'created_at' => $now, 'updated_at' => $now],
            );
            $this->invoices($leaseId, 2600000, 3500, 15000);

            $roomTwo = $this->room($adminId, 'Dãy A', 'P102', [
                'rent' => 2400000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => null, 'wifi_password' => null, 'emergency_contact_name' => null,
                'emergency_phone' => null, 'fire_safety_notes' => null, 'house_rules' => null,
            ]);
            $leaseTwo = $this->lease($roomTwo, null, 'Trần Gia Bảo', today()->subMonth()->startOfMonth(), today()->addMonths(5)->endOfMonth(), 2400000);
            $this->invoice($leaseTwo, today()->startOfMonth(), today()->addDays(12), 85, 5, 2400000, 3500, 15000, 80000, null);

            $this->room($adminId, 'Dãy B', 'P201', [
                'rent' => 3000000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => null, 'wifi_password' => null, 'emergency_contact_name' => null,
                'emergency_phone' => null, 'fire_safety_notes' => null, 'house_rules' => null,
            ]);
            DB::table('rental_maintenance')->updateOrInsert(
                ['room_id' => $roomId, 'description' => 'Vệ sinh máy lạnh'],
                ['scheduled_on' => today()->addDays(8)->toDateString(), 'cost' => 0, 'completed_at' => null, 'created_at' => $now, 'updated_at' => $now],
            );
            DB::table('rental_repairs')->updateOrInsert(
                ['lease_id' => $leaseId, 'tenant_id' => $tenantId, 'title' => 'Vòi nước lavabo bị rò'],
                ['description' => 'Nước nhỏ liên tục ở chân vòi, phát hiện tối qua.', 'status' => 'accepted', 'created_at' => $now, 'updated_at' => $now],
            );
            DB::table('rental_lease_requests')->updateOrInsert(
                ['lease_id' => $leaseId, 'tenant_id' => $tenantId, 'request_type' => 'renew'],
                ['requested_date' => today()->addMonths(10)->startOfMonth()->toDateString(), 'note' => 'Xin trao đổi về việc gia hạn hợp đồng.', 'status' => 'pending', 'owner_reply' => null, 'created_at' => $now, 'updated_at' => $now],
            );
        });
    }

    /** Tạo hoặc cập nhật tài khoản mẫu theo email rồi trả về ID của tài khoản. */
    private function user(string $email, string $name, string $role, string $password): int
    {
        DB::table('users')->updateOrInsert(['email' => $email], [
            'full_name' => $name, 'password' => Hash::make($password), 'role' => $role,
            'is_active' => true, 'updated_at' => now(),
        ] + ['created_at' => now()]);

        return (int) DB::table('users')->where('email', $email)->value('id');
    }

    /** Tạo hoặc cập nhật phòng mẫu theo chủ trọ, dãy và mã phòng. */
    private function room(int $ownerId, string $building, string $code, array $details): int
    {
        DB::table('rental_rooms')->updateOrInsert(
            ['owner_id' => $ownerId, 'building' => $building, 'code' => $code],
            $details + ['updated_at' => now(), 'created_at' => now()],
        );

        return (int) DB::table('rental_rooms')->where('owner_id', $ownerId)->where('building', $building)->where('code', $code)->value('id');
    }

    /** Tạo hoặc cập nhật hợp đồng mẫu, có thể để trống tài khoản người thuê liên kết. */
    private function lease(int $roomId, ?int $tenantId, string $tenantName, $startsOn, $endsOn, int $deposit): int
    {
        $match = ['room_id' => $roomId, 'starts_on' => $startsOn->toDateString()];
        DB::table('rental_leases')->updateOrInsert($match, [
            'tenant' => $tenantName, 'starts_on' => $startsOn->toDateString(), 'ends_on' => $endsOn->toDateString(),
            'deposit' => $deposit, 'tenant_user_id' => $tenantId, 'updated_at' => now(), 'created_at' => now(),
        ]);

        return (int) DB::table('rental_leases')->where($match)->value('id');
    }

    /** Tạo nhiều kỳ hóa đơn mẫu, gồm kỳ đã trả và kỳ hiện tại chưa trả. */
    private function invoices(int $leaseId, int $rent, int $electricityRate, int $waterRate): void
    {
        foreach ([90, 100, 110] as $index => $electricity) {
            $period = today()->startOfMonth()->subMonths(3 - $index);
            $water = [4, 5, 5][$index];
            $this->invoice($leaseId, $period, $period->copy()->addDays(9), $electricity, $water, $rent,
                $electricityRate, $waterRate, 80000, $period->lt(today()->startOfMonth()) ? now() : null);
        }

        $period = today()->startOfMonth();
        $this->invoice($leaseId, $period, today()->addDays(5), 170, 8, $rent,
            $electricityRate, $waterRate, 80000, null);
    }

    /** Tạo hoặc cập nhật một hóa đơn với số điện/nước, chi phí và trạng thái thanh toán. */
    private function invoice(int $leaseId, $period, $dueOn, int $electricity, int $water, int $rent,
        int $electricityRate, int $waterRate, int $service, $paidAt): void
    {
        DB::table('rental_invoices')->updateOrInsert(
            ['lease_id' => $leaseId, 'period' => $period->copy()->startOfMonth()->toDateString()],
            [
                'due_on' => $dueOn->toDateString(), 'electricity' => $electricity, 'water' => $water,
                'rent' => $rent, 'electricity_cost' => $electricity * $electricityRate,
                'water_cost' => $water * $waterRate, 'service_cost' => $service, 'paid_at' => $paidAt,
                'created_at' => now(), 'updated_at' => now(),
            ],
        );
    }
}
