<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model lưu thông tin ảnh sản phẩm đính kèm bài đăng cộng đồng / pass đồ. */
class CommunityPostImage extends Model
{
    protected $table = 'rental_community_post_images';

    protected $fillable = [
        'post_id',
        'token',
        'path',
        'original_name',
        'mime_type',
        'size',
        'sort_order',
    ];

    /** Bài đăng cộng đồng sở hữu hình ảnh này. */
    public function post(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'post_id');
    }
}
