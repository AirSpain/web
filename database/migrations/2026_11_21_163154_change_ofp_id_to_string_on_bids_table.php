<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bids', function (Blueprint $table) {
            $table->string('ofp_id', 32)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('bids')->update(['ofp_id' => null]);

        Schema::table('bids', function (Blueprint $table) {
            $table->unsignedInteger('ofp_id')->nullable()->change();
        });
    }
};
