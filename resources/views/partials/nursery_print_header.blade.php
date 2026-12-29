@php
    /** @var \App\Models\Nursery|null $nursery */
    /** @var string|null $mode */
    /** @var string|null $title */
    /** @var string|null $meta */
    $mode = $mode ?? 'web'; // web|pdf

    $nurseryName = trim((string) ($nursery?->name ?? ''));
    $ownerEmail = trim((string) ($nursery?->owner?->email ?? ''));
    $phone = trim((string) ($nursery?->phone ?? ''));

    $parts = array_filter([
        trim((string) ($nursery?->address ?? '')),
        trim((string) ($nursery?->city ?? '')),
        trim((string) ($nursery?->state ?? '')),
        trim((string) ($nursery?->postal_code ?? '')),
        trim((string) ($nursery?->country ?? '')),
    ], fn ($v) => $v !== '');
    $addressLine = implode(', ', $parts);

    $logoSrc = null;
    if (!empty($nursery?->logo_path)) {
        if ($mode === 'pdf') {
            $path = \App\Support\Uploads::path($nursery->logo_path);
            if (is_file($path)) {
                $logoSrc = $path;
            }
        } else {
            $logoSrc = \App\Support\Uploads::url(ltrim($nursery->logo_path, '/'));
        }
    }

    $title = $title ?? '';
    $meta = $meta ?? '';
@endphp

<div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:10px 8px; border:2px solid #111827; margin-bottom:10px;">
    <div style="display:flex; align-items:flex-start; gap:10px;">
        @if ($logoSrc)
            <img src="{{ $logoSrc }}" alt="Nursery logo" style="max-height:44px; max-width:170px; object-fit:contain; display:block;">
        @endif
        <div>
            <div style="font-weight:800; font-size:16px; line-height:1.1; color:#111827;">
                {{ $nurseryName !== '' ? $nurseryName : config('app.name') }}
            </div>
            <div style="margin-top:4px; font-size:11px; color:#374151; line-height:1.3;">
                @if ($ownerEmail !== '')
                    <div>{{ $ownerEmail }}</div>
                @endif
                @if ($phone !== '')
                    <div>{{ $phone }}</div>
                @endif
                @if ($addressLine !== '')
                    <div>{{ $addressLine }}</div>
                @endif
            </div>
        </div>
    </div>

    <div style="text-align:right;">
        @if ($title !== '')
            <div style="font-weight:800; font-size:13px; letter-spacing:0.6px; color:#111827;">{{ $title }}</div>
        @endif
        @if ($meta !== '')
            <div style="margin-top:4px; font-size:11px; color:#4b5563;">{{ $meta }}</div>
        @endif
    </div>
</div>

