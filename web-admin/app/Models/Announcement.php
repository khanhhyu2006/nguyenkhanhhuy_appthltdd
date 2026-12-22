<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model đại diện thông báo chung theo dãy trọ hoặc toàn khu trong rental_announcements. */
class Announcement extends Model
{
    protected $table = 'rental_announcements';

    protected $fillable = [
        'owner_id', 'building', 'title', 'body', 'priority', 'is_pinned',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
        ];
    }

    /** Chủ trọ phát hành thông báo này. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
