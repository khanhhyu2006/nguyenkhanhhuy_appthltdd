<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_level', 20)->nullable();
            $table->text('totp_secret')->nullable();
            $table->unsignedBigInteger('totp_last_step')->default(0);
            $table->string('inbound_email_alias', 191)->nullable()->unique();
        });
        Schema::table('ai_ingestion_logs', fn (Blueprint $table) => $table->string('parser', 20)->nullable()->index());
        Schema::table('service_templates', fn (Blueprint $table) => $table->unsignedInteger('sort_order')->default(0));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['inbound_email_alias']);
            $table->dropColumn(['admin_level', 'totp_secret', 'totp_last_step', 'inbound_email_alias']);
        });
        Schema::table('ai_ingestion_logs', fn (Blueprint $table) => $table->dropColumn('parser'));
        Schema::table('service_templates', fn (Blueprint $table) => $table->dropColumn('sort_order'));
    }
};
