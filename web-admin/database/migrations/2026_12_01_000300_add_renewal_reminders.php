<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unsignedTinyInteger('reminder_days')->nullable()->default(3);
        });
        Schema::table('admin_notices', function (Blueprint $table) {
            $table->unsignedBigInteger('actor_id')->nullable()->change();
            $table->string('action_url', 500)->nullable();
        });
    }

    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('admin_notices')->whereNull('actor_id')->delete();
        Schema::table('admin_notices', function (Blueprint $table) {
            $table->dropColumn('action_url');
            $table->unsignedBigInteger('actor_id')->nullable(false)->change();
        });
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('reminder_days'));
    }
};
