<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_rooms', function (Blueprint $table): void {
            $table->string('wifi_name', 100)->nullable();
            $table->string('wifi_password', 150)->nullable();
            $table->string('emergency_contact_name', 100)->nullable();
            $table->string('emergency_phone', 30)->nullable();
            $table->text('fire_safety_notes')->nullable();
            $table->text('house_rules')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rental_rooms', function (Blueprint $table): void {
            $table->dropColumn(['wifi_name', 'wifi_password', 'emergency_contact_name', 'emergency_phone', 'fire_safety_notes', 'house_rules']);
        });
    }
};
