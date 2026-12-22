<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tạo bảng lưu ảnh hiện trường kèm theo yêu cầu báo hỏng của người thuê. */
    public function up(): void
    {
        Schema::create('rental_repair_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('repair_id')->constrained('rental_repairs')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 80);
            $table->unsignedInteger('size')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /** Xóa bảng ảnh báo hỏng nếu hoàn tác migration. */
    public function down(): void
    {
        Schema::dropIfExists('rental_repair_images');
    }
};
