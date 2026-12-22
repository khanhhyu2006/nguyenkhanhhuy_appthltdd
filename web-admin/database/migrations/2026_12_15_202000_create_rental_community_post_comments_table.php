<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tạo bảng lưu bình luận trao đổi trực tiếp trên bài đăng cộng đồng và pass đồ. */
    public function up(): void
    {
        Schema::create('rental_community_post_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('rental_community_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 500);
            $table->timestamps();
            $table->index(['post_id', 'id']);
        });
    }

    /** Xóa bảng bình luận bài đăng cộng đồng khi rollback. */
    public function down(): void
    {
        Schema::dropIfExists('rental_community_post_comments');
    }
};
