@extends('layouts.app')

@section('page_heading', 'Reminder Details')

@section('content')
@php
    $childNames = $medicineReminder->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $medicineReminder->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    @if ($childNames)
        <div class="mb-3">
            <strong>Children:</strong>
            {{ $childNames }}
        </div>
    @endif
    <div class="mb-3">
        <strong>Reminder At:</strong>
        {{ optional($medicineReminder->reminder_at ?? $medicineReminder->created_at)->format('l, d F, Y g:i A') }}
    </div>
    <div class="mb-3">
        <strong>Repeat:</strong>
        {{ method_exists($medicineReminder, 'repeatLabel') ? $medicineReminder->repeatLabel() : ($medicineReminder->is_daily ? 'Daily' : 'One time') }}
    </div>
    <div class="mb-3">
        <strong>Reminder:</strong>
        {{ $medicineReminder->medicine ?: 'N/A' }}
    </div>
    @if ($medicineReminder->quantity || $medicineReminder->unit)
        <div class="mb-3">
            <strong>Quantity:</strong>
            {{ trim(($medicineReminder->quantity ?: '') . ' ' . ($medicineReminder->unit ?: '')) }}
        </div>
    @endif
    @if ($medicineReminder->extra_note)
        <div class="mb-4">
            <strong>Extra Notes:</strong>
            <div class="message-body">
                {{ $medicineReminder->extra_note }}
            </div>
        </div>
    @endif

    @if (!empty($medicineReminder->image_paths))
        <div class="mb-4">
                <strong>Attachments</strong>
                <div class="message-attachment-grid mt-2">
                    @foreach ($medicineReminder->image_paths as $path)
                        <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="medicine-reminder-attachments">
                            <img src="{{ \App\Support\Uploads::url($path) }}" alt="Reminder attachment">
                        </a>
                    @endforeach
                </div>
            </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $medicineReminder->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($medicineReminder->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
