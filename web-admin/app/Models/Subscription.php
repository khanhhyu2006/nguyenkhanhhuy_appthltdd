<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $table = 'subscriptions';

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function daysUntilRenewal(): ?int
    {
        return $this->next_billing_date
            ? (int) today()->diffInDays(\Illuminate\Support\Carbon::parse($this->next_billing_date)->startOfDay(), false)
            : null;
    }

    public function reminderKey(): string
    {
        return ($this->is_free_trial ? 'trial' : 'renewal').':'.$this->id.':'.substr((string) $this->next_billing_date, 0, 10);
    }

    public function cancellationUrl(): ?string
    {
        $url = $this->template?->official_cancel_url;

        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true) ? $url : null;
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ServiceTemplate::class, 'template_id');
    }
}
