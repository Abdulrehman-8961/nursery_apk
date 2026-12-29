@extends('layouts.app')

@section('page_heading', 'Activity Details')

@section('content')
<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Activity</h2>
            <p class="section-subtitle">{{ $activity->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $activity->children->pluck('name')->implode(', ') ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Type:</strong> {{ $activity->activity_type ? ucwords(str_replace('_', ' ', $activity->activity_type)) : 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Reaction:</strong> {{ $activity->reaction ?? 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        <div class="mt-2">{{ $activity->note ?? 'No note' }}</div>
        @if ($activity->extra_note)
            <div class="mt-2 text-muted">{{ $activity->extra_note }}</div>
        @endif
    </div>
    <div class="mb-3">
        <strong>Portfolio:</strong> {{ $activity->add_to_portfolio ? 'Yes' : 'No' }}
    </div>

    @if (!empty($activity->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($activity->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="activity-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Activity attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $activity->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($activity->start_time ?? $activity->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
