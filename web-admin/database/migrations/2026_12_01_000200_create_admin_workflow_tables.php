<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_audits', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->constrained('users'); $t->string('action', 80);
            $t->string('target', 150); $t->timestamps();
        });
        Schema::create('support_cases', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('subject', 120);
            $t->text('body'); $t->text('resolution')->nullable(); $t->timestamp('closed_at')->nullable(); $t->timestamps();
        });
        Schema::create('ingestion_reviews', function (Blueprint $t) {
            $t->id(); $t->foreignId('log_id')->unique()->constrained('ai_ingestion_logs');
            $t->foreignId('actor_id')->constrained('users'); $t->string('decision', 20); $t->text('note'); $t->json('output')->nullable(); $t->timestamps();
        });
        Schema::create('admin_notices', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->foreignId('actor_id')->constrained('users');
            $t->foreignId('subscription_id')->nullable()->constrained(); $t->string('kind', 20);
            $t->string('title', 120); $t->text('body'); $t->string('dedupe_key')->nullable()->unique(); $t->timestamps();
        });
        Schema::create('saving_tips', function (Blueprint $t) {
            $t->id(); $t->string('title', 120); $t->text('body'); $t->string('placement', 20); $t->boolean('published')->default(false); $t->timestamps();
        });
        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id(); $t->string('kind', 20)->unique(); $t->text('body'); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notification_templates', 'saving_tips', 'admin_notices', 'ingestion_reviews', 'support_cases', 'admin_audits'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
