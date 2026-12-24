<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consolidated marksheet · {{ $context->class_name }} · {{ $context->academic_year_name }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { margin: 0; color: #192f3b; font: 10px 'DejaVu Sans', sans-serif; }
        .sheet { page-break-before: always; }
        .sheet.first { page-break-before: auto; }
        h1, h2, h3, p { margin: 0 0 4px; }
        h1 { font-size: 17px; }
        h2 { font-size: 13px; color: #842f26; }
        h3 { font-size: 14px; }
        .combined-heading { margin: 12px 0 8px; }
        .combined-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 9px; margin-bottom: 10px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #bfcbd1; text-align: center; padding: 5px 2px; overflow-wrap: anywhere; }
        th:first-child { text-align: left; width: 17%; padding-left: 5px; }
        thead th, .combined-total { background: #eaf0f3; font-weight: bold; }
        .combined-score { font-weight: bold; }
        small { display: block; color: #455b68; font-size: 8px; }
        .combined-method { font-size: 8px; color: #455b68; margin-top: 10px; }
        @media screen {
            body { background: #edf1f3; padding: 16px; }
            .sheet, nav { max-width: 1100px; margin: 0 auto 16px; padding: 24px; background: #fff; }
            .combined-scroll { overflow: auto; }
            .combined-table { min-width: 800px; font-size: 12px; }
            small, .combined-method { font-size: 10px; }
            button, a { font: bold 13px sans-serif; padding: 10px; cursor: pointer; color: #842f26; }
        }
        @media print { nav { display: none; } }
    </style>
</head>
<body>
@if(!($pdf ?? false))
    <nav><button type="button" onclick="window.print()">Print marksheet</button>
        <a href="{{ route('class-results.export', $filters) }}">Download PDF</a>
    </nav>
@endif
@foreach($cards as $card)
    <div class="sheet {{ $loop->first ? 'first' : '' }}">
        <h1>{{ $school }}</h1>
        <h2>Consolidated marksheet · {{ $context->class_name }} · {{ $context->academic_year_name }}</h2>
        @include('class-results.consolidated-card')
        @include('class-results.consolidated-method')
    </div>
@endforeach
</body>
</html>
