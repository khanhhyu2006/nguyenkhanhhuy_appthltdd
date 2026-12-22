<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bình luận trao đổi của cư dân trên bài đăng cộng đồng hoặc pass đồ. */
class CommunityPostComment extends Model
{
    protected $table = 'rental_community_post_comments';

    protected $fillable = ['post_id', 'user_id', 'body'];

    /** Bài đăng cộng đồng chứa bình luận này. */
    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'post_id');
    }

    /** Cư dân đã viết bình luận. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
