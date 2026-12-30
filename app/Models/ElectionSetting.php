<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ElectionSetting extends Model
{
    public const VOTING_INACTIVE = 'inactive';

    public const VOTING_ACTIVE = 'active';

    public const VOTING_CLOSED = 'closed';

    protected $fillable = [
        'min_selections',
        'max_selections',
        'qualifying_seats',
        'voting_status',
        'candidates_per_screen',
        'candidate_name_font_size',
        'theme',
        'token_length',
        'pin_length',
        'token_card_pdf_columns',
        'token_card_pdf_rows',
    ];

    protected function casts(): array
    {
        return [
            'candidate_name_font_size' => 'float',
            'token_length' => 'integer',
            'pin_length' => 'integer',
            'token_card_pdf_columns' => 'integer',
            'token_card_pdf_rows' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'min_selections' => 1,
            'max_selections' => 3,
            'qualifying_seats' => 3,
            'voting_status' => self::VOTING_INACTIVE,
            'candidates_per_screen' => 5,
            'candidate_name_font_size' => 1.25,
            'theme' => 'default',
            'token_length' => 6,
            'pin_length' => 4,
            'token_card_pdf_columns' => 3,
            'token_card_pdf_rows' => 6,
        ]);
    }

    public function tokenCardPdfCardsPerPage(): int
    {
        return max(1, (int) $this->token_card_pdf_columns * (int) $this->token_card_pdf_rows);
    }

    /**
     * @return array{columns: int, rows: int, cardsPerPage: int}
     */
    public function tokenCardPdfLayout(): array
    {
        $columns = max(2, min(5, (int) ($this->token_card_pdf_columns ?? 3)));
        $rows = max(3, min(10, (int) ($this->token_card_pdf_rows ?? 6)));

        return [
            'columns' => $columns,
            'rows' => $rows,
            'cardsPerPage' => $columns * $rows,
        ];
    }

    public function isVotingOpen(): bool
    {
        return $this->voting_status === self::VOTING_ACTIVE;
    }

    public function votingStatusLabel(): string
    {
        return match ($this->voting_status) {
            self::VOTING_ACTIVE => 'Open',
            self::VOTING_CLOSED => 'Closed',
            default => 'Not started',
        };
    }
}
