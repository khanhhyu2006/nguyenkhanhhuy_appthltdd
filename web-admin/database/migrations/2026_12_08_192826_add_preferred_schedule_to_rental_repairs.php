<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bổ sung ngày và khung giờ hẹn người thuê có mặt tại phòng để bảo trì. */
    public function up(): void
    {
        Schema::table('rental_repairs', function (Blueprint $table): void {
            $table->date('preferred_date')->nullable()->after('description');
            $table->string('preferred_time_slot', 40)->nullable()->after('preferred_date');
        });
    }

    /** Gỡ các cột hẹn giờ khi rollback migration. */
    public function down(): void
    {
        Schema::table('rental_repairs', function (Blueprint $table): void {
            $table->dropColumn(['preferred_date', 'preferred_time_slot']);
        });
    }
};
