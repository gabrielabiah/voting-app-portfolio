<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['voter_id']);
            $table->dropForeign(['position_id']);
            $table->dropUnique(['voter_id', 'position_id']);
            $table->unique(['voter_id', 'candidate_id']);
            $table->foreign('voter_id')->references('id')->on('voters')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('position_id')->references('id')->on('positions')->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['voter_id']);
            $table->dropForeign(['position_id']);
            $table->dropUnique(['voter_id', 'candidate_id']);
            $table->unique(['voter_id', 'position_id']);
            $table->foreign('voter_id')->references('id')->on('voters')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('position_id')->references('id')->on('positions')->restrictOnDelete()->cascadeOnUpdate();
        });
    }
};
