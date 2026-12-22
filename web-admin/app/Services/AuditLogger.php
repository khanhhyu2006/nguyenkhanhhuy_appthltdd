<?php

namespace App\Services;

use App\Models\AuditLog;

/** Dịch vụ ghi nhận nhật ký hoạt động quản trị để đối soát thay đổi dữ liệu. */
class AuditLogger
{
    /** Ghi một dòng nhật ký vào bảng rental_audit_logs. */
    public function record(
        int $ownerId,
        ?int $actorId,
        string $action,
        string $targetType,
        ?int $targetId,
        string $summary,
        array $meta = [],
    ): AuditLog {
        return AuditLog::create([
            'owner_id' => $ownerId,
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'summary' => mb_substr(trim($summary), 0, 500),
            'meta' => $meta !== [] ? $meta : null,
            'created_at' => now(),
        ]);
    }
}
