<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>The metapelet</title>
    <style>
        @page {
            margin: 8mm 7mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #114b77;
            background: #ffffff;
        }

        .page {
            page-break-after: always;
            background: #ffffff;
            padding: 0;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .photo-grid {
            font-size: 0;
        }

        .photo-card {
            display: inline-block;
            width: 48%;
            margin: 0 1% 6px;
            vertical-align: top;
            text-align: center;
            font-size: 11px;
            page-break-inside: avoid;
        }

        .row-break {
            display: block;
            height: 0;
            font-size: 0;
        }

        .image-frame {
            /* padding: 1.8mm; */
            border: 1.7mm solid #2c86c9;
        }

        .image-frame.orange {
            border-color: #dc8a2d;
        }

        .image-shell {
            width: 100%;
            height: 60mm;
            overflow: hidden;
        }

        .image-shell img {
            display: block;
            margin: 0;
            width: 100%;
            height: 60mm;
            object-fit: cover;
            object-position: center;
        }

        .caption {
            margin-top: 1.2mm;
            font-size: 10pt;
            font-weight: 700;
            line-height: 1.2;
            color: #236fa8;
            word-break: break-word;
        }

        .caption.orange {
            color: #c87920;
        }

        .pdf-heading {
            margin: 0 0 4mm;
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            color: #114b77;
            letter-spacing: 0.4pt;
        }

    </style>
</head>
<body>
    @php
        $accentClasses = ['orange', 'blue'];
    @endphp

    @foreach ($pages as $pageIndex => $pageItems)
        <div class="page">
            <div class="pdf-heading">The metapelet</div>
            <div class="photo-grid">
                @foreach ($pageItems as $itemIndex => $item)
                    @php
                        $absoluteIndex = ($pageIndex * 6) + $itemIndex;
                        $accentClass = $accentClasses[$absoluteIndex % count($accentClasses)];
                    @endphp
                    <div class="photo-card">
                        <div class="image-frame {{ $accentClass }}">
                            <div class="image-shell {{ !empty($item['is_portrait']) ? 'portrait' : 'landscape' }}">
                                <img src="{{ $item['image_src'] }}" alt="{{ $item['name'] }}">
                            </div>
                        </div>
                        <div class="caption {{ $accentClass }}">{{ $item['name'] }}</div>
                    </div>
                    @if (($itemIndex + 1) % 2 === 0)
                        <span class="row-break"></span>
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach
</body>
</html>
