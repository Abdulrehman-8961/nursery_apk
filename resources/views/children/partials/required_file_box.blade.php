{{-- One uploaded required-item file: preview opens it on screen, with View and Download icons over it. --}}
@php
    $openUrl = route('children.required-files.open', $file);
    $downloadUrl = route('children.required-files.download', $file);
    $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
    $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    $fileName = $file->original_name ?? basename($file->file_path);
@endphp
<div class="attachment-item">
    <a class="attachment-box{{ $isImage ? '' : ' attachment-file' }}" href="{{ $openUrl }}" target="_blank" rel="noopener" title="{{ $fileName }}">
        @if ($isImage)
            <img src="{{ $openUrl }}" alt="{{ $fileName }}" loading="lazy">
        @else
            <div class="attachment-icon">{{ strtoupper($extension ?: 'FILE') }}</div>
        @endif
        <span class="attachment-name">{{ $fileName }}</span>
    </a>
    <div class="attachment-actions">
        <a href="{{ $openUrl }}" target="_blank" rel="noopener" title="View" aria-label="View {{ $fileName }}"><i class="fa-regular fa-eye"></i></a>
        <a href="{{ $downloadUrl }}" title="Download" aria-label="Download {{ $fileName }}"><i class="fa-solid fa-download"></i></a>
    </div>
</div>
@once
    <style>
        .attachment-item { position: relative; }
        .attachment-grid .attachment-box { width: 112px; height: 112px; box-sizing: border-box; }
        .attachment-item .attachment-file { padding-top: 36px; align-content: start; gap: 4px; }
        .attachment-item .attachment-file .attachment-name { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .attachment-actions { position: absolute; top: 6px; right: 6px; display: flex; gap: 4px; z-index: 2; }
        .attachment-actions a { width: 28px; height: 28px; display: grid; place-items: center; font-size: 0.8rem; color: var(--nursery-primary); background: rgba(255, 255, 255, .94); border: 1px solid rgba(31, 42, 55, .14); border-radius: 8px; box-shadow: 0 1px 3px rgba(31, 42, 55, .15); text-decoration: none; }
        .attachment-actions a:hover { color: #fff; background: var(--nursery-primary); }
    </style>
@endonce
