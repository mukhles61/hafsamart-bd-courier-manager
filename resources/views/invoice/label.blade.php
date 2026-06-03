<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label {{ $order_code ?? '' }} - Hafsa Mart Official</title>
    @include('plugins/steadfast::invoice.partials.favicon')
    @include('plugins/steadfast::invoice.partials.label-style')
</head>
<body class="bdcm-label-print-page">
@include('plugins/steadfast::invoice.partials.print-action-bar')
@include('plugins/steadfast::invoice.partials.label-card', ['data' => get_defined_vars()])
</body>
</html>
