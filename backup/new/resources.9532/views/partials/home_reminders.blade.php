@php
    $reminderItems = $reminderItems instanceof \Illuminate\Support\Collection ? $reminderItems : collect($reminderItems ?? []);
    $hasReminders = $reminderItems->isNotEmpty();
@endphp

@if ($hasReminders)
<div class="home-reminders-card">
    <div class="home-reminders-header">
        <div>
            <div class="home-reminders-title">Reminders</div>
            <div class="home-reminders-subtitle">Scheduled reminders for the selected day.</div>
        </div>
        <div class="home-reminders-actions">
            <button type="button" class="btn btn-outline-danger btn-sm d-none" data-reminder-stop-sound>
                <i class="fa-solid fa-volume-xmark" aria-hidden="true"></i>
                <span>Stop Sound</span>
            </button>
            <span class="badge text-bg-light">{{ $reminderItems->count() }}</span>
        </div>
    </div>

    <div class="home-reminders-list">
        @foreach ($reminderItems as $item)
            @php
                $model = $item['model'];
                $time = $item['time'];
                $childNames = $model->children->pluck('name')->implode(', ');
                $qtyLabel = $model->quantity ? trim($model->quantity . ' ' . ($model->unit ?? '')) : '';
                $subject = trim(implode(' ', array_filter([$model->medicine, $qtyLabel])));
                $title = $subject !== ''
                    ? ($model->is_daily ? 'Daily Reminder: ' . $subject : 'Reminder: ' . $subject)
                    : ($model->is_daily ? 'Daily Reminder' : 'Reminder');
            @endphp
            <div class="home-reminder-item" data-feed-type="medicine_reminder" data-feed-id="{{ $model->id }}">
                <div class="home-reminder-time">{{ optional($time)->format('g:i A') ?: 'No time' }}</div>
                <div class="home-reminder-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('medicine-reminders.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ trim($title . ' ' . $qtyLabel) }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        by {{ $model->user?->name ?? 'Unknown' }}
                        @if ($model->is_daily)
                            daily
                        @endif
                        @if ($childNames)
                            about {{ $childNames }}
                        @endif
                    </div>
                </div>
                <div class="home-feed-actions">
                    <button type="button" class="btn btn-primary btn-sm" aria-label="Delete" data-feed-delete>
                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
