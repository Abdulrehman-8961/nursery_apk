<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Invoice') }} {{ $invoice->number }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body { background: #fff; color: #111; }
        .nf-invoice-doc { max-width: 780px; margin: 32px auto; padding: 0 16px; }
        @media print { .no-print { display: none !important; } .nf-invoice-doc { margin: 0 auto; } }
    </style>
</head>
<body>
    <div class="no-print text-center my-3">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
    </div>
    @include('parent_fees._document')
</body>
</html>
