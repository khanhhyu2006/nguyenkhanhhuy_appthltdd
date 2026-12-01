<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BillTrackSampleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $ownerIds = [];
            foreach (['Minh Anh', 'Gia Huy', 'Thảo Linh', 'Đức Minh', 'Bảo Ngọc'] as $index => $name) {
                $ownerIds[] = $this->record('users', ['email' => 'sample-'.($index + 1).'@billtrack.example'], [
                    'full_name' => $name, 'role' => 'user', 'is_active' => true,
                    'password' => Hash::make(Str::random(32)), 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $categories = [];
            foreach ([
                'entertainment' => ['Giải trí', 'tv', '#8B2E2E'],
                'music' => ['Âm nhạc', 'music', '#28754F'],
                'work' => ['AI & Công việc', 'cpu', '#74578B'],
                'cloud' => ['Lưu trữ Cloud', 'cloud', '#347997'],
            ] as $slug => [$name, $icon, $color]) {
                $categories[$slug] = $this->record('categories', ['slug' => $slug], [
                    'name' => $name, 'icon' => $icon, 'color_hex' => $color, 'sort_order' => count($categories) + 1,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            foreach (['USD' => 25450, 'EUR' => 26890, 'JPY' => 165.50] as $currency => $rate) {
                $this->record('exchange_rates', ['currency_code' => $currency, 'source_bank' => 'Dữ liệu mẫu BillTrack'], [
                    'rate_to_vnd' => $rate, 'fetched_at' => $now, 'updated_at' => $now,
                ]);
            }

            $plans = [
                ['YouTube Premium', 'Family', 'entertainment', 149000, 'VND', 149000, 0, 2, 'active', false, false],
                ['Spotify', 'Cá nhân', 'music', 59000, 'VND', 59000, 1, 4, 'active', false, false],
                ['ChatGPT Plus', 'Plus', 'work', 20, 'USD', 509000, 2, 6, 'active', false, true],
                ['iCloud+', '200 GB', 'cloud', 69000, 'VND', 69000, 3, 1, 'active', true, false],
                ['Netflix', 'Tiêu chuẩn', 'entertainment', 220000, 'VND', 220000, 4, 10, 'paused', false, false],
                ['Adobe', 'Creative Cloud', 'work', 34.99, 'USD', 890495.50, 0, 14, 'active', false, false],
                ['Google One', '100 GB', 'cloud', 45000, 'VND', 45000, 1, 17, 'cancelled', false, false],
                ['YouTube Premium', 'Cá nhân', 'entertainment', 79000, 'VND', 79000, 2, 20, 'active', false, false],
            ];

            $cancelUrls = [
                'youtube-premium' => 'https://www.youtube.com/paid_memberships',
                'spotify' => 'https://www.spotify.com/account/overview/',
                'chatgpt-plus' => 'https://help.openai.com/en/articles/7232927-how-do-i-cancel-my-chatgpt-subscription',
                'icloud' => 'https://support.apple.com/en-us/108318',
                'netflix' => 'https://www.netflix.com/cancelplan',
                'adobe' => 'https://account.adobe.com/plans',
                'google-one' => 'https://one.google.com/settings',
            ];
            $brandColors = ['youtube-premium' => '#E62117', 'spotify' => '#137A40', 'chatgpt-plus' => '#267864',
                'icloud' => '#2086C9', 'netflix' => '#E50914', 'adobe' => '#DA2525', 'google-one' => '#4285F4'];
            $subscriptions = [];
            foreach ($plans as [$name, $plan, $category, $price, $currency, $vnd, $owner, $days, $status, $trial, $hike]) {
                $ownerId = $ownerIds[$owner];
                $categoryId = $categories[$category];
                $slug = Str::slug($name);
                $package = ['name' => $plan, 'amount' => $price, 'currency' => $currency, 'cycle' => 'monthly'];
                if ($name === 'YouTube Premium' && $plan === 'Family') {
                    $individual = ['name' => 'Cá nhân', 'amount' => 79000, 'currency' => 'VND', 'cycle' => 'monthly'];
                } else {
                    $individual = null;
                }
                $templateId = $this->record('service_templates', ['slug' => $slug], [
                    'category_id' => $categoryId, 'name' => $name, 'is_active' => true,
                    'plans_json' => json_encode(array_values(array_filter([$package, $individual])), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('service_templates')->where('id', $templateId)
                    ->where(fn ($query) => $query->whereNull('brand_color')->orWhere('brand_color', ''))
                    ->update(['brand_color' => $brandColors[$slug], 'updated_at' => $now]);
                $logo = 'logos/'.$slug.'.svg';
                if (is_file(public_path($logo))) {
                    DB::table('service_templates')->where('id', $templateId)
                        ->where(fn ($query) => $query->whereNull('logo_url')->orWhere('logo_url', ''))
                        ->update(['logo_url' => $logo, 'updated_at' => $now]);
                }
                if (isset($cancelUrls[$slug])) {
                    DB::table('service_templates')->where('id', $templateId)
                        ->where(fn ($query) => $query->whereNull('official_cancel_url')->orWhere('official_cancel_url', ''))
                        ->update(['official_cancel_url' => $cancelUrls[$slug], 'updated_at' => $now]);
                }
                $method = $this->record('payment_methods', ['user_id' => $ownerId, 'provider_name' => 'Ví mẫu BillTrack'], [
                    'method_type' => 'ewallet', 'last_four_digits' => '000'.($owner + 1),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $due = $now->copy()->addDays($days)->toDateString();
                $id = $this->record('subscriptions', ['user_id' => $ownerId, 'service_name' => $name, 'plan_name' => $plan], [
                    'category_id' => $categoryId, 'template_id' => $templateId, 'payment_method_id' => $method,
                    'amount' => $price, 'currency' => $currency, 'amount_vnd' => $vnd, 'billing_cycle' => 'monthly',
                    'started_on' => $now->copy()->addDays($days)->subMonthNoOverflow()->toDateString(),
                    'next_billing_date' => $due, 'status' => $status, 'is_free_trial' => $trial, 'price_hike_flagged' => $hike,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $stored = DB::table('subscriptions')->find($id);
                if ($stored->started_on === null && $stored->next_billing_date) {
                    DB::table('subscriptions')->where('id', $id)->update([
                        'started_on' => \Illuminate\Support\Carbon::parse($stored->next_billing_date)->subMonthNoOverflow()->toDateString(),
                    ]);
                }
                $subscriptions[] = $id;
            }

            $chatId = $subscriptions[2];
            $this->record('subscription_histories', ['subscription_id' => $chatId, 'source_type' => 'ai_text'], [
                'billed_date' => $now->copy()->subDays(7)->toDateString(), 'amount' => 20, 'currency' => 'USD',
                'previous_amount' => 18, 'is_price_hike' => true, 'created_at' => $now,
            ]);
            $this->record('ai_ingestion_logs', ['user_id' => $ownerIds[2], 'subscription_id' => $chatId, 'input_type' => 'email_text'], [
                'input_preview' => 'Hóa đơn mẫu ChatGPT Plus. Tổng tiền: 20 USD.',
                'extracted_json' => json_encode(['service_name' => 'ChatGPT Plus', 'amount' => 20, 'currency' => 'USD',
                    'next_billing_date' => $now->copy()->addDays(6)->toDateString()], JSON_THROW_ON_ERROR),
                'status' => 'processed', 'created_at' => $now,
            ]);
            $this->record('ai_ingestion_logs', ['user_id' => $ownerIds[3], 'subscription_id' => $subscriptions[3], 'input_type' => 'receipt_image'], [
                'input_preview' => 'Ảnh hóa đơn mẫu iCloud+ bị mờ.', 'status' => 'failed', 'error_message' => 'Chưa xác định được số tiền.', 'created_at' => $now,
            ]);

            $group = $this->record('subscription_groups', ['subscription_id' => $subscriptions[0], 'group_name' => 'YouTube Gia đình mẫu'], [
                'host_user_id' => $ownerIds[0], 'split_mode' => 'equal', 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach (['Minh Anh' => true, 'Gia Huy' => false] as $name => $paid) {
                $this->record('group_splits', ['group_id' => $group, 'member_name' => $name], [
                    'billing_period' => $now->format('Y-m'), 'amount_due' => 74500, 'payment_status' => $paid ? 'paid' : 'unpaid',
                    'paid_at' => $paid ? $now : null, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $this->record('support_cases', ['user_id' => $ownerIds[0], 'subject' => 'Kiểm tra khoản chia YouTube'], [
                'body' => 'Người dùng mẫu muốn đối chiếu số tiền kỳ này.', 'created_at' => $now, 'updated_at' => $now,
            ]);
        });
    }

    private function record(string $table, array $key, array $values): int
    {
        return (int) (DB::table($table)->where($key)->value('id') ?? DB::table($table)->insertGetId($key + $values));
    }
}
