@php
    $feedIsEmpty =
        $feedItems instanceof \Illuminate\Pagination\LengthAwarePaginator
            ? $feedItems->count() === 0
            : $feedItems->isEmpty() ?? true;

@endphp

@if ($feedIsEmpty)
    <div class="home-feed-empty">
        <div class="home-feed-empty-icon">
            <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
        </div>
        <div class="home-feed-empty-title">{{ __('No messages yet') }}</div>
        <div class="home-feed-empty-subtitle">{{ __('Start a message from the quick actions panel.') }}</div>
    </div>
@else
    @foreach ($feedItems as $item)
        @php
            $model = $item['model'];
            $time = $item['time'];
        @endphp
        @if ($item['type'] === 'message')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $thumbs = collect($model->image_paths ?? [])->take(3);
            @endphp
            <div class="home-feed-card" data-feed-type="message" data-feed-id="{{ $model->id }}"
                data-feed-body="{{ e($model->body) }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->scheduled_for ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->scheduled_for ?? $model->created_at)->format('H:i') }}"
                data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/msg_v2.svg') }}" alt="Message">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('messages.show', $model) }}" target="_blank"
                            rel="noopener">{{ $model->body }}</a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($thumbs->isNotEmpty())
                        <div class="home-feed-thumbs">
                            @foreach ($thumbs as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Message attachment">
                            @endforeach

                            @if ($feedItems instanceof \Illuminate\Pagination\LengthAwarePaginator && $feedItems->hasPages())
                                <nav class="mt-3" aria-label="Feed pagination">
                                    <ul class="pagination pagination-sm justify-content-center mb-0">
                                        <li class="page-item {{ $feedItems->onFirstPage() ? 'disabled' : '' }}">
                                            <a class="page-link" href="{{ $feedItems->previousPageUrl() }}"
                                                data-feed-page="{{ max(1, $feedItems->currentPage() - 1) }}">{{ __('Prev') }}</a>
                                        </li>
                                        <li class="page-item disabled">
                                            <span class="page-link">Page {{ $feedItems->currentPage() }} /
                                                {{ $feedItems->lastPage() }}</span>
                                        </li>
                                        <li
                                            class="page-item {{ $feedItems->currentPage() >= $feedItems->lastPage() ? 'disabled' : '' }}">
                                            <a class="page-link" href="{{ $feedItems->nextPageUrl() }}"
                                                data-feed-page="{{ min($feedItems->lastPage(), $feedItems->currentPage() + 1) }}">{{ __('Next') }}</a>
                                        </li>
                                    </ul>
                                </nav>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'bottle')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $thumbs = collect($model->image_paths ?? [])->take(3);
                $qty = $model->quantity;
                $unit = $model->unit;
                $type = $model->type;
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $reactionMap = [
                    'happy' => '😊',
                    'smile' => '🙂',
                    'okay' => '😐',
                    'sad' => '☹',
                ];
                $reactionEmoji = $reactionMap[$model->reaction] ?? '';
            @endphp
            <div class="home-feed-card" data-feed-type="bottle" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->served_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->served_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}" data-feed-type-value="{{ $model->type }}"
                data-feed-qty="{{ $model->quantity }}" data-feed-unit="{{ $model->unit }}"
                data-feed-reaction="{{ $model->reaction }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/bib_v2.svg') }}" alt="Bottle">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('bottles.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ trim(sprintf('%s drank %s %s of %s %s %s', $childNames ?: '<name>', $qty ?? '0', $unit ?? 'oz', $type ?? 'milk', $durationLabel, $reactionEmoji)) }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($thumbs->isNotEmpty())
                        <div class="home-feed-thumbs">
                            @foreach ($thumbs as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Bottle attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'diaper')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $thumbs = collect($model->image_paths ?? [])->take(3);
            @endphp
            <div class="home-feed-card" data-feed-type="diaper" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->changed_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->changed_at ?? $model->created_at)->format('H:i') }}"
                data-feed-diaper-type="{{ $model->type }}"
                data-feed-open-air="{{ $model->open_air_accident ? 1 : 0 }}"
                data-feed-diaper-cream="{{ $model->diaper_cream ? 1 : 0 }}"
                data-feed-diaper-leak="{{ $model->diaper_leak ? 1 : 0 }}" data-feed-quantity="{{ $model->quantity }}"
                data-feed-stool-consistency="{{ $model->stool_consistency }}"
                data-feed-stool-color="{{ $model->stool_color }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/diapers_v2.svg') }}" alt="Nappy">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('diapers.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $model->note ?? 'Nappy update' }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($thumbs->isNotEmpty())
                        <div class="home-feed-thumbs">
                            @foreach ($thumbs as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Nappy attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'sleep')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $startAt = $model->start_time ?? $model->sleep_date ?? $model->created_at;
                $endAt = $model->end_time;
                $durationMinutes = $startAt && $endAt
                    ? max(0, (int) $startAt->diffInMinutes($endAt, false))
                    : (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationText = null;
                if ($durationMinutes > 0 || !empty($model->end_time)) {
                    $durationText = trim(
                        ($durationHours ? $durationHours . 'h ' : '') .
                            ($durationRemainder ? $durationRemainder . 'm' : ''),
                    );
                    if ($durationText === '') {
                        $durationText = '0m';
                    }
                }
                $startLabel = optional($startAt)->format('g:i A');
                $endLabel = optional($endAt)->format('g:i A');
                $detailParts = array_values(
                    array_filter([
                        $startLabel ? 'Start: ' . $startLabel : null,
                        $endLabel ? 'End: ' . $endLabel : null,
                        $durationText ? 'Duration: ' . $durationText : null,
                    ]),
                );
            @endphp
            <div class="home-feed-card" data-feed-type="sleep" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->sleep_date ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-start="{{ optional($model->start_time ?? $model->created_at)->format('H:i') }}"
                data-feed-end="{{ optional($model->end_time)->format('H:i') }}"
                data-feed-duration="{{ $durationMinutes }}" data-feed-note="{{ e($model->note) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/sleep_v2.svg') }}" alt="Sleep">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        {{ $childNames ? $childNames . ' sleep update' : 'Sleep update' }}
                    </div>
                    @if (!empty($detailParts))
                        <div class="home-feed-detail">
                            {{ implode(' | ', $detailParts) }}
                        </div>
                    @endif
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'activity')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
            @endphp
            <div class="home-feed-card" data-feed-type="activity" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->activity_date ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-start="{{ optional($model->start_time ?? $model->created_at)->format('H:i') }}"
                data-feed-end="{{ optional($model->end_time ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}"
                data-feed-activity-type="{{ $model->activity_type }}" data-feed-reaction="{{ $model->reaction }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-portfolio="{{ $model->add_to_portfolio ? 1 : 0 }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/toys_v2.svg') }}" alt="Activity">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('activities.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $model->note ?: ($childNames ? $childNames . ' activity' : 'Activity') }}
                            {{ $durationLabel }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Activity attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'photo')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->taken_at ?? $model->created_at;
                $title = $model->title ?: ($childNames ? $childNames . ' photos' : 'Photo update');
            @endphp
            <div class="home-feed-card" data-feed-type="photo" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->taken_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->taken_at ?? $model->created_at)->format('H:i') }}"
                data-feed-title="{{ e($model->title) }}"
                data-feed-portfolio="{{ $model->add_to_portfolio ? 1 : 0 }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/camera_v2.svg') }}" alt="Photo">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('photos.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Photo attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'diary')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->entry_at ?? $model->created_at;
                $title = $model->title ?: ($childNames ? $childNames . ' diary' : 'Diary entry');
            @endphp
            <div class="home-feed-card" data-feed-type="diary" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->entry_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->entry_at ?? $model->created_at)->format('H:i') }}"
                data-feed-title="{{ e($model->title) }}" data-feed-notes="{{ e($model->notes) }}"
                data-feed-portfolio="{{ $model->add_to_portfolio ? 1 : 0 }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/diary_v2.svg') }}" alt="Diary">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('diaries.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Diary attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'solid')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->start_time ?? $model->created_at;
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $title = $model->note ?: ($childNames ? $childNames . ' ate solid' : 'Solid entry');
            @endphp
            <div class="home-feed-card" data-feed-type="solid" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->start_time ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-start="{{ optional($model->start_time ?? $model->created_at)->format('H:i') }}"
                data-feed-end="{{ optional($model->end_time ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}"
                data-feed-solid-type="{{ $model->solid_type }}"
                data-feed-food-item="{{ e($model->food_item) }}"
                data-feed-qty-amount="{{ $model->quantity_amount }}"
                data-feed-qty-unit="{{ $model->quantity_unit }}" data-feed-menu-type="{{ $model->menu_type }}"
                data-feed-reaction="{{ $model->reaction }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/eat_v2.svg') }}" alt="Solid">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('solids.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }} {{ $durationLabel }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Solid attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'potty')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->start_time ?? $model->created_at;
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $title = $model->note ?: ($childNames ? $childNames . ': Potty' : 'Potty');
            @endphp
            <div class="home-feed-card" data-feed-type="potty" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->start_time ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-start="{{ optional($model->start_time ?? $model->created_at)->format('H:i') }}"
                data-feed-end="{{ optional($model->end_time ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}" data-feed-poo="{{ $model->poo ? 1 : 0 }}"
                data-feed-pee="{{ $model->pee ? 1 : 0 }}" data-feed-empty="{{ $model->empty ? 1 : 0 }}"
                data-feed-accident="{{ $model->accident ? 1 : 0 }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/potty_v2.svg') }}" alt="Potty">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('potties.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }} {{ $durationLabel }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Potty attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'cup')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->start_time ?? $model->created_at;
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $title = $model->note ?: ($childNames ? $childNames . ' cup' : 'Cup');
            @endphp
            <div class="home-feed-card" data-feed-type="cup" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->start_time ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-start="{{ optional($model->start_time ?? $model->created_at)->format('H:i') }}"
                data-feed-end="{{ optional($model->end_time ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}"
                data-feed-cup-type="{{ $model->cup_type }}" data-feed-qty="{{ $model->quantity }}"
                data-feed-unit="{{ $model->unit }}" data-feed-reaction="{{ $model->reaction }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/cup_v2.svg') }}" alt="Cup">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('cups.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }} {{ $durationLabel }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Cup attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'health')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->note ?: ($childNames ? $childNames . ' health' : 'Health');
            @endphp
            <div class="home-feed-card" data-feed-type="health" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-health-type="{{ e($model->health_type) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-private-notes="{{ e($model->private_notes) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Health">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('healths.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Health attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'temperature')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $tempValue = $model->value !== null ? number_format((float) $model->value, 1) : null;
                $tempLabel = $tempValue ? $tempValue . ' ' . strtoupper($model->unit ?? '') : null;
                $title = $model->note ?: ($tempLabel ? 'Temperature: ' . $tempLabel : 'Temperature');
            @endphp
            <div class="home-feed-card" data-feed-type="temperature" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-value="{{ $tempValue }}" data-feed-unit="{{ $model->unit }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-private-notes="{{ e($model->private_notes) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Temperature">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('temperatures.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Temperature attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'medicine')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->medicine ? $model->medicine : 'Medicine';
                $qtyLabel = $model->quantity ? trim($model->quantity . ' ' . ($model->unit ?? '')) : '';
            @endphp
            <div class="home-feed-card" data-feed-type="medicine" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-medicine="{{ e($model->medicine) }}" data-feed-qty="{{ e($model->quantity) }}"
                data-feed-unit="{{ e($model->unit) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Medicine">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('medicines.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }} {{ $qtyLabel }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Medicine attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'medicine_reminder')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $item['time'] ?? ($model->reminder_at ?? $model->created_at);
                $qtyLabel = $model->quantity ? trim($model->quantity . ' ' . ($model->unit ?? '')) : '';
                $subject = trim(implode(' ', array_filter([$model->medicine, $qtyLabel])));
                $repeatMode = method_exists($model, 'repeatMode') ? $model->repeatMode() : ($model->is_daily ? 'daily' : 'once');
                $repeatLabel = method_exists($model, 'repeatLabel') ? $model->repeatLabel() : ($model->is_daily ? 'Daily' : 'One time');
                $isRepeating = $repeatMode !== 'once';
                $title = $subject !== ''
                    ? ($isRepeating ? $repeatLabel . ' Reminder: ' . $subject : 'Reminder: ' . $subject)
                    : ($isRepeating ? $repeatLabel . ' Reminder' : 'Reminder');
            @endphp
            <div class="home-feed-card" data-feed-type="medicine_reminder" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->reminder_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->reminder_at ?? $model->created_at)->format('H:i') }}"
                data-feed-daily="{{ $model->is_daily ? 1 : 0 }}"
                data-feed-repeat="{{ $repeatMode }}"
                data-feed-repeat-interval="{{ (int) ($model->repeat_interval_minutes ?? 0) }}"
                data-feed-medicine="{{ e($model->medicine) }}" data-feed-qty="{{ e($model->quantity) }}"
                data-feed-unit="{{ e($model->unit) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/need_v2.svg') }}" alt="Reminder">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('medicine-reminders.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($isRepeating)
                            &middot; {{ strtolower($repeatLabel) }}
                        @endif
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Medicine reminder attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'vaccine')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->vaccine ?: 'Vaccine';
                $reaction = $model->reaction ?: 'N/A';
            @endphp
            <div class="home-feed-card" data-feed-type="vaccine" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-vaccine="{{ e($model->vaccine) }}" data-feed-reaction="{{ e($model->reaction) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Vaccine">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('vaccines.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }} ({{ $reaction }})
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Vaccine attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'doctor_visit')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->doctor ? 'Doctor: ' . $model->doctor : 'GP visit';
            @endphp
            <div class="home-feed-card" data-feed-type="doctor_visit" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-doctor="{{ e($model->doctor) }}" data-feed-reaction="{{ e($model->reaction) }}"
                data-feed-notes="{{ e($model->notes) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="GP visit">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('doctor-visits.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="GP visit attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'height')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->note ?: ($childNames ? $childNames . ' height' : 'Height');
            @endphp
            <div class="home-feed-card" data-feed-type="height" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-value="{{ e($model->value) }}" data-feed-unit="{{ e($model->unit) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Height">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('heights.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Height attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'weight')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->note ?: ($childNames ? $childNames . ' weight' : 'Weight');
            @endphp
            <div class="home-feed-card" data-feed-type="weight" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-value="{{ e($model->value) }}" data-feed-unit="{{ e($model->unit) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Weight">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('weights.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Weight attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'head_size')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->note ?: ($childNames ? $childNames . ' head size' : 'Head Size');
            @endphp
            <div class="home-feed-card" data-feed-type="head_size" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-value="{{ e($model->value) }}" data-feed-unit="{{ e($model->unit) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Head size">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('head-sizes.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Head size attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'teething')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->tooth_label ?: 'Teething update';
            @endphp
            <div class="home-feed-card" data-feed-type="teething" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-tooth-key="{{ e($model->tooth_key) }}"
                data-feed-tooth-label="{{ e($model->tooth_label) }}"
                data-feed-erupted="{{ $model->erupted ? 1 : 0 }}" data-feed-lost="{{ $model->lost ? 1 : 0 }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Teething">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('teethings.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Teething attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'mood')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->note ?: ($childNames ? $childNames . ' mood' : 'Mood');
            @endphp
            <div class="home-feed-card" data-feed-type="mood" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}"
                data-feed-mood-type="{{ e($model->mood_type) }}" data-feed-reaction="{{ e($model->reaction) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/mood_v2.svg') }}" alt="Mood">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('moods.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ str_replace('<name>',$childNames,$title) }}
                            
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Mood attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'milestone')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->note ?: ($childNames ? $childNames . ' milestone' : 'Milestone');
            @endphp
            <div class="home-feed-card" data-feed-type="milestone" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}"
                data-feed-milestone-type="{{ e($model->milestone_type) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-portfolio="{{ $model->add_to_portfolio ? 1 : 0 }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/milestone_v2.svg') }}" alt="Milestone">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('milestones.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Milestone attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'document')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->title ?: ($childNames ? $childNames . ' document' : 'Document');
                $fileUrl = $model->file_path ? \App\Support\Uploads::url($model->file_path) : '';
            @endphp
            <div class="home-feed-card" data-feed-type="document" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-title="{{ e($model->title) }}" data-feed-notes="{{ e($model->notes) }}"
                data-feed-file-url="{{ e($fileUrl) }}" data-feed-file-name="{{ e($model->original_name) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/doc_v2.svg') }}" alt="Document">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('documents.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($fileUrl)
                        <div class="home-feed-meta">
                            <a class="home-feed-link" href="{{ $fileUrl }}" target="_blank" rel="noopener">
                                {{ $model->original_name ?: 'View file' }}
                            </a>
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'incident_report')
            @php    
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $title = $model->title ?: ($childNames ? $childNames . ' incident report' : 'Incident Report');
            @endphp
            <div class="home-feed-card" data-feed-type="incident_report" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ $model->duration_minutes ?? 0 }}" data-feed-title="{{ e($model->title) }}"
                data-feed-notes="{{ e($model->notes) }}" data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-private-notes="{{ e($model->private_notes) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/incident_v2.svg') }}" alt="Incident Report">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('incident-reports.show', $model) }}"
                            target="_blank" rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                        @if ($model->staff_only)
                            <span class="badge bg-secondary ms-2">{{ __('Private') }}</span>
                        @endif
                    </div>
                    @if (!empty($model->image_paths))
                        <div class="home-feed-thumbs">
                            @foreach (collect($model->image_paths)->take(3) as $path)
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Incident attachment">
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'need')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $items = collect($model->need_items ?? [])
                    ->filter()
                    ->values();
                $title =
                    $model->note ?:
                    ($items->isNotEmpty()
                        ? $items->implode(', ')
                        : ($childNames
                            ? $childNames . ' need'
                            : 'Need'));
            @endphp
            <div class="home-feed-card" data-feed-type="need" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-items="{{ e($items->implode('|')) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/need_v2.svg') }}" alt="Need">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('needs.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'behavior')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $typeMap = ['uh_oh' => 'Uh-oh!', 'good' => 'Good', 'warning' => 'Warning', 'excellent' => 'Excellent'];
                $typeLabel = $typeMap[$model->behavior_type] ?? ($model->behavior_type ?: 'Behaviour');
                $title = $model->note ?: 'Behaviour: ' . $typeLabel;
                $images = collect($model->image_paths ?? [])
                    ->filter()
                    ->values();
            @endphp
            <div class="home-feed-card" data-feed-type="behavior" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-all-day="{{ $model->all_day ? 1 : 0 }}"
                data-feed-behavior-type="{{ e($model->behavior_type) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-private-notes="{{ e($model->private_notes) }}"
                data-feed-images="{{ e($images->implode('|')) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/behavior_v2.svg') }}" alt="Behaviour">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('behaviors.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                        @if ($model->all_day)
                            <span class="text-muted">{{ __('(All day)') }}</span>
                        @endif
                    </div>
                    @if ($images->isNotEmpty())
                        <div class="message-preview-grid mt-2">
                            @foreach ($images->take(4) as $path)
                                <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener" aria-label="Open photo" title="Open photo">
                                    <img src="{{ \App\Support\Uploads::url($path) }}" alt="Behaviour photo"
                                        style="width: 44px; height: 44px; object-fit: cover; border-radius: 8px;">
                                </a>
                            @endforeach
                        </div>
                        @if ($images->count() > 4)
                            <div class="small text-muted mt-1">+{{ $images->count() - 4 }} more</div>
                        @endif
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'lesson')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $hours = intdiv((int) ($model->duration_minutes ?? 0), 60);
                $minutes = (int) ($model->duration_minutes ?? 0) % 60;
                $title = $model->title ?: 'Lesson';
            @endphp
            <div class="home-feed-card" data-feed-type="lesson" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-until-time="{{ optional($model->until_at)->format('H:i') }}"
                data-feed-duration-hours="{{ $hours }}" data-feed-duration-minutes="{{ $minutes }}"
                data-feed-title="{{ e($model->title) }}" data-feed-notes="{{ e($model->notes) }}"
                data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-file-path="{{ e($model->file_path) }}"
                data-feed-file-name="{{ e($model->original_name) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/lesson_v2.svg') }}" alt="Lesson">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('lessons.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($model->file_path)
                        <div class="mt-2">
                            <a class="home-feed-link small" href="{{ \App\Support\Uploads::url($model->file_path) }}"
                                target="_blank" rel="noopener">
                                <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                {{ $model->original_name ?: 'View file' }}
                            </a>
                        </div>
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'observation')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $topics = collect($model->topics ?? [])
                    ->filter()
                    ->values();
                $images = collect($model->image_paths ?? [])
                    ->filter()
                    ->values();
                $title = $model->description ?: ($topics->isNotEmpty() ? $topics->implode(', ') : 'Observation');
            @endphp
            <div class="home-feed-card" data-feed-type="observation" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-description="{{ e($model->description) }}"
                data-feed-add-to-portfolio="{{ $model->add_to_portfolio ? 1 : 0 }}"
                data-feed-topics="{{ e($topics->implode('|')) }}" data-feed-notes="{{ e($model->notes) }}"
                data-feed-staff-only="{{ $model->staff_only ? 1 : 0 }}"
                data-feed-private-notes="{{ e($model->private_notes) }}"
                data-feed-images="{{ e($images->implode('|')) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/observation_v2.svg') }}" alt="Observation">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('observations.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($images->isNotEmpty())
                        <div class="message-preview-grid mt-2">
                            @foreach ($images->take(4) as $path)
                                <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener" aria-label="Open photo" title="Open photo">
                                    <img src="{{ \App\Support\Uploads::url($path) }}" alt="Observation photo"
                                        style="width: 44px; height: 44px; object-fit: cover; border-radius: 8px;">
                                </a>
                            @endforeach
                        </div>
                        @if ($images->count() > 4)
                            <div class="small text-muted mt-1">+{{ $images->count() - 4 }} more</div>
                        @endif
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'name_to_face')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $location = collect([
                    $model->target_room ? 'Room' : null,
                    $model->target_playground ? 'Playground' : null,
                ])
                    ->filter()
                    ->values()
                    ->implode(', ');
                $title = $model->note ?: 'Name to Face: ' . ((int) ($model->selected_count ?? 0)) . ' selected';
            @endphp
            <div class="home-feed-card" data-feed-type="name_to_face" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-target-room="{{ $model->target_room ? 1 : 0 }}"
                data-feed-target-playground="{{ $model->target_playground ? 1 : 0 }}"
                data-feed-scope="{{ e($model->selected_scope) }}" data-feed-note="{{ e($model->note) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/nametoface.svg') }}" alt="Name to Face">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('name-to-faces.show', $model) }}"
                            target="_blank" rel="noopener">
                            {{ $title }}
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        by {{ $model->user?->name ?? 'Unknown' }}
                        @if ($location)
                            - {{ $location }}
                        @endif
                        @if ($childNames)
                            - {{ $childNames }}
                        @endif
                    </div>
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'nursing')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $images = collect($model->image_paths ?? []);
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $title = $model->note ?: 'Nursing';
            @endphp
            <div class="home-feed-card" data-feed-type="nursing" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ (int) ($model->duration_minutes ?? 0) }}"
                data-feed-left-minutes="{{ (int) ($model->left_minutes ?? 0) }}"
                data-feed-right-minutes="{{ (int) ($model->right_minutes ?? 0) }}"
                data-feed-last-side="{{ e($model->last_side) }}" data-feed-reaction="{{ e($model->reaction) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/nursing_v2.svg') }}" alt="Nursing">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('nursings.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                            @if ($durationLabel)
                                <span class="text-muted">{{ $durationLabel }}</span>
                            @endif
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($images->isNotEmpty())
                        <div class="message-preview-grid mt-2">
                            @foreach ($images->take(4) as $path)
                                <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener" aria-label="Open photo" title="Open photo">
                                    <img src="{{ \App\Support\Uploads::url($path) }}" alt="Nursing photo"
                                        style="width: 44px; height: 44px; object-fit: cover; border-radius: 8px;">
                                </a>
                            @endforeach
                        </div>
                        @if ($images->count() > 4)
                            <div class="small text-muted mt-1">+{{ $images->count() - 4 }} more</div>
                        @endif
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'pumping')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $images = collect($model->image_paths ?? []);
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $title = $model->note ?: 'Pumping';
            @endphp
            <div class="home-feed-card" data-feed-type="pumping" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ (int) ($model->duration_minutes ?? 0) }}"
                data-feed-bottle-label="{{ e($model->bottle_label) }}"
                data-feed-volume="{{ $model->volume !== null ? (float) $model->volume : '' }}"
                data-feed-unit="{{ e($model->unit) }}" data-feed-side="{{ e($model->side) }}"
                data-feed-note="{{ e($model->note) }}" data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/pump_v2.svg') }}" alt="Pumping">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('pumpings.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ $title }}
                            @if ($durationLabel)
                                <span class="text-muted">{{ $durationLabel }}</span>
                            @endif
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($images->isNotEmpty())
                        <div class="message-preview-grid mt-2">
                            @foreach ($images->take(4) as $path)
                                <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener" aria-label="Open photo" title="Open photo">
                                    <img src="{{ \App\Support\Uploads::url($path) }}" alt="Pumping photo"
                                        style="width: 44px; height: 44px; object-fit: cover; border-radius: 8px;">
                                </a>
                            @endforeach
                        </div>
                        @if ($images->count() > 4)
                            <div class="small text-muted mt-1">+{{ $images->count() - 4 }} more</div>
                        @endif
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'bath')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
                $time = $model->recorded_at ?? $model->created_at;
                $images = collect($model->image_paths ?? []);
                $durationMinutes = (int) ($model->duration_minutes ?? 0);
                $durationHours = intdiv($durationMinutes, 60);
                $durationRemainder = $durationMinutes % 60;
                $durationLabel = '';
                if ($durationMinutes > 0) {
                    $durationLabel =
                        '(' .
                        trim(
                            ($durationHours ? $durationHours . 'h ' : '') .
                                ($durationRemainder ? $durationRemainder . 'm' : ''),
                        ) .
                        ')';
                }
                $items = collect($model->bath_items ?? []);
                $title = $model->note ?: 'Bath' . ($items->isNotEmpty() ? ': ' . $items->implode(', ') : '');
            @endphp
            <div class="home-feed-card" data-feed-type="bath" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->recorded_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->recorded_at ?? $model->created_at)->format('H:i') }}"
                data-feed-duration="{{ (int) ($model->duration_minutes ?? 0) }}"
                data-feed-items="{{ collect($model->bath_items ?? [])->implode('|') }}"
                data-feed-reaction="{{ e($model->reaction) }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}"
                data-feed-images="{{ collect($model->image_paths ?? [])->map(fn($path) => \App\Support\Uploads::url($path))->implode('|') }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/bath_v2.svg') }}" alt="Bath">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        <a class="home-feed-link" href="{{ route('baths.show', $model) }}" target="_blank"
                            rel="noopener">
                            {{ str_replace('<name>',$childNames,$title) }}
                            @if ($durationLabel)
                                <span class="text-muted">{{ $durationLabel }}</span>
                            @endif
                        </a>
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }}
                        @if ($childNames)
                            &middot; for {{ $childNames }}
                        @endif
                        &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                    @if ($images->isNotEmpty())
                        <div class="message-preview-grid mt-2">
                            @foreach ($images->take(4) as $path)
                                <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener" aria-label="Open photo" title="Open photo">
                                    <img src="{{ \App\Support\Uploads::url($path) }}" alt="Bath photo"
                                        style="width: 44px; height: 44px; object-fit: cover; border-radius: 8px;">
                                </a>
                            @endforeach
                        </div>
                        @if ($images->count() > 4)
                            <div class="small text-muted mt-1">+{{ $images->count() - 4 }} more</div>
                        @endif
                    @endif
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @elseif ($item['type'] === 'sign')
            @php
                $childNames = $model->children->pluck('name')->implode(', ');
            @endphp
            <div class="home-feed-card" data-feed-type="sign" data-feed-id="{{ $model->id }}"
                data-feed-children="{{ $model->children->pluck('id')->implode(',') }}"
                data-feed-date="{{ optional($model->signed_at ?? $model->created_at)->format('Y-m-d') }}"
                data-feed-time="{{ optional($model->signed_at ?? $model->created_at)->format('H:i') }}"
                data-feed-sign-type="{{ $model->sign_type }}" data-feed-note="{{ e($model->note) }}"
                data-feed-extra-note="{{ e($model->extra_note) }}">
                <div class="home-feed-avatar">
                    <img src="{{ asset('public/icons/home_v2.svg') }}" alt="Sign in/out">
                </div>
                <div class="home-feed-body">
                    <div class="home-feed-title">
                        {{ \App\Support\FeedText::signTitle($childNames, $model->sign_type, $model->note) }}
                    </div>
                    <div class="home-feed-meta">
                        {{ optional($time)->format('g:i A') }} &middot; recorded by {{ $model->user?->name ?? 'Unknown' }}
                    </div>
                </div>
                <div class="home-feed-actions dropdown">
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions" title="Actions">
                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-feed-edit><i class="fa-solid fa-pen me-2" aria-hidden="true"></i>{{ __('Edit') }}</button></li>
                        <li><button type="button" class="dropdown-item text-danger" data-feed-delete><i class="fa-solid fa-trash me-2" aria-hidden="true"></i>{{ __('Delete') }}</button></li>
                    </ul>
                </div>
            </div>
        @endif
    @endforeach

    @if ($feedItems instanceof \Illuminate\Pagination\LengthAwarePaginator && $feedItems->hasPages())
        @php
            $current = $feedItems->currentPage();
            $last = $feedItems->lastPage();
            $start = max(1, $current - 2);
            $end = min($last, $current + 2);
            // Ensure we always show up to 5 page numbers when possible.
            if ($end - $start < 4) {
                $missing = 4 - ($end - $start);
                $start = max(1, $start - $missing);
                $end = min($last, $start + 4);
            }
        @endphp
        <nav class="mt-3" aria-label="Feed pagination">
            <ul class="pagination pagination-sm justify-content-center mb-0 feed-pagination">
                <li class="page-item {{ $feedItems->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $feedItems->previousPageUrl() }}" aria-label="Previous page"
                        data-feed-page="{{ max(1, $current - 1) }}">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>

                @if ($start > 1)
                    <li class="page-item">
                        <a class="page-link" href="{{ $feedItems->url(1) }}" data-feed-page="1">1</a>
                    </li>
                    @if ($start > 2)
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    <li class="page-item {{ $page === $current ? 'active' : '' }}">
                        <a class="page-link" href="{{ $feedItems->url($page) }}"
                            data-feed-page="{{ $page }}">{{ $page }}</a>
                    </li>
                @endfor

                @if ($end < $last)
                    @if ($end < $last - 1)
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                    @endif
                    <li class="page-item">
                        <a class="page-link" href="{{ $feedItems->url($last) }}"
                            data-feed-page="{{ $last }}">{{ $last }}</a>
                    </li>
                @endif

                <li class="page-item {{ $current >= $last ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $feedItems->nextPageUrl() }}" aria-label="Next page"
                        data-feed-page="{{ min($last, $current + 1) }}">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
    @endif
@endif
