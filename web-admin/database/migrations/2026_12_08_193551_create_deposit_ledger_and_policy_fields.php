<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tạo sổ cái tiền cọc, cột cấn trừ trên hóa đơn và quy tắc cấn trừ linh hoạt trên hợp đồng. */
    public function up(): void
    {
        Schema::table('rental_leases', function (Blueprint $table): void {
            $table->unsignedBigInteger('deposit_balance')->default(0)->after('deposit');
            $table->boolean('allow_last_month_offset')->default(true)->after('deposit_balance');
            $table->unsignedSmallInteger('move_out_notice_days')->default(30)->after('allow_last_month_offset');
            $table->boolean('auto_offset_overdue')->default(false)->after('move_out_notice_days');
            $table->unsignedSmallInteger('overdue_offset_days')->default(10)->after('auto_offset_overdue');
        });

        DB::table('rental_leases')->update([
            'deposit_balance' => DB::raw('deposit'),
        ]);

        Schema::table('rental_invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('deposit_offset_amount')->default(0)->after('service_cost');
        });

        Schema::create('rental_deposit_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained('rental_leases')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('rental_invoices')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->bigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            $table->string('reason', 500);
            $table->timestamps();
            $table->index(['lease_id', 'created_at']);
        });

        $existingLeases = DB::table('rental_leases')->where('deposit', '>', 0)->get(['id', 'deposit', 'created_at']);
        foreach ($existingLeases as $lease) {
            DB::table('rental_deposit_transactions')->insert([
                'lease_id' => $lease->id,
                'invoice_id' => null,
                'actor_id' => null,
                'type' => 'initial',
                'amount' => (int) $lease->deposit,
                'balance_after' => (int) $lease->deposit,
                'reason' => 'Nhận tiền cọc ban đầu theo hợp đồng thuê.',
                'created_at' => $lease->created_at ?? now(),
                'updated_at' => $lease->created_at ?? now(),
            ]);
        }
    }

    /** Gỡ bảng sổ cái tiền cọc và các cột quy tắc khi rollback. */
    public function down(): void
    {
        Schema::dropIfExists('rental_deposit_transactions');

        Schema::table('rental_invoices', function (Blueprint $table): void {
            $table->dropColumn('deposit_offset_amount');
        });

        Schema::table('rental_leases', function (Blueprint $table): void {
            $table->dropColumn([
                'deposit_balance',
                'allow_last_month_offset',
                'move_out_notice_days',
                'auto_offset_overdue',
                'overdue_offset_days',
            ]);
        });
    }
};
