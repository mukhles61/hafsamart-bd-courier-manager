<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order_code ?? '' }} - Hafsa Mart Official</title>
    @include('plugins/steadfast::invoice.partials.favicon')
    @include('plugins/steadfast::invoice.partials.invoice-style')
    @if (($invoice_paper_size ?? 'a4') === 'a5')
        <style>@media print { @page { margin: 0; size: A5 portrait; } }</style>
    @endif
</head>
<body class="bdcm-paper-{{ ($invoice_paper_size ?? 'a4') === 'a5' ? 'a5' : 'a4' }}">
@include('plugins/steadfast::invoice.partials.print-action-bar')
@include('plugins/steadfast::invoice.partials.invoice-page', ['data' => get_defined_vars()])
</body>
</html>
