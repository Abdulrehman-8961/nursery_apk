@extends('layouts.app')

@section('page_heading', 'Teething Details')

@section('content')
    @php
        $childNames = $teething->children->pluck('name')->implode(', ');
        $displayName = $teething->tooth_label ?: 'Tooth';
    @endphp
    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ $teething->room?->name ?? 'All rooms' }}</h2>
                <p class="section-subtitle">{{ $childNames ?: 'None' }}</p>
            </div>
        </div>
        <div class="message-card">
            <div class="message-body">
                <div><strong>Tooth:</strong> {{ $displayName }}</div>
                <div class="mt-2">
                    <strong>Erupted:</strong> {{ $teething->erupted ? 'Yes' : 'No' }}
                </div>
                <div class="mt-2">
                    <strong>Lost:</strong> {{ $teething->lost ? 'Yes' : 'No' }}
                </div>
                <div class="mt-2">
                    <strong>Note:</strong> {{ $teething->extra_note ?: 'No note' }}
                </div>
            </div>
            @if (!empty($teething->image_paths))
                <div class="mt-2">
                    <div class="message-attachment-grid mt-2">
                        @foreach ($teething->image_paths as $path)
                            <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="teething-attachments">
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Teething photo">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="message-card-footer">
                <span>Posted by {{ $teething->user?->name ?? 'Unknown' }}</span>
                <span>{{ optional($teething->recorded_at ?? $teething->created_at)->format('l, d F, Y g:i A') }}</span>
            </div>
        </div>
    </div>
@endsection
