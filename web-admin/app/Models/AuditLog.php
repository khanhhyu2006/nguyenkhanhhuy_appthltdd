<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model nhật ký hoạt động quản trị trong bảng rental_audit_logs. */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'rental_audit_logs';

    protected $fillable = [
        'owner_id', 'actor_id', 'action', 'target_type', 'target_id', 'summary', 'meta', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** Tài khoản quản trị thực hiện thao tác. */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
