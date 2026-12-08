<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện người ở ghép trong bảng rental_lease_members. */
class LeaseMember extends Model
{
    protected $table = 'rental_lease_members';

    protected $fillable = ['lease_id', 'user_id', 'full_name', 'email', 'phone', 'joined_on', 'left_on'];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'left_on' => 'date'];
    }

    /** Hợp đồng mà thành viên này đang ở cùng. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Tài khoản app đã liên kết theo email, nếu người đó có tài khoản. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
