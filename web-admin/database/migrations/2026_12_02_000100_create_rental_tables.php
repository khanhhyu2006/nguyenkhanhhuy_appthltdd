<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('building');
            $table->string('code');
            $table->unsignedBigInteger('rent');
            $table->unsignedInteger('electricity_rate');
            $table->unsignedInteger('water_rate');
            $table->timestamps();
            $table->unique(['owner_id', 'building', 'code']);
        });
        Schema::create('rental_leases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rental_rooms');
            $table->string('tenant');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedBigInteger('deposit');
            $table->timestamps();
        });
        Schema::create('rental_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained('rental_leases');
            $table->date('period');
            $table->date('due_on');
            $table->unsignedInteger('electricity');
            $table->unsignedInteger('water');
            $table->unsignedBigInteger('rent');
            $table->unsignedBigInteger('electricity_cost');
            $table->unsignedBigInteger('water_cost');
            $table->unsignedBigInteger('service_cost');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['lease_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_invoices');
        Schema::dropIfExists('rental_leases');
        Schema::dropIfExists('rental_rooms');
    }
};
