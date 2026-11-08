<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airline_id')->constrained()->cascadeOnDelete();
            $table->string('departure_icao', 4);
            $table->string('arrival_icao', 4);
            $table->string('name');
            $table->unsignedInteger('distance_km')->default(0);
            $table->unsignedInteger('flight_time_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['airline_id', 'departure_icao', 'arrival_icao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};
