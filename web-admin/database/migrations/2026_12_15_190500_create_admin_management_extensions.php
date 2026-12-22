<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tạo bảng hồ sơ CCCD/tạm trú, thông báo dãy trọ, tài sản phòng, nhật ký quản trị và cột thanh lý hợp đồng. */
    public function up(): void
    {
        Schema::create('rental_resident_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained('rental_leases')->cascadeOnDelete();
            $table->string('full_name', 120);
            $table->string('role_type', 20)->default('primary');
            $table->string('phone', 30)->nullable();
            $table->string('cccd_number', 30);
            $table->date('cccd_issued_on')->nullable();
            $table->string('cccd_issued_place', 150)->nullable();
            $table->string('residence_status', 20)->default('pending');
            $table->date('residence_expires_on')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'residence_status']);
        });

        Schema::table('rental_leases', function (Blueprint $table): void {
            $table->timestamp('settled_at')->nullable()->after('overdue_offset_days');
            $table->json('settlement_summary')->nullable()->after('settled_at');
        });

        Schema::create('rental_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('building', 80)->nullable();
            $table->string('title', 160);
            $table->text('body');
            $table->string('priority', 20)->default('normal');
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
            $table->index(['owner_id', 'building']);
        });

        Schema::create('rental_room_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rental_rooms')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('condition', 20)->default('good');
            $table->unsignedInteger('estimated_value')->default(0);
            $table->string('note', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('rental_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('target_type', 60);
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('summary', 500);
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['owner_id', 'created_at']);
        });
    }

    /** Hoàn tác các bảng và cột mở rộng quản trị. */
    public function down(): void
    {
        Schema::dropIfExists('rental_audit_logs');
        Schema::dropIfExists('rental_room_assets');
        Schema::dropIfExists('rental_announcements');
        Schema::table('rental_leases', function (Blueprint $table): void {
            $table->dropColumn(['settled_at', 'settlement_summary']);
        });
        Schema::dropIfExists('rental_resident_profiles');
    }
};
