<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Invoice</title>
    @include('plugins/steadfast::invoice.partials.invoice-style')
    @php $paperSize = ($pdfData[0]['invoice_paper_size'] ?? 'a4') === 'a5' ? 'a5' : 'a4'; @endphp
    @if ($paperSize === 'a5')
        <style>@media print { @page { margin: 0; size: A5 portrait; } }</style>
    @endif
</head>
<body class="bdcm-paper-{{ $paperSize }}">
@foreach($pdfData as $data)
    @include('plugins/steadfast::invoice.partials.invoice-page', ['data' => $data])
@endforeach
</body>
</html>
