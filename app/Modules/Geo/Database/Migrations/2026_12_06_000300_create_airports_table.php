<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** US and Canadian airports with scheduled flights, from OurAirports (public domain). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airports', function (Blueprint $table) {
            $table->id();
            $table->string('iata', 3)->unique();
            $table->string('name', 160);
            $table->string('municipality', 120)->nullable();
            $table->string('region_code', 6);       // "TX", "ON"
            $table->char('country_code', 2);
            $table->string('size', 6);              // large | medium
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->timestamps();
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airports');
    }
};
