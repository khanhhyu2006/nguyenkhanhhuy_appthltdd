<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_community_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('building', 100);
            $table->foreignId('lease_id')->constrained('rental_leases');
            $table->foreignId('author_id')->constrained('users');
            $table->string('kind', 30);
            $table->string('title', 150);
            $table->text('body');
            $table->unsignedBigInteger('price')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('moderation_note', 500)->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'building', 'status', 'kind']);
        });

        Schema::create('rental_parcel_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('building', 100);
            $table->foreignId('lease_id')->constrained('rental_leases');
            $table->foreignId('author_id')->constrained('users');
            $table->string('description', 240);
            $table->string('status', 20)->default('open');
            $table->foreignId('helper_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'building', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_parcel_requests');
        Schema::dropIfExists('rental_community_posts');
    }
};
