<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class DeliverBillTrackNotice implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $noticeId, public string $channel) {}

    // Gửi nội dung thông báo theo kênh và cấu hình hiện có.
    public function handle(): void
    {
        $notice = DB::table('admin_notices')->find($this->noticeId);
        $user = $notice ? DB::table('users')->find($notice->user_id) : null;
        if (!$user?->is_active || !config('integrations.deliver_notices')) return;
        $text = $notice->title."\n".$notice->body.($notice->action_url ? "\n".$notice->action_url : '');

        if ($this->channel === 'email' && config('mail.default') === 'smtp') {
            Mail::raw($text, fn ($message) => $message->to($user->email)->subject($notice->title));
        } elseif ($this->channel === 'telegram' && config('integrations.telegram_token') && $user->telegram_chat_id) {
            try {
                $token = config('integrations.telegram_token');
                Http::withOptions(['verify' => config('integrations.ca_bundle') ?: true])->timeout(15)
                    ->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                        'chat_id' => $user->telegram_chat_id, 'text' => $text,
                    ])->throw();
            } catch (\Throwable) {
                throw new \RuntimeException('Telegram chưa gửi được thông báo.');
            }
        }
    }
}
