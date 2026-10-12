@php
    $sectionHeadings = ['Purpose', 'Policy Statement', 'Procedures', 'Prevention', 'Procedure', 'After the Incident', 'Related Policies', 'Related Policies & Procedures', 'Related Records'];
    $lines = preg_split('/\R/', trim((string) data_get($content, 'text', '')));
@endphp
<div class="policy-copy">
    @foreach($lines as $line)
        @php($line = trim($line))
        @if($line === '')
            <div class="policy-space"></div>
        @elseif(in_array($line, $sectionHeadings, true))
            <h2>{{ $line }}</h2>
        @elseif(str_starts_with($line, '- '))
            <div class="policy-bullet"><span>•</span><div>{{ substr($line, 2) }}</div></div>
        @else
            <p>{{ $line }}</p>
        @endif
    @endforeach
</div>
