<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voters', function (Blueprint $table) {
            $table->id();
            $table->string('ref_number', 100)->unique();
            $table->string('name');
            $table->boolean('activated')->default(false);
            $table->boolean('has_voted')->default(false);
            $table->string('activation_code', 32)->nullable();
            $table->dateTime('voted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voters');
    }
};
