<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('token_length')->default(6)->after('theme');
            $table->unsignedTinyInteger('pin_length')->default(4)->after('token_length');
        });
    }

    public function down(): void
    {
        Schema::table('election_settings', function (Blueprint $table) {
            $table->dropColumn(['token_length', 'pin_length']);
        });
    }
};
