<?php

namespace App\Models;

use App\Services\TokenVerificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voter extends Model
{
    protected $fillable = [
        'ref_number',
        'name',
        'activated',
        'has_voted',
        'activation_code',
        'voted_at',
        'voted_device',
        'voting_session_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Voter $voter): void {
            if (! $voter->activation_code) {
                $voter->activation_code = app(TokenVerificationService::class)->generatePin();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'activated' => 'boolean',
            'has_voted' => 'boolean',
            'voted_at' => 'datetime',
        ];
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }
}
