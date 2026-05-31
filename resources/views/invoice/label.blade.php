<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $courier_name ?? 'Courier' }} Shipping Label</title>
    @include('plugins/steadfast::invoice.partials.label-style')
</head>
<body>
@include('plugins/steadfast::invoice.partials.label-card', ['data' => get_defined_vars()])
</body>
</html>
