<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model cho bản ghi người thuê quan tâm một tin cộng đồng. */
class CommunityPostMember extends Model
{
    protected $table = 'rental_community_post_members';

    protected $fillable = ['post_id', 'user_id'];

    /** Tin cộng đồng mà người thuê đã quan tâm. */
    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'post_id');
    }

    /** Tài khoản người thuê đã quan tâm tin. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
