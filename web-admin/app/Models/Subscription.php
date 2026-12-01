<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $table = 'subscriptions';

    // Liên kết gói với tài khoản khách qua user_id.
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Tính số ngày đến kỳ tiếp theo và giữ dấu âm khi quá hạn.
    public function daysUntilRenewal(): ?int
    {
        return $this->next_billing_date
            ? (int) today()->diffInDays(\Illuminate\Support\Carbon::parse($this->next_billing_date)->startOfDay(), false)
            : null;
    }

    // Tạo khóa chống trùng từ loại nhắc, ID gói và ngày đến hạn.
    public function reminderKey(): string
    {
        return ($this->is_free_trial ? 'trial' : 'renewal').':'.$this->id.':'.substr((string) $this->next_billing_date, 0, 10);
    }

    // Lấy link hủy chính thức có giao thức HTTP hoặc HTTPS.
    public function cancellationUrl(): ?string
    {
        $url = $this->template?->official_cancel_url;

        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true) ? $url : null;
    }

    // Liên kết gói của khách với mẫu dịch vụ.
    public function template(): BelongsTo
    {
        return $this->belongsTo(ServiceTemplate::class, 'template_id');
    }
}
