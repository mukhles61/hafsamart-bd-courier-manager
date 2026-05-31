<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Courier Shipping Label</title>
    @include('plugins/steadfast::invoice.partials.label-style')
</head>
<body>
@foreach($pdfData as $data)
    @include('plugins/steadfast::invoice.partials.label-card', ['data' => $data])
@endforeach
</body>
</html>
