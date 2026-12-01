<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('brand_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('tagline', 150)->nullable();
            $table->string('accent', 7);
            $table->string('logo_path')->nullable();
            $table->string('support_email', 191)->nullable();
            $table->timestamps();
        });
        DB::table('brand_settings')->insert(['id' => 1, 'name' => 'BillTrack', 'accent' => '#593598']);
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_settings');
    }
};
