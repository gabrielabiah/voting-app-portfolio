<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Token cards</title>
    <style>
        @page {
            margin-top: {{ $marginMm }}mm;
            margin-right: {{ $marginMm }}mm;
            margin-bottom: {{ $marginMm }}mm;
            margin-left: {{ $marginMm }}mm;
            size: A4 portrait;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            font-family: Helvetica, Arial, sans-serif;
            color: #000;
            background: #fff;
        }

        .page {
            page-break-after: always;
            page-break-inside: avoid;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .grid {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }

        .grid tr {
            page-break-inside: avoid;
        }

        .grid td {
            width: {{ $columnWidthPercent }}%;
            vertical-align: top;
            padding: {{ $typography['cellPaddingMm'] }}mm;
        }

        .card {
            border: 1.5px solid #000;
            border-radius: 8px;
            background: #fff;
            text-align: center;
            padding: {{ $typography['cardPaddingMm'] }}mm 2mm;
        }

        .card__label {
            font-size: {{ $typography['labelPt'] }}pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            margin-bottom: {{ $typography['labelGapMm'] }}mm;
        }

        .card__token {
            font-size: {{ $typography['tokenPt'] }}pt;
            font-weight: bold;
            line-height: 1;
            margin-bottom: {{ $typography['sectionGapMm'] }}mm;
            letter-spacing: 0.8px;
        }

        .card__divider {
            width: 68%;
            margin: 0 auto {{ $typography['sectionGapMm'] }}mm;
            border-top: 1.5px solid #000;
        }

        .card__pin {
            font-size: {{ $typography['pinPt'] }}pt;
            font-weight: bold;
            line-height: 1;
            letter-spacing: 0.8px;
        }
    </style>
</head>
<body>
    @foreach ($pages as $pageTokens)
        @php
            $pageTokens = $pageTokens->values();
        @endphp
        <div class="page">
            <table class="grid" cellspacing="0" cellpadding="0">
                @for ($row = 0; $row < $gridRows; $row++)
                    <tr>
                        @for ($col = 0; $col < $gridColumns; $col++)
                            @php
                                $token = $pageTokens->get($row * $gridColumns + $col);
                            @endphp
                            <td>
                                @if ($token)
                                    <div class="card">
                                        <div class="card__label">TOKEN</div>
                                        <div class="card__token">{{ $token->ref_number }}</div>
                                        <div class="card__divider"></div>
                                        <div class="card__label">PIN</div>
                                        <div class="card__pin">{{ $token->activation_code }}</div>
                                    </div>
                                @endif
                            </td>
                        @endfor
                    </tr>
                @endfor
            </table>
        </div>
    @endforeach
</body>
</html>
