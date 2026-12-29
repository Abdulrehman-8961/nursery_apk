@php
    $reminderItems = $reminderItems instanceof \Illuminate\Support\Collection ? $reminderItems : collect($reminderItems ?? []);
    $hasReminders = $reminderItems->isNotEmpty();
@endphp

@if ($hasReminders)
    <div class="home-reminders-card">
        <div class="home-reminders-sound-row">
            <button type="button" class="btn btn-outline-danger btn-sm d-none" data-reminder-stop-sound>
                <i class="fa-solid fa-volume-xmark" aria-hidden="true"></i>
                <span>{{ __('Stop Sound') }}</span>
            </button>
        </div>

        <div class="home-reminders-list">
            @foreach ($reminderItems as $item)
                @php
                    $type = $item['type'] ?? 'medicine_reminder';
                    $time = $item['time'] ?? null;
                    $timeLabel = optional($time)->format('g:i A');
                    $isExtraAlert = $loop->index >= 3;
                @endphp
                @if ($type === 'system_reminder')
                    @php
                        $severity = $item['severity'] ?? 'warning';
                        $tone = $severity === 'danger' ? 'red' : ($severity === 'info' ? 'blue' : 'orange');
                        $icon = $severity === 'info' ? 'fa-solid fa-circle-info' : 'fa-solid fa-triangle-exclamation';
                    @endphp
                    <div class="home-reminder-item{{ $isExtraAlert ? ' is-alert-extra' : '' }} home-reminder-system home-reminder-{{ $severity }}"
                        data-feed-type="system_reminder" data-feed-id="{{ $item['id'] ?? '' }}">
                        <span class="home-reminder-icon is-{{ $tone }}">
                            <i class="{{ $icon }}" aria-hidden="true"></i>
                        </span>
                        <div class="home-reminder-body">
                            <div class="home-feed-title">
                                @if (!empty($item['link']))
                                    <a class="home-feed-link" href="{{ $item['link'] }}">{{ $item['title'] ?? 'Reminder' }}</a>
                                @else
                                    {{ $item['title'] ?? 'Reminder' }}
                                @endif
                            </div>
                            <div class="home-feed-meta">{{ $item['meta'] ?? 'Needs attention' }}</div>
                        </div>
                    </div>
                @elseif ($type === 'medicine_reminder')
                    @php
                        $model = $item['model'];
                        $childNames = $model->children->pluck('name')->implode(', ');
                        $qtyLabel = $model->quantity ? trim($model->quantity . ' ' . ($model->unit ?? '')) : '';
                        $subject = trim(implode(' ', array_filter([$model->medicine, $qtyLabel])));
                        $repeatMode = method_exists($model, 'repeatMode') ? $model->repeatMode() : ($model->is_daily ? 'daily' : 'once');
                        $repeatLabel = method_exists($model, 'repeatLabel') ? $model->repeatLabel() : ($model->is_daily ? 'Daily' : 'One time');
                        $isRepeating = $repeatMode !== 'once';
                        $title = $subject !== ''
                            ? ($isRepeating ? $repeatLabel . ' Reminder: ' . $subject : 'Reminder: ' . $subject)
                            : ($isRepeating ? $repeatLabel . ' Reminder' : 'Reminder');
                        $metaParts = array_filter([
                            $childNames ?: null,
                            $timeLabel,
                            $isRepeating ? $repeatLabel : null,
                        ]);
                    @endphp
                    <div class="home-reminder-item{{ $isExtraAlert ? ' is-alert-extra' : '' }}" data-feed-type="medicine_reminder" data-feed-id="{{ $model->id }}"
                        data-reminder-sound-active="{{ ($item['is_due'] ?? true) ? 'true' : 'false' }}"
                        data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                        data-feed-occurrence="{{ optional($time)->format('Y-m-d H:i') }}"
                        data-feed-repeat="{{ $repeatMode }}"
                        data-feed-repeat-interval="{{ (int) ($model->repeat_interval_minutes ?? 0) }}">
                        <span class="home-reminder-icon is-pink">
                            <i class="fa-solid fa-capsules" aria-hidden="true"></i>
                        </span>
                        <div class="home-reminder-body">
                            <div class="home-feed-title">
                                <a class="home-feed-link" href="{{ route('medicine-reminders.show', $model) }}"
                                    target="_blank" rel="noopener">
                                    {{ $title }}
                                </a>
                            </div>
                            <div class="home-feed-meta">{{ implode(' • ', $metaParts) ?: 'No time set' }}</div>
                        </div>
                        <div class="home-feed-actions">
                            <button type="button" class="btn btn-primary btn-sm" aria-label="Delete" data-feed-delete>
                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                @else
                    @php
                        $tone = $item['tone'] ?? 'blue';
                        $icon = $item['icon'] ?? 'fa-solid fa-bell';
                        $title = $item['title'] ?? 'Alert';
                        $meta = $item['meta'] ?? ($timeLabel ? 'Happened at ' . $timeLabel : 'Needs attention');
                        $link = $item['link'] ?? null;
                    @endphp
                    <div class="home-reminder-item{{ $isExtraAlert ? ' is-alert-extra' : '' }}{{ $link ? ' has-alert-link' : '' }}" data-feed-type="{{ $type }}" data-feed-id="{{ $item['id'] ?? '' }}">
                        @if ($link)
                            <a class="home-reminder-link-overlay" href="{{ $link }}" aria-label="Open {{ $title }}"></a>
                        @endif
                        <span class="home-reminder-icon is-{{ $tone }}">
                            <i class="{{ $icon }}" aria-hidden="true"></i>
                        </span>
                        <div class="home-reminder-body">
                            <div class="home-feed-title">
                                @if ($link)
                                    <a class="home-feed-link" href="{{ $link }}">{{ $title }}</a>
                                @else
                                    {{ $title }}
                                @endif
                            </div>
                            <div class="home-feed-meta">{{ $meta }}</div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
@else
    <div class="home-reminders-empty">
        <span class="home-reminder-icon is-green">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        </span>
        <div>
            <div class="home-feed-title">{{ __('No urgent alerts') }}</div>
            <div class="home-feed-meta">{{ __('Everything is clear for the selected day.') }}</div>
        </div>
    </div>
@endif
