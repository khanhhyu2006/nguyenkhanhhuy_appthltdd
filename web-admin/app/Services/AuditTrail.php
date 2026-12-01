<?php

namespace App\Services;

use App\Models\AdminAudit;
use App\Models\User;

class AuditTrail
{
    public static function record(User $actor, string $action, string $target): void
    {
        $entry = new AdminAudit();
        $entry->forceFill(['actor_id' => $actor->id, 'action' => $action, 'target' => $target])->save();
    }
}
