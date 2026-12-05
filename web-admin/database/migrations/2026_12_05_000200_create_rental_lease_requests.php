<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_lease_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained('rental_leases');
            $table->foreignId('tenant_id')->constrained('users');
            $table->string('request_type', 20);
            $table->date('requested_date');
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('owner_reply')->nullable();
            $table->timestamps();
            $table->index(['lease_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_lease_requests');
    }
};
