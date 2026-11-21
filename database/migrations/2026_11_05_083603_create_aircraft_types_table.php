<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft_types', function (Blueprint $table) {
            $table->id();

            // Identificación
            $table->string('manufacturer', 50);
            $table->string('name', 100);                     // p. ej. "A320neo", "737-800"
            $table->string('family', 50)->nullable();        // p. ej. "A320", "737", "777"
            $table->string('icao_code', 4)->index();         // Designador ICAO (A20N, B738...). No es único: varias variantes lo comparten
            $table->string('iata_code', 3)->nullable();      // Código IATA de tipo (32N, 738...)

            // Clasificación
            $table->string('category', 1);                  // A | B | C | D | E
            $table->char('wake_category', 1);                // L | M | H | J
            $table->boolean('is_freighter')->default(false);


            //Equipamiento
            $table->string('equipmenmt');
            $table->string('transponder_type', 1);
            $table->string('pbn', 30)->nullable();
            $table->string("extra")->nullable();



            // Motores
            $table->string('engine_type', 20)->default('turbofan'); // turbofan | turboprop
            $table->unsignedTinyInteger('engine_count');
            $table->string('engine_models')->nullable();

            // Rendimiento y capacidad
            $table->unsignedInteger('max_range_km');
            $table->unsignedSmallInteger('cruise_speed_kts');
            $table->decimal('cruise_mach', 3, 2)->nullable();
            $table->unsignedInteger('service_ceiling_ft');
            $table->unsignedInteger('mzfw');
            $table->unsignedInteger('mtow_kg');
            $table->unsignedInteger('mlw');
            $table->unsignedInteger('oew')->nullable();
            $table->unsignedSmallInteger('typical_seats')->nullable();
            $table->unsignedSmallInteger('max_seats')->nullable();
            $table->unsignedInteger('max_payload_kg')->nullable();
            $table->unsignedInteger('fuel_capacity_l')->nullable();

            // Dimensiones
            $table->decimal('wingspan_m', 5, 2);
            $table->decimal('length_m', 5, 2);
            $table->decimal('height_m', 5, 2);

            // Otros
            $table->unsignedSmallInteger('first_flight_year')->nullable();
            $table->boolean('is_active')->default(true);
            $table->float('price');

            $table->timestamps();

            $table->unique(['manufacturer', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft_types');
    }
};
