{{--
    Simple child body outline (front or back) used by the safeguarding body map.
    viewBox is 200 x 420; marks use the same coordinates.
    $side = 'front' | 'back', $marks = [['n'=>1,'x'=>..,'y'=>..], ...] (optional, server-drawn for the PDF)
--}}
@php($marks = $marks ?? [])
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 420" width="{{ $width ?? 200 }}" height="{{ isset($width) ? round($width * 2.1) : 420 }}" class="nf-body-figure" data-side="{{ $side }}">
    <g fill="#f4f6f5" stroke="#5b6b66" stroke-width="2">
        <rect x="31" y="100" width="22" height="122" rx="11" />
        <rect x="147" y="100" width="22" height="122" rx="11" />
        <circle cx="42" cy="232" r="12" />
        <circle cx="158" cy="232" r="12" />
        <rect x="64" y="210" width="33" height="170" rx="15" />
        <rect x="103" y="210" width="33" height="170" rx="15" />
        <ellipse cx="78" cy="389" rx="19" ry="9" />
        <ellipse cx="122" cy="389" rx="19" ry="9" />
        <rect x="58" y="92" width="84" height="132" rx="24" />
        <rect x="89" y="74" width="22" height="22" />
        <ellipse cx="100" cy="44" rx="30" ry="35" />
    </g>
    @if($side === 'front')
        <g fill="#5b6b66"><circle cx="89" cy="40" r="2.5" /><circle cx="111" cy="40" r="2.5" /></g>
        <path d="M90 58 Q100 65 110 58" fill="none" stroke="#5b6b66" stroke-width="2" />
        <text x="12" y="20" font-size="13" fill="#5b6b66" font-family="DejaVu Sans, sans-serif">R</text>
        <text x="180" y="20" font-size="13" fill="#5b6b66" font-family="DejaVu Sans, sans-serif">L</text>
    @else
        <path d="M74 30 Q100 2 126 30" fill="none" stroke="#5b6b66" stroke-width="2" />
        <text x="12" y="20" font-size="13" fill="#5b6b66" font-family="DejaVu Sans, sans-serif">L</text>
        <text x="180" y="20" font-size="13" fill="#5b6b66" font-family="DejaVu Sans, sans-serif">R</text>
    @endif
    <g class="nf-body-marks">
        @foreach($marks as $mark)
            <circle cx="{{ $mark['x'] }}" cy="{{ $mark['y'] }}" r="9" fill="#dc2626" stroke="#ffffff" stroke-width="2" />
            <text x="{{ $mark['x'] }}" y="{{ $mark['y'] + 4 }}" font-size="11" font-weight="bold" fill="#ffffff" text-anchor="middle" font-family="DejaVu Sans, sans-serif">{{ $mark['n'] }}</text>
        @endforeach
    </g>
</svg>
