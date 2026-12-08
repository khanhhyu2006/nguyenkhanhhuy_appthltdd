<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tạo bảng người ở ghép gắn với một hợp đồng thuê. */
    public function up(): void
    {
        Schema::create('rental_lease_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained('rental_leases')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name', 150);
            $table->string('email', 191)->nullable();
            $table->string('phone', 30)->nullable();
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->timestamps();
            $table->index(['lease_id', 'left_on']);
        });
    }

    /** Xóa bảng thành viên hợp đồng khi rollback migration. */
    public function down(): void
    {
        Schema::dropIfExists('rental_lease_members');
    }
};
