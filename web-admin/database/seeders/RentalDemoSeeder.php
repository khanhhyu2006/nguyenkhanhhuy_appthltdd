<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RentalDemoSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@phongtro.local';

    public const ADMIN_PASSWORD = 'Admin@PhongTro2026';

    public const TENANT_EMAIL = 'tenant@phongtro.local';

    public const TENANT_PASSWORD = 'NguoiThue@2026!';

    public const ROOMMATE_EMAIL = 'roommate@phongtro.local';

    public const ROOMMATE_PASSWORD = 'NguoiOChung@2026!';

    public const NEIGHBOR_EMAIL = 'neighbor@phongtro.local';

    public const NEIGHBOR_PASSWORD = 'CuDanP102@2026!';

    /** Tạo đầy đủ dữ liệu kiểm thử cho tất cả bảng của Web Admin và App người thuê. */
    public function run(): void
    {
        DB::transaction(function (): void {
            $adminId = $this->user(self::ADMIN_EMAIL, 'Quản trị phòng trọ', 'admin', self::ADMIN_PASSWORD);
            $tenantId = $this->user(self::TENANT_EMAIL, 'Nguyễn Minh Anh', 'user', self::TENANT_PASSWORD);
            $roommateId = $this->user(self::ROOMMATE_EMAIL, 'Lê Hoàng Nam', 'user', self::ROOMMATE_PASSWORD);
            $neighborId = $this->user(self::NEIGHBOR_EMAIL, 'Trần Gia Bảo', 'user', self::NEIGHBOR_PASSWORD);
            $now = now();

            $roomOne = $this->room($adminId, 'Dãy A', 'P101', [
                'rent' => 2600000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => 'DayA-Resident', 'wifi_password' => 'PhongTroDemo2026',
                'emergency_contact_name' => 'Ban quản lý', 'emergency_phone' => '0901234567',
                'fire_safety_notes' => 'Bình chữa cháy cạnh cầu thang tầng 1. Lối thoát hiểm ở cuối hành lang.',
                'house_rules' => 'Giữ yên tĩnh sau 22:00. Khóa cổng sau khi ra vào và phân loại rác đúng nơi quy định.',
            ]);
            $leaseOne = $this->lease($roomOne, $tenantId, 'Nguyễn Minh Anh', today()->subMonths(2)->startOfMonth(), today()->addMonths(9)->endOfMonth(), 2600000);
            DB::table('rental_lease_members')->updateOrInsert(
                ['lease_id' => $leaseOne, 'email' => self::ROOMMATE_EMAIL],
                [
                    'user_id' => $roommateId, 'full_name' => 'Lê Hoàng Nam', 'phone' => '0912345678',
                    'joined_on' => today()->subMonth()->toDateString(), 'left_on' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
            );
            $this->invoices($leaseOne, 2600000, 3500, 15000);

            $roomTwo = $this->room($adminId, 'Dãy A', 'P102', [
                'rent' => 2400000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => 'DayA-Resident', 'wifi_password' => 'PhongTroDemo2026',
                'emergency_contact_name' => 'Ban quản lý', 'emergency_phone' => '0901234567',
                'fire_safety_notes' => 'Bình chữa cháy cạnh cầu thang tầng 1.',
                'house_rules' => 'Giữ yên tĩnh sau 22:00.',
            ]);
            $leaseTwo = $this->lease($roomTwo, $neighborId, 'Trần Gia Bảo', today()->subMonth()->startOfMonth(), today()->addMonths(5)->endOfMonth(), 2400000);
            $this->invoice($leaseTwo, today()->startOfMonth()->subMonth(), today()->startOfMonth()->subMonth()->addDays(9), 78, 4, 2400000, 3500, 15000, 80000, now()->subDays(20));
            $this->invoice($leaseTwo, today()->startOfMonth(), today()->addDays(12), 85, 5, 2400000, 3500, 15000, 80000, null);

            $roomThree = $this->room($adminId, 'Dãy A', 'P103', [
                'rent' => 2500000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => 'DayA-Resident', 'wifi_password' => 'PhongTroDemo2026',
                'emergency_contact_name' => 'Ban quản lý', 'emergency_phone' => '0901234567',
                'fire_safety_notes' => null, 'house_rules' => null,
            ]);
            $leaseThree = $this->lease($roomThree, null, 'Phạm Thu Hà', today()->subMonths(5)->startOfMonth(), today()->addDays(20), 2500000);
            $this->invoice($leaseThree, today()->startOfMonth(), today()->subDays(3), 95, 5, 2500000, 3500, 15000, 80000, null);

            $roomFour = $this->room($adminId, 'Dãy B', 'P201', [
                'rent' => 3000000, 'electricity_rate' => 3500, 'water_rate' => 15000,
                'wifi_name' => null, 'wifi_password' => null, 'emergency_contact_name' => null,
                'emergency_phone' => null, 'fire_safety_notes' => null, 'house_rules' => null,
            ]);

            // Lịch bảo trì (đang chờ và đã hoàn tất trong tháng)
            DB::table('rental_maintenance')->updateOrInsert(
                ['room_id' => $roomOne, 'description' => 'Vệ sinh máy lạnh'],
                ['scheduled_on' => today()->addDays(8)->toDateString(), 'cost' => 0, 'completed_at' => null, 'created_at' => $now, 'updated_at' => $now],
            );
            DB::table('rental_maintenance')->updateOrInsert(
                ['room_id' => $roomTwo, 'description' => 'Kiểm tra và thay aptomat tổng'],
                ['scheduled_on' => today()->subDays(2)->toDateString(), 'cost' => 250000, 'completed_at' => now()->subDay(), 'created_at' => $now, 'updated_at' => $now],
            );
            DB::table('rental_maintenance')->updateOrInsert(
                ['room_id' => $roomFour, 'description' => 'Sơn dặm tường phòng trống trước khi đón khách'],
                ['scheduled_on' => today()->addDays(3)->toDateString(), 'cost' => 0, 'completed_at' => null, 'created_at' => $now, 'updated_at' => $now],
            );

            // Yêu cầu sửa chữa đủ trạng thái kèm lịch hẹn giờ có mặt tại phòng
            DB::table('rental_repairs')->updateOrInsert(
                ['lease_id' => $leaseOne, 'tenant_id' => $tenantId, 'title' => 'Vòi nước lavabo bị rò'],
                [
                    'description' => 'Nước nhỏ liên tục ở chân vòi, phát hiện tối qua.',
                    'preferred_date' => today()->addDay()->toDateString(),
                    'preferred_time_slot' => '18:00 - 20:00',
                    'status' => 'accepted', 'created_at' => $now, 'updated_at' => $now,
                ],
            );
            DB::table('rental_repairs')->updateOrInsert(
                ['lease_id' => $leaseOne, 'tenant_id' => $tenantId, 'title' => 'Đèn ban công bị chập chờn'],
                [
                    'description' => 'Bật công tắc lúc sáng lúc tắt, nhờ chủ trọ kiểm tra bóng và đui đèn.',
                    'preferred_date' => today()->addDays(2)->toDateString(),
                    'preferred_time_slot' => '08:00 - 10:00',
                    'status' => 'submitted', 'created_at' => $now, 'updated_at' => $now,
                ],
            );
            DB::table('rental_repairs')->updateOrInsert(
                ['lease_id' => $leaseTwo, 'tenant_id' => $neighborId, 'title' => 'Ổ khóa cửa chính hơi kẹt'],
                [
                    'description' => 'Tra chìa vào xoay khá cứng, cần bôi trơn hoặc thay lõi khóa.',
                    'preferred_date' => today()->toDateString(),
                    'preferred_time_slot' => '14:00 - 16:00',
                    'status' => 'scheduled', 'created_at' => $now, 'updated_at' => $now,
                ],
            );

            // Yêu cầu gia hạn / trả phòng
            DB::table('rental_lease_requests')->updateOrInsert(
                ['lease_id' => $leaseOne, 'tenant_id' => $tenantId, 'request_type' => 'renew'],
                ['requested_date' => today()->addMonths(10)->startOfMonth()->toDateString(), 'note' => 'Xin trao đổi về việc gia hạn hợp đồng thêm 1 năm.', 'status' => 'pending', 'owner_reply' => null, 'created_at' => $now, 'updated_at' => $now],
            );
            DB::table('rental_lease_requests')->updateOrInsert(
                ['lease_id' => $leaseTwo, 'tenant_id' => $neighborId, 'request_type' => 'move_out'],
                ['requested_date' => today()->addMonths(2)->endOfMonth()->toDateString(), 'note' => 'Dự kiến chuyển công tác gần công ty, báo trước để chủ trọ sắp xếp.', 'status' => 'pending', 'owner_reply' => null, 'created_at' => $now, 'updated_at' => $now],
            );

            // Tin cộng đồng & Pass đồ (kèm ảnh sản phẩm thật lưu trong storage + DB)
            $passFanPostId = $this->communityPost($adminId, 'Dãy A', $leaseTwo, $neighborId, 'market', 'Pass quạt đứng Senko còn mới 95%', [
                'body' => 'Mình sắp lắp máy lạnh nên pass lại quạt đứng Senko chạy rất êm, đủ lồng bảo vệ và 3 mức gió. Xem và test trực tiếp tại phòng P102 buổi tối.',
                'price' => 250000,
                'item_condition' => 'like_new',
                'status' => 'active',
            ]);
            $this->seedPostImage($passFanPostId, 0, 'community-posts/seed/quat-senko-1.png', 'quat-senko-1.png', [245, 180, 95], [22, 89, 68]);
            $this->seedPostImage($passFanPostId, 1, 'community-posts/seed/quat-senko-2.png', 'quat-senko-2.png', [224, 242, 254], [14, 116, 144]);
            $this->joinPost($passFanPostId, $roommateId);

            $passShelfPostId = $this->communityPost($adminId, 'Dãy A', $leaseTwo, $neighborId, 'market', 'Tặng kệ sách gỗ 3 tầng gọn nhẹ', [
                'body' => 'Kệ còn chắc chắn, kích thước 60x30x90cm phù hợp bàn học phòng trọ. Bạn nào cùng dãy cần thì bấm quan tâm rồi ghé lấy giúp mình nhé.',
                'price' => 0,
                'item_condition' => 'free',
                'status' => 'active',
            ]);
            $this->seedPostImage($passShelfPostId, 0, 'community-posts/seed/ke-sach-go.png', 'ke-sach-go.png', [220, 252, 231], [21, 128, 61]);

            $groupBuyPostId = $this->communityPost($adminId, 'Dãy A', $leaseOne, $tenantId, 'group_buy', 'Gom đơn nước suối bình 20L giao tối nay', [
                'body' => 'Mình gọi đại lý giao nước lúc 19h tối nay, từ 4 bình trở lên được miễn phí ship lên tầng. Ai đặt cùng thì đăng ký nha.',
                'price' => 22000,
                'item_condition' => null,
                'status' => 'active',
            ]);
            $this->joinPost($groupBuyPostId, $roommateId);
            $this->joinPost($groupBuyPostId, $neighborId);

            $this->communityPost($adminId, 'Dãy A', $leaseTwo, $neighborId, 'roommate', 'Tìm 1 bạn nam ở ghép phòng P102 Dãy A', [
                'body' => 'Phòng rộng 22m2 có gác lửng, sạch sẽ, ưu tiên sinh viên hoặc người đi làm gọn gàng, không hút thuốc.',
                'price' => 1200000,
                'item_condition' => null,
                'status' => 'pending',
            ]);

            // Yêu cầu nhờ nhận hàng (1 đang chờ nhận hộ, 1 đã có người nhận giúp)
            DB::table('rental_parcel_requests')->updateOrInsert(
                ['owner_id' => $adminId, 'lease_id' => $leaseTwo, 'description' => 'Nhờ nhận hộ gói hàng Shopee nhỏ, đã thanh toán không COD'],
                [
                    'building' => 'Dãy A', 'author_id' => $neighborId, 'status' => 'open',
                    'helper_id' => null, 'claimed_at' => null, 'completed_at' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
            );
            DB::table('rental_parcel_requests')->updateOrInsert(
                ['owner_id' => $adminId, 'lease_id' => $leaseOne, 'description' => 'Nhờ nhận giúp thùng sách giao khoảng 14h chiều nay'],
                [
                    'building' => 'Dãy A', 'author_id' => $tenantId, 'status' => 'claimed',
                    'helper_id' => $neighborId, 'claimed_at' => now()->subHour(), 'completed_at' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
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
        $existing = DB::table('rental_leases')->where($match)->first();
        $leaseId = null;

        if (! $existing) {
            $leaseId = (int) DB::table('rental_leases')->insertGetId([
                'room_id' => $roomId,
                'tenant' => $tenantName,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'deposit' => $deposit,
                'deposit_balance' => $deposit,
                'tenant_user_id' => $tenantId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $leaseId = (int) $existing->id;
            $hasTransactions = DB::table('rental_deposit_transactions')->where('lease_id', $leaseId)->exists();
            $updates = [
                'tenant' => $tenantName,
                'ends_on' => $endsOn->toDateString(),
                'deposit' => $deposit,
                'tenant_user_id' => $tenantId,
                'updated_at' => now(),
            ];
            if ((int) ($existing->deposit_balance ?? 0) === 0 && ! $hasTransactions) {
                $updates['deposit_balance'] = $deposit;
            }
            DB::table('rental_leases')->where('id', $leaseId)->update($updates);
        }

        if ($deposit > 0 && ! DB::table('rental_deposit_transactions')->where('lease_id', $leaseId)->where('type', 'initial')->exists()) {
            DB::table('rental_deposit_transactions')->insert([
                'lease_id' => $leaseId,
                'invoice_id' => null,
                'actor_id' => null,
                'type' => 'initial',
                'amount' => $deposit,
                'balance_after' => $deposit,
                'reason' => 'Nhận tiền cọc ban đầu theo hợp đồng thuê.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $leaseId;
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

    /** Tạo hoặc cập nhật bài đăng cộng đồng / pass đồ và trả về ID. */
    private function communityPost(int $ownerId, string $building, int $leaseId, int $authorId, string $kind, string $title, array $attributes): int
    {
        $match = ['owner_id' => $ownerId, 'lease_id' => $leaseId, 'kind' => $kind, 'title' => $title];
        DB::table('rental_community_posts')->updateOrInsert($match, $attributes + [
            'building' => $building,
            'author_id' => $authorId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('rental_community_posts')->where($match)->value('id');
    }

    /** Ghi nhận lượt quan tâm cho bài cộng đồng nếu chưa tồn tại. */
    private function joinPost(int $postId, int $userId): void
    {
        DB::table('rental_community_post_members')->updateOrInsert(
            ['post_id' => $postId, 'user_id' => $userId],
            ['created_at' => now(), 'updated_at' => now()],
        );
    }

    /** Tạo file ảnh PNG hợp lệ trên disk public và liên kết vào bảng rental_community_post_images. */
    private function seedPostImage(int $postId, int $sortOrder, string $path, string $originalName, array $bgRgb, array $accentRgb): void
    {
        $pngBinary = $this->buildSamplePng(320, 220, $bgRgb, $accentRgb);
        Storage::disk('public')->put($path, $pngBinary);

        $existing = DB::table('rental_community_post_images')
            ->where('post_id', $postId)
            ->where('path', $path)
            ->first();

        if ($existing) {
            DB::table('rental_community_post_images')->where('id', $existing->id)->update([
                'sort_order' => $sortOrder,
                'size' => strlen($pngBinary),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('rental_community_post_images')->insert([
            'post_id' => $postId,
            'token' => Str::random(40),
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => 'image/png',
            'size' => strlen($pngBinary),
            'sort_order' => $sortOrder,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Tạo ảnh PNG màu minh họa (không phụ thuộc ext-gd) cho dữ liệu kiểm thử Pass đồ. */
    private function buildSamplePng(int $width, int $height, array $bgRgb, array $accentRgb): string
    {
        $raw = '';
        $border = 18;
        $centerX = (int) ($width / 2);
        $centerY = (int) ($height / 2);

        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00";
            for ($x = 0; $x < $width; $x++) {
                $inFrame = $x >= $border && $x < ($width - $border) && $y >= $border && $y < ($height - $border);
                $dx = $x - $centerX;
                $dy = $y - $centerY;
                $distSq = $dx * $dx + $dy * $dy;
                $isBadge = $distSq <= 42 * 42 && $distSq >= 22 * 22;
                $isDot = $distSq <= 10 * 10;

                if ($isBadge || $isDot || ! $inFrame) {
                    [$r, $g, $b] = $accentRgb;
                } else {
                    [$r, $g, $b] = $bgRgb;
                }
                $raw .= chr($r).chr($g).chr($b);
            }
        }

        $ihdr = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $idat = gzcompress($raw, 6);

        return "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', $ihdr)
            .$this->pngChunk('IDAT', $idat ?: '')
            .$this->pngChunk('IEND', '');
    }

    /** Đóng gói một chunk PNG chuẩn với CRC32. */
    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }
}
