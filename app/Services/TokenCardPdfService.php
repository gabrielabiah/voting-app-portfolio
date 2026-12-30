<?php

namespace App\Services;

use App\Models\ElectionSetting;
use App\Models\Voter;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TokenCardPdfService
{
    private const PAGE_MARGIN_MM = 10;

    /**
     * @param  Collection<int, Voter>  $tokens
     */
    public function download(Collection $tokens): StreamedResponse
    {
        $cards = $tokens
            ->filter(fn (Voter $token) => filled($token->activation_code))
            ->values();

        if ($cards->isEmpty()) {
            throw new InvalidArgumentException('No tokens with PINs to export as printable cards.');
        }

        $layout = ElectionSetting::current()->tokenCardPdfLayout();
        $typography = $this->typographyForGrid($layout['columns'], $layout['rows']);

        $html = view('exports.token-cards-pdf', [
            'pages' => $cards->chunk($layout['cardsPerPage']),
            'gridRows' => $layout['rows'],
            'gridColumns' => $layout['columns'],
            'marginMm' => self::PAGE_MARGIN_MM,
            'columnWidthPercent' => round(100 / $layout['columns'], 4),
            'typography' => $typography,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'Helvetica');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'token-cards-'.now()->format('Y-m-d-His').'.pdf';

        return response()->streamDownload(function () use ($dompdf) {
            echo $dompdf->output();
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * @return array{labelPt: float, tokenPt: float, pinPt: float, cardPaddingMm: float, cellPaddingMm: float, labelGapMm: float, sectionGapMm: float}
     */
    private function typographyForGrid(int $columns, int $rows): array
    {
        $tokenPt = match (true) {
            $rows >= 9 => 14.0,
            $rows >= 8 => 15.0,
            $rows >= 7 => 16.0,
            $rows >= 6 => 19.0,
            $rows >= 5 => 21.0,
            default => 22.0,
        };

        $pinPt = match (true) {
            $rows >= 8 => 12.0,
            $rows >= 7 => 13.0,
            $rows >= 6 => 15.0,
            default => 16.0,
        };

        if ($columns >= 5) {
            $tokenPt -= 2.0;
            $pinPt -= 1.0;
        } elseif ($columns >= 4) {
            $tokenPt -= 1.5;
            $pinPt -= 0.5;
        }

        $cellPaddingMm = $rows >= 8 ? 1.5 : 2.0;
        $cardPaddingMm = $rows >= 8 ? 2.0 : 2.5;
        $labelGapMm = $rows >= 7 ? 1.0 : 1.5;
        $sectionGapMm = $rows >= 7 ? 2.0 : 2.5;

        return [
            'labelPt' => 7.5,
            'tokenPt' => max(12.0, $tokenPt),
            'pinPt' => max(11.0, $pinPt),
            'cardPaddingMm' => $cardPaddingMm,
            'cellPaddingMm' => $cellPaddingMm,
            'labelGapMm' => $labelGapMm,
            'sectionGapMm' => $sectionGapMm,
        ];
    }
}
