<?php

use App\Models\Voter;
use App\Services\TokenVerificationService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $service = app(TokenVerificationService::class);

        Voter::query()
            ->whereNull('activation_code')
            ->orderBy('id')
            ->each(function (Voter $voter) use ($service) {
                $voter->update([
                    'activation_code' => $service->generatePin(),
                ]);
            });
    }

    public function down(): void
    {
        //
    }
};
