<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Thêm cột ảnh CCCD (mặt trước & mặt sau) và bảng lưu Expo Push Token. */
    public function up(): void
    {
        Schema::table('rental_resident_profiles', function (Blueprint $table): void {
            $table->string('cccd_front_path', 255)->nullable()->after('cccd_issued_place');
            $table->string('cccd_front_token', 64)->nullable()->unique()->after('cccd_front_path');
            $table->string('cccd_front_mime', 60)->nullable()->after('cccd_front_token');
            $table->string('cccd_back_path', 255)->nullable()->after('cccd_front_mime');
            $table->string('cccd_back_token', 64)->nullable()->unique()->after('cccd_back_path');
            $table->string('cccd_back_mime', 60)->nullable()->after('cccd_back_token');
        });

        Schema::create('rental_push_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token', 255)->unique();
            $table->string('platform', 20);
            $table->string('device_name', 120)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
        });
    }

    /** Hoàn tác thay đổi ảnh CCCD và bảng Expo Push Token. */
    public function down(): void
    {
        Schema::dropIfExists('rental_push_tokens');

        Schema::table('rental_resident_profiles', function (Blueprint $table): void {
            $table->dropUnique(['cccd_front_token']);
            $table->dropUnique(['cccd_back_token']);
            $table->dropColumn([
                'cccd_front_path',
                'cccd_front_token',
                'cccd_front_mime',
                'cccd_back_path',
                'cccd_back_token',
                'cccd_back_mime',
            ]);
        });
    }
};
