<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('election_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('token_card_pdf_margin_mm')->default(10)->after('pin_length');
            $table->unsignedTinyInteger('token_card_pdf_columns')->default(3)->after('token_card_pdf_margin_mm');
            $table->unsignedTinyInteger('token_card_pdf_rows')->default(6)->after('token_card_pdf_columns');
        });
    }

    public function down(): void
    {
        Schema::table('election_settings', function (Blueprint $table) {
            $table->dropColumn([
                'token_card_pdf_margin_mm',
                'token_card_pdf_columns',
                'token_card_pdf_rows',
            ]);
        });
    }
};
