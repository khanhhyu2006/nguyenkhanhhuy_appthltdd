<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Model đại diện tin mua chung, thanh lý, tìm người ở ghép hoặc sang nhượng. */
class CommunityPost extends Model
{
    protected $table = 'rental_community_posts';

    protected $fillable = [
        'owner_id', 'building', 'lease_id', 'author_id', 'kind', 'title', 'body', 'price',
        'item_condition', 'status', 'reviewed_by', 'reviewed_at', 'moderation_note',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    /** Chủ trọ quản lý dãy nhà đăng tin. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** Hợp đồng dùng để xác định dãy trọ của tin. */
    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    /** Người thuê tạo tin này. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Quản trị viên/chủ trọ đã duyệt tin, nếu có. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Danh sách người thuê đã bấm quan tâm tin. */
    public function members(): HasMany
    {
        return $this->hasMany(CommunityPostMember::class, 'post_id');
    }

    /** Danh sách hình ảnh sản phẩm gắn với bài đăng. */
    public function images(): HasMany
    {
        return $this->hasMany(CommunityPostImage::class, 'post_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** Danh sách bình luận trao đổi gắn với bài đăng. */
    public function comments(): HasMany
    {
        return $this->hasMany(CommunityPostComment::class, 'post_id')
            ->orderBy('id');
    }
}
