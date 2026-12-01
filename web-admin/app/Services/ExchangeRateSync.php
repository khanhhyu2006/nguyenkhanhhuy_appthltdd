<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ExchangeRateSync
{
    // Lấy tỷ giá từ nguồn cấu hình và cập nhật dữ liệu quy đổi.
    public function run(): int
    {
        $rates = Http::withOptions(['verify' => config('integrations.ca_bundle') ?: true])->timeout(12)->get('https://api.frankfurter.dev/v2/rates', [
            'base' => 'VND', 'quotes' => 'USD,EUR,GBP,JPY',
        ])->throw()->json();
        $count = 0;
        foreach ($rates as $rate) {
            if (!in_array($rate['quote'] ?? null, ['USD', 'EUR', 'GBP', 'JPY'], true)
                || !is_numeric($rate['rate'] ?? null) || $rate['rate'] <= 0
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $rate['date'] ?? '')) continue;
            $key = ['currency_code' => $rate['quote'], 'source_bank' => 'Frankfurter', 'fetched_at' => $rate['date'].' 00:00:00'];
            DB::table('exchange_rates')->updateOrInsert($key, ['rate_to_vnd' => round(1 / $rate['rate'], 4), 'updated_at' => now()]);
            $count++;
        }
        if (!$count) throw new \RuntimeException('Nguồn tỷ giá không trả về bản ghi hợp lệ.');
        return $count;
    }
}
