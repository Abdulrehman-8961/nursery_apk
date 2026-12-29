@php
    $dashboardScheduleSlots = $dashboardScheduleSlots ?? collect();
@endphp

@forelse ($dashboardScheduleSlots as $slot)
    @php
        $categoryTitle = $slot->category?->title ?? 'Weekly plan';
        $activityLabel = ($slot->activity ?? null) === 'custom'
            ? ($slot->custom_activity ?? null)
            : ($slot->activity ?? null);
        $learningAreas = collect($slot->learning_areas ?? [])->filter()->implode(', ');
        $responsibleName = $slot->responsible?->name;
        $metaParts = collect([$activityLabel, $learningAreas, $responsibleName])->filter()->values();
        $dotClass = ['is-green', 'is-orange', 'is-blue', 'is-purple'][($loop->index ?? 0) % 4];
    @endphp
    <div class="nf-schedule-row">
        <div class="nf-schedule-time">{{ __('Plan') }}</div>
        <span class="nf-schedule-dot {{ $dotClass }}" aria-hidden="true"></span>
        <div class="nf-schedule-content">
            <div class="nf-schedule-title">{{ $categoryTitle }}</div>
            @if (filled($slot->content) || $metaParts->isNotEmpty())
                <div class="nf-schedule-meta">
                    @if (filled($slot->content))
                        {{ \Illuminate\Support\Str::limit($slot->content, 54) }}
                    @endif
                    @if ($metaParts->isNotEmpty())
                        {{ filled($slot->content) ? ' - ' : '' }}{{ $metaParts->implode(' - ') }}
                    @endif
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="nf-schedule-empty">
        <span class="nf-schedule-dot is-green" aria-hidden="true"></span>
        <div>
            <div class="nf-schedule-title">{{ __('No plan entries') }}</div>
            <div class="nf-schedule-meta">{{ __('No weekly plan entries have been added for this date.') }}</div>
        </div>
    </div>
@endforelse
