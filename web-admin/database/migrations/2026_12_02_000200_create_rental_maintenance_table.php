<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_maintenance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rental_rooms');
            $table->string('description');
            $table->date('scheduled_on');
            $table->unsignedBigInteger('cost')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_maintenance');
    }
};
