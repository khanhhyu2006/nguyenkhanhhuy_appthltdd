<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bổ sung tình trạng sản phẩm và bảng lưu hình ảnh cho bài đăng cộng đồng / pass đồ. */
    public function up(): void
    {
        Schema::table('rental_community_posts', function (Blueprint $table): void {
            $table->string('item_condition', 30)->nullable()->after('price');
        });

        Schema::create('rental_community_post_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained('rental_community_posts')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['post_id', 'sort_order']);
        });
    }

    /** Gỡ bảng hình ảnh và cột tình trạng sản phẩm khi rollback. */
    public function down(): void
    {
        Schema::dropIfExists('rental_community_post_images');

        Schema::table('rental_community_posts', function (Blueprint $table): void {
            $table->dropColumn('item_condition');
        });
    }
};
