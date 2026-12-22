<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bổ sung dữ liệu người thuê tự khai để lập hồ sơ đăng ký tạm trú. */
    public function up(): void
    {
        Schema::table('rental_resident_profiles', function (Blueprint $table): void {
            $table->foreignId('tenant_user_id')->nullable()->after('lease_id')->constrained('users')->nullOnDelete();
            $table->date('date_of_birth')->nullable()->after('full_name');
            $table->string('gender', 20)->nullable()->after('date_of_birth');
            $table->string('permanent_address', 500)->nullable()->after('phone');
            $table->timestamp('submitted_at')->nullable()->after('residence_expires_on');
            $table->index(['lease_id', 'tenant_user_id']);
        });
    }

    /** Gỡ các trường bổ sung của biểu mẫu tạm trú trên app. */
    public function down(): void
    {
        Schema::table('rental_resident_profiles', function (Blueprint $table): void {
            $table->dropIndex(['lease_id', 'tenant_user_id']);
            $table->dropConstrainedForeignId('tenant_user_id');
            $table->dropColumn(['date_of_birth', 'gender', 'permanent_address', 'submitted_at']);
        });
    }
};
