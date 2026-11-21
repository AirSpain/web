<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->index('created_at');
            $table->string('departure_icao');
            $table->string('arrival_icao');
            $table->string('user_id')->unique();
            $table->string('route_callsign')->nullable();
            $table->integer('airline_id');
            $table->integer('aircraft_id')->nullable();
            $table->integer('ofp_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bid');
    }
};
