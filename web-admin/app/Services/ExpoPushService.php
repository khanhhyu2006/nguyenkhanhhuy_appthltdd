<?php

namespace App\Services;

use App\Models\Lease;
use App\Models\PushToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Gửi thông báo đẩy qua Expo Push API tới các thiết bị người thuê đã đăng ký token. */
class ExpoPushService
{
    private const EXPO_PUSH_ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    /** Gửi thông báo tới tất cả thành viên đang thuê trong hợp đồng (chủ hợp đồng & bạn ở ghép). */
    public function notifyLeaseTenants(Lease $lease, string $title, string $body, array $data = []): int
    {
        $lease->loadMissing('members');
        $userIds = [];

        if ($lease->tenant_user_id !== null) {
            $userIds[] = (int) $lease->tenant_user_id;
        }

        foreach ($lease->members as $member) {
            if ($member->left_on === null && $member->user_id !== null) {
                $userIds[] = (int) $member->user_id;
            }
        }

        return $this->sendToUsers($userIds, $title, $body, $data);
    }

    /**
     * Gửi batch thông báo tới danh sách user IDs; bỏ qua lỗi mạng để không làm gián đoạn nghiệp vụ chính.
     *
     * @param  array<int, int>  $userIds
     * @param  array<string, mixed>  $data
     */
    public function sendToUsers(array $userIds, string $title, string $body, array $data = []): int
    {
        $uniqueUserIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($uniqueUserIds === []) {
            return 0;
        }

        $tokens = PushToken::query()
            ->whereIn('user_id', $uniqueUserIds)
            ->pluck('token')
            ->filter(fn (mixed $token): bool => is_string($token) && $this->isValidExpoToken($token))
            ->unique()
            ->values()
            ->all();

        if ($tokens === []) {
            return 0;
        }

        $sent = 0;
        foreach (array_chunk($tokens, 100) as $chunk) {
            $messages = array_map(fn (string $token): array => [
                'to' => $token,
                'sound' => 'default',
                'title' => $title,
                'body' => $body,
                'channelId' => 'rental-alerts',
                'data' => $data,
            ], $chunk);

            try {
                $response = Http::timeout(5)
                    ->acceptJson()
                    ->asJson()
                    ->post(self::EXPO_PUSH_ENDPOINT, $messages);

                if (! $response->successful()) {
                    Log::warning('Expo Push API returned non-2xx status.', ['status' => $response->status()]);

                    continue;
                }

                $tickets = $response->json('data', []);
                $invalidTokens = [];
                foreach ($chunk as $index => $token) {
                    $ticket = is_array($tickets) ? ($tickets[$index] ?? null) : null;
                    if (is_array($ticket) && ($ticket['status'] ?? null) === 'error'
                        && (($ticket['details']['error'] ?? null) === 'DeviceNotRegistered')) {
                        $invalidTokens[] = $token;
                    } else {
                        $sent++;
                    }
                }

                if ($invalidTokens !== []) {
                    PushToken::query()->whereIn('token', $invalidTokens)->delete();
                }
            } catch (Throwable $exception) {
                Log::warning('Expo Push notification dispatch failed.', ['error' => $exception->getMessage()]);
            }
        }

        return $sent;
    }

    /** Xác nhận token có đúng tiền tố của Expo Push Service. */
    private function isValidExpoToken(string $token): bool
    {
        return str_starts_with($token, 'ExponentPushToken[') || str_starts_with($token, 'ExpoPushToken[');
    }
}
