<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->string('name', 100); $t->string('slug', 120)->unique();
            $t->string('icon', 100); $t->string('color_hex', 7); $t->unsignedInteger('sort_order')->default(0); $t->timestamps();
        });
        Schema::create('service_templates', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->constrained(); $t->string('name', 150); $t->string('slug', 120)->unique();
            $t->string('logo_url', 500)->nullable(); $t->string('brand_color', 7)->nullable();
            $t->string('official_cancel_url', 500)->nullable(); $t->text('cancel_instructions')->nullable();
            $t->text('perks')->nullable(); $t->json('plans_json')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('payment_methods', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('provider_name'); $t->string('method_type', 20);
            $t->string('last_four_digits', 4)->nullable(); $t->boolean('is_locked')->default(false); $t->timestamps();
        });
        // Gói của từng khách lưu riêng với mẫu dịch vụ để theo dõi chi phí và kỳ hạn.
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->foreignId('category_id')->nullable()->constrained();
            $t->foreignId('template_id')->nullable()->constrained('service_templates'); $t->foreignId('payment_method_id')->nullable()->constrained();
            $t->string('service_name', 150); $t->string('plan_name')->nullable(); $t->decimal('amount', 15, 4);
            $t->string('currency', 3)->default('VND'); $t->decimal('amount_vnd', 19, 4);
            $t->string('billing_cycle', 20)->default('monthly'); $t->date('next_billing_date')->nullable()->index();
            $t->boolean('is_free_trial')->default(false); $t->boolean('price_hike_flagged')->default(false);
            $t->string('status', 20)->default('active')->index(); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('subscription_groups', function (Blueprint $t) {
            $t->id(); $t->foreignId('subscription_id')->constrained(); $t->foreignId('host_user_id')->constrained('users');
            $t->string('group_name'); $t->string('split_mode', 20)->default('equal'); $t->timestamps();
        });
        Schema::create('group_splits', function (Blueprint $t) {
            $t->id(); $t->foreignId('group_id')->constrained('subscription_groups'); $t->string('member_name');
            $t->string('billing_period', 20); $t->decimal('amount_due', 19, 4); $t->string('payment_status', 20)->default('unpaid');
            $t->timestamp('paid_at')->nullable(); $t->timestamps();
        });
        Schema::create('subscription_histories', function (Blueprint $t) {
            $t->id(); $t->foreignId('subscription_id')->constrained(); $t->date('billed_date'); $t->decimal('amount', 15, 4);
            $t->string('currency', 3); $t->decimal('previous_amount', 15, 4)->nullable(); $t->boolean('is_price_hike')->default(false);
            $t->string('source_type', 20); $t->timestamp('created_at')->nullable();
        });
        Schema::create('exchange_rates', function (Blueprint $t) {
            $t->id(); $t->string('currency_code', 3)->index(); $t->decimal('rate_to_vnd', 15, 4);
            $t->string('source_bank', 100); $t->timestamp('fetched_at'); $t->timestamp('updated_at')->nullable();
        });
        Schema::create('ai_ingestion_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->foreignId('subscription_id')->nullable()->constrained();
            $t->string('input_type', 20); $t->text('input_preview')->nullable(); $t->json('extracted_json')->nullable();
            $t->string('status', 20)->index(); $t->text('error_message')->nullable(); $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (array_reverse(['categories', 'service_templates', 'payment_methods', 'subscriptions', 'subscription_groups', 'group_splits', 'subscription_histories', 'exchange_rates', 'ai_ingestion_logs']) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
