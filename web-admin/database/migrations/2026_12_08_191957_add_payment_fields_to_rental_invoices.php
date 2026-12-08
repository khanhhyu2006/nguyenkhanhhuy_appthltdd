<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bổ sung thông tin thanh toán trực tiếp qua app cho bảng hóa đơn. */
    public function up(): void
    {
        Schema::table('rental_invoices', function (Blueprint $table): void {
            $table->string('payment_method', 30)->nullable()->after('paid_at');
            $table->string('payment_reference', 100)->nullable()->after('payment_method');
            $table->string('payment_note', 500)->nullable()->after('payment_reference');
            $table->foreignId('paid_by_user_id')->nullable()->after('payment_note')->constrained('users')->nullOnDelete();
        });
    }

    /** Gỡ các cột thanh toán khi rollback migration. */
    public function down(): void
    {
        Schema::table('rental_invoices', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('paid_by_user_id');
            $table->dropColumn(['payment_method', 'payment_reference', 'payment_note']);
        });
    }
};
