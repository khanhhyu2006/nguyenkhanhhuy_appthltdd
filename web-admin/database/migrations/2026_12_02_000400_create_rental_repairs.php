<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_repairs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lease_id')->constrained('rental_leases');
            $table->foreignId('tenant_id')->constrained('users');
            $table->string('title', 120);
            $table->text('description');
            $table->string('status', 20)->default('submitted');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_repairs');
    }
};
