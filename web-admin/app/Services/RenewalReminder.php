<?php

namespace App\Services;

use App\Models\AdminNotice;
use App\Models\NotificationTemplate;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RenewalReminder
{
    // Quét các gói đang hoạt động và tạo nhắc khi đã đến ngưỡng nhắc trước.
    public function generate(): int
    {
        $today = today();
        $messages = NotificationTemplate::pluck('body', 'kind')->all();
        $inserted = 0;

        Subscription::query()->with('template:id,official_cancel_url')
            ->whereNull('deleted_at')->where('status', 'active')->whereNotNull('reminder_days')
            ->whereBetween('next_billing_date', [$today->toDateString(), $today->copy()->addDays(90)->toDateString()])
            ->whereIn('user_id', User::query()->where('role', 'user')->where('is_active', true)->select('id'))
            ->chunkById(200, function ($subscriptions) use (&$inserted, $today, $messages): void {
                foreach ($subscriptions as $subscription) {
                    $days = (int) $today->diffInDays(Carbon::parse($subscription->next_billing_date)->startOfDay(), false);
                    if ($days <= $subscription->reminder_days && $this->record($subscription, null, $messages)) {
                        $inserted++;
                    }
                }
            });

        return $inserted;
    }

    // Tạo thông báo cho một kỳ và dùng khóa để tránh ghi trùng.
    public function record(Subscription $subscription, ?User $actor, ?array $messages = null): bool
    {
        $kind = $subscription->is_free_trial ? 'trial' : 'renewal';
        $fallback = 'Gói {service_name} còn {days_left} ngày. Chi phí dự kiến {amount}.';
        $template = $messages === null ? NotificationTemplate::where('kind', $kind)->value('body') : ($messages[$kind] ?? null);
        $date = Carbon::parse($subscription->next_billing_date)->startOfDay();
        $body = strtr($template ?? $fallback, [
            '{service_name}' => $subscription->service_name,
            '{amount}' => number_format((float) $subscription->amount_vnd, 0, ',', '.').' ₫',
            '{days_left}' => (string) max(0, (int) today()->diffInDays($date, false)),
        ]);

        return DB::transaction(function () use ($subscription, $actor, $kind, $body): bool {
            $created = AdminNotice::query()->insertOrIgnore([
                'user_id' => $subscription->user_id, 'actor_id' => $actor?->id, 'subscription_id' => $subscription->id,
                'kind' => $kind, 'title' => $kind === 'trial' ? 'Sắp hết dùng thử' : 'Nhắc gia hạn',
                'body' => $body, 'action_url' => $subscription->cancellationUrl(),
                'dedupe_key' => $subscription->reminderKey(), 'created_at' => now(), 'updated_at' => now(),
            ]) > 0;
            if ($created && config('integrations.deliver_notices')) {
                $id = AdminNotice::where('dedupe_key', $subscription->reminderKey())->value('id');
                foreach (['email', 'telegram'] as $channel) {
                    \App\Jobs\DeliverBillTrackNotice::dispatch($id, $channel)->afterCommit();
                }
            }
            if ($created && $actor) {
                AuditTrail::record($actor, 'Tạo nhắc hạn', 'Gói #'.$subscription->id);
            }

            return $created;
        });
    }
}
