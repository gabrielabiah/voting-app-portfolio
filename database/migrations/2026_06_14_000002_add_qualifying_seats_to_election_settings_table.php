<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('qualifying_seats')
                ->default(1)
                ->after('max_selections');
        });

        DB::table('election_settings')->update([
            'qualifying_seats' => DB::raw('max_selections'),
        ]);
    }

    public function down(): void
    {
        Schema::table('election_settings', function (Blueprint $table) {
            $table->dropColumn('qualifying_seats');
        });
    }
};
