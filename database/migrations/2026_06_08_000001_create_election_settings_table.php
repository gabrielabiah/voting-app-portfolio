<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('election_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('min_selections')->default(1);
            $table->unsignedTinyInteger('max_selections')->default(3);
            $table->unsignedTinyInteger('candidates_per_screen')->default(5);
            $table->timestamps();
        });

        DB::table('election_settings')->insert([
            'min_selections' => 1,
            'max_selections' => 3,
            'candidates_per_screen' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('election_settings');
    }
};
