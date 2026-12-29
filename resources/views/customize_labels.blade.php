@extends('layouts.app')

@section('page_heading', 'Labels')

@section('content')
    @php
        $tabs = [
            ['key' => 'bottle', 'label' => 'Bottle', 'icon' => 'bib_v2.svg'],
            ['key' => 'solid', 'label' => 'Solid', 'icon' => 'eat_v2.svg'],
            ['key' => 'mood', 'label' => 'Mood', 'icon' => 'mood_v2.svg'],
            ['key' => 'activity', 'label' => 'Activity', 'icon' => 'toys_v2.svg'],
            ['key' => 'milestone', 'label' => 'Milestone', 'icon' => 'milestone_v2.svg'],
            ['key' => 'health', 'label' => 'Health', 'icon' => 'sickness_v2.svg'],
            ['key' => 'cup', 'label' => 'Cup', 'icon' => 'cup_v2.svg'],
            ['key' => 'bath', 'label' => 'Bath', 'icon' => 'bath_v2.svg'],
            ['key' => 'need', 'label' => 'Need', 'icon' => 'need_v2.svg'],
            ['key' => 'behavior', 'label' => 'Behaviour', 'icon' => 'behavior_v2.svg'],
        ];
        $enabledTabs = [
            'bottle',
            'activity',
            'solid',
            'mood',
            'milestone',
            'health',
            'cup',
            'bath',
            'need',
            'behavior',
        ];
    @endphp

    <div class="row g-3">
        <div class="col-12 col-lg-3">
            @include('partials.settings_sidebar')
        </div>
        <div class="col-12 col-lg-9">
            <div class="section-card">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">{{ __('Labels') }}</h2>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('home', ['room_id' => $selectedRoomId]) }}"
                            class="btn btn-outline-secondary btn-sm">{{ __('Back') }}</a>
                    </div>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                <div class="d-flex align-items-center gap-2 mb-3">
                    <label class="form-label mb-0">{{ __('Room:') }}</label>
                    <select class="form-select form-select-sm" style="max-width: 220px;" data-room-select>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" @selected($room->id == $selectedRoomId)>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="label-tabs mb-3" role="tablist" aria-label="Label categories">
                    @foreach ($tabs as $tab)
                        @php
                            $active = $tab['key'] === $actionKey;
                            $enabled = in_array($tab['key'], $enabledTabs, true);
                        @endphp
                        @if (!$enabled)
                            @continue
                        @endif
                        <button type="button" class="label-tab {{ $active ? 'active' : '' }}"
                            data-label-tab="{{ $tab['key'] }}">
                            <span class="label-tab-icon">
                                <img src="{{ asset('public/icons/' . $tab['icon']) }}" alt="{{ $tab['label'] }}">
                            </span>
                            <span>{{ $tab['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="label-panel">
                    <form method="POST" action="{{ route('labels.customize.save') }}" data-label-form>
                        @csrf
                        <input type="hidden" name="room_id" value="{{ $selectedRoomId }}">
                        <input type="hidden" name="action" value="{{ $actionKey }}">

                        <div class="row g-3 align-items-center mb-2">
                            <div class="col-auto"><strong>{{ __('Title') }}</strong></div>
                            <div class="col-12 col-md-4">
                                <input type="text" class="form-control form-control-sm" name="title"
                                    value="{{ $title }}">
                            </div>
                        </div>

                        <div class="small text-muted mb-2">{{ __('Do not forget to Save when done.') }}</div>

                        @if ($actionKey === 'behavior')
                            <div class="label-rows behavior-rows" data-label-rows data-label-mode="behavior">
                                @foreach ($labels as $row)
                                    @php
                                        $rowTitle = is_array($row) ? $row['title'] ?? '' : (string) $row;
                                        $rowColor = is_array($row) ? $row['color'] ?? '#94a3b8' : '#94a3b8';
                                    @endphp
                                    <div class="label-row behavior-row" draggable="true">
                                        <span class="label-grip" aria-hidden="true" title="Drag to reorder">::</span>
                                        <input type="text" class="form-control form-control-sm" name="behavior_titles[]"
                                            value="{{ $rowTitle }}">
                                        <input type="color" class="form-control form-control-sm behavior-color-picker"
                                            name="behavior_colors[]" value="{{ $rowColor }}" aria-label="Pick colour">
                                        <span class="behavior-color-chip" style="background: {{ $rowColor }};"
                                            aria-hidden="true"></span>
                                        <button type="button" class="label-remove" aria-label="Delete label"
                                            title="Delete">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        @elseif (in_array($actionKey, ['solid', 'mood', 'milestone', 'health'], true))
                            {{-- <div class="small text-muted mb-2">
                                <code>&lt;name&gt;</code> is replaced with child name,
                                <code>&lt;his&gt;</code> is replaced with his or her,
                                <code>&lt;me&gt;</code> is your name.
                            </div> --}}
                            <div class="label-rows solid-rows" data-label-rows data-label-mode="{{ $actionKey }}">
                                <div class="solid-rows-head">
                                    <div class="solid-col-title">{{ __('Title') }}</div>
                                    <div class="solid-col-msg">{{ __('Message') }}</div>
                                    <div></div>
                                </div>
                                @foreach ($labels as $row)
                                    @php
                                        $rowTitle = is_array($row) ? $row['title'] ?? '' : '';
                                        $rowMsg = is_array($row) ? $row['message'] ?? '' : '';
                                        $titleName =
                                            $actionKey === 'mood'
                                                ? 'mood_titles[]'
                                                : ($actionKey === 'milestone'
                                                    ? 'milestone_titles[]'
                                                    : ($actionKey === 'health'
                                                        ? 'health_titles[]'
                                                        : 'solid_titles[]'));
                                        $msgName =
                                            $actionKey === 'mood'
                                                ? 'mood_messages[]'
                                                : ($actionKey === 'milestone'
                                                    ? 'milestone_messages[]'
                                                    : ($actionKey === 'health'
                                                        ? 'health_messages[]'
                                                        : 'solid_messages[]'));
                                    @endphp
                                    <div class="label-row solid-row" draggable="true">
                                        <span class="label-grip" aria-hidden="true" title="Drag to reorder">::</span>
                                        <input type="text" class="form-control form-control-sm"
                                            name="{{ $titleName }}" value="{{ $rowTitle }}">
                                        <input type="text" class="form-control form-control-sm"
                                            name="{{ $msgName }}" value="{{ $rowMsg }}">
                                        <button type="button" class="label-remove" aria-label="Delete label"
                                            title="Delete">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="label-rows" data-label-rows data-label-mode="simple">
                                @foreach ($labels as $label)
                                    <div class="label-row" draggable="true">
                                        <span class="label-grip" aria-hidden="true" title="Drag to reorder">::</span>
                                        <input type="text" class="form-control form-control-sm" name="labels[]"
                                            value="{{ $label }}">
                                        <button type="button" class="label-remove" aria-label="Delete label"
                                            title="Delete">&times;</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <button type="button" class="btn btn-link p-0 small mt-2" data-add-row>{{ __('Add Rows') }}</button>

                        <div class="d-flex align-items-center gap-3 mt-4">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <label class="form-check d-flex align-items-center gap-2 mb-0">
                                <input class="form-check-input" type="checkbox" name="apply_all_rooms" value="1">
                                <span class="form-check-label">{{ __('Apply to all rooms') }}</span>
                            </label>
                            <a href="#" class="small" data-copy-link>{{ __('Copy to other rooms') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="copyRoomsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Copy to Other Rooms') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">{{ __('Select rooms') }}</label>
                    <select class="form-select" multiple size="6" data-copy-rooms>
                        @foreach ($rooms as $room)
                            @if ((int) $room->id !== (int) $selectedRoomId)
                                <option value="{{ $room->id }}">{{ $room->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    <div class="small text-muted mt-2">{{ __('Hold Ctrl (Windows) / Cmd (Mac) to select multiple rooms.') }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-copy-rooms-save>{{ __('Save') }}</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                </div>
            </div>
        </div>
    </div>

    <style>
        .label-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .label-tab {
            border: 1px solid #cfd8e3;
            background: #ffffff;
            color: #111827;
            border-radius: 8px 8px 0 0;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .label-tab.active {
            border-color: #6b8fe8;
            background: #eef4ff;
        }

        .label-tab:disabled {
            opacity: 0.55;
        }

        .label-tab-icon {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            background: #ffffff;
            border: 1px solid #dbe7ff;
            display: grid;
            place-items: center;
        }

        .label-tab-icon img {
            width: 14px;
            height: 14px;
            object-fit: contain;
            display: block;
        }

        .label-panel {
            border: 1px solid #cfd8e3;
            border-radius: 0 10px 10px 10px;
            padding: 14px;
            background: #ffffff;
        }

        .label-row {
            display: grid;
            grid-template-columns: 18px 1fr 22px;
            gap: 8px;
            align-items: center;
            max-width: 340px;
            margin: 6px 0;
        }

        .solid-rows {
            max-width: 720px;
        }

        .solid-rows-head {
            display: grid;
            grid-template-columns: 18px 1fr 1.4fr 22px;
            gap: 8px;
            align-items: center;
            max-width: 720px;
            margin-top: 6px;
            margin-bottom: 6px;
            color: #6b7280;
            font-size: 12px;
        }

        .solid-rows-head .solid-col-title,
        .solid-rows-head .solid-col-msg {
            font-weight: 700;
        }

        .solid-row {
            grid-template-columns: 18px 1fr 1.4fr 22px;
            max-width: 720px;
        }

        .label-grip {
            color: #9aa3af;
            font-weight: 700;
            user-select: none;
            text-align: center;
            cursor: grab;
        }

        .label-row.dragging {
            opacity: 0.6;
        }

        .label-row.drop-target {
            outline: 2px dashed #93c5fd;
            outline-offset: 3px;
            border-radius: 10px;
        }

        .label-remove {
            border: 0;
            background: transparent;
            color: #ef4444;
            font-size: 18px;
            line-height: 1;
            width: 22px;
            height: 22px;
            padding: 0;
        }

        .label-remove:hover {
            color: #b91c1c;
        }

        .behavior-row {
            display: grid;
            grid-template-columns: 18px 1fr 56px 14px 24px;
            gap: 10px;
            align-items: center;
        }

        .behavior-color-picker {
            width: 56px;
            padding: 2px 4px;
            height: 32px;
        }

        .behavior-color-chip {
            width: 12px;
            height: 12px;
            border-radius: 3px;
            border: 1px solid #d1d5db;
            display: inline-block;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const roomSelect = document.querySelector('[data-room-select]');
            if (roomSelect) {
                roomSelect.addEventListener('change', () => {
                    const url = new URL('{{ route('labels.customize') }}', window.location.origin);
                    url.searchParams.set('room_id', roomSelect.value);
                    url.searchParams.set('action', '{{ $actionKey }}');
                    window.location.assign(url.toString());
                });
            }

            document.querySelectorAll('[data-label-tab]').forEach((btn) => {
                if (btn.hasAttribute('disabled')) {
                    return;
                }
                btn.addEventListener('click', () => {
                    const key = btn.getAttribute('data-label-tab');
                    if (!key) return;
                    const url = new URL('{{ route('labels.customize') }}', window.location.origin);
                    const roomId = roomSelect ? roomSelect.value : '{{ $selectedRoomId }}';
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    url.searchParams.set('action', key);
                    window.location.assign(url.toString());
                });
            });

            const rows = document.querySelector('[data-label-rows]');
            const addRow = document.querySelector('[data-add-row]');
            if (rows && addRow) {
                addRow.addEventListener('click', (e) => {
                    e.preventDefault();
                    const row = document.createElement('div');
                    const mode = rows.getAttribute('data-label-mode') || 'simple';
                    if (mode === 'behavior') {
                        row.className = 'label-row behavior-row';
                        row.setAttribute('draggable', 'true');
                        row.innerHTML = `
                        <span class="label-grip" aria-hidden="true" title="Drag to reorder">::</span>
                        <input type="text" class="form-control form-control-sm" name="behavior_titles[]" value="">
                        <input type="color" class="form-control form-control-sm behavior-color-picker" name="behavior_colors[]" value="#22c55e" aria-label="Pick color">
                        <span class="behavior-color-chip" style="background:#22c55e" aria-hidden="true"></span>
                        <button type="button" class="label-remove" aria-label="Delete label" title="Delete">&times;</button>
                    `;
                        const select = row.querySelector('input[type="color"]');
                        const chip = row.querySelector('.behavior-color-chip');
                        if (select && chip) {
                            select.addEventListener('input', () => {
                                chip.style.background = select.value;
                            });
                        }
                    } else if (mode === 'solid' || mode === 'mood' || mode === 'milestone' || mode ===
                        'health') {
                        const titleName = mode === 'mood' ?
                            'mood_titles[]' :
                            (mode === 'milestone' ? 'milestone_titles[]' : (mode === 'health' ?
                                'health_titles[]' : 'solid_titles[]'));
                        const msgName = mode === 'mood' ?
                            'mood_messages[]' :
                            (mode === 'milestone' ? 'milestone_messages[]' : (mode === 'health' ?
                                'health_messages[]' : 'solid_messages[]'));
                        row.className = 'label-row solid-row';
                        row.setAttribute('draggable', 'true');
                        row.innerHTML = `
                        <span class="label-grip" aria-hidden="true" title="Drag to reorder">::</span>
                        <input type="text" class="form-control form-control-sm" name="${titleName}" value="">
                        <input type="text" class="form-control form-control-sm" name="${msgName}" value="">
                        <button type="button" class="label-remove" aria-label="Delete label" title="Delete">&times;</button>
                    `;
                    } else {
                        row.className = 'label-row';
                        row.setAttribute('draggable', 'true');
                        row.innerHTML = `
                        <span class="label-grip" aria-hidden="true" title="Drag to reorder">::</span>
                        <input type="text" class="form-control form-control-sm" name="labels[]" value="">
                        <button type="button" class="label-remove" aria-label="Delete label" title="Delete">&times;</button>
                    `;
                    }
                    rows.appendChild(row);
                    row.querySelector('input')?.focus();
                });

                // Keep behavior color chips in sync when user changes pickers.
                if ((rows.getAttribute('data-label-mode') || '') === 'behavior') {
                    rows.querySelectorAll('.behavior-row').forEach((row) => {
                        const select = row.querySelector('input[type="color"]');
                        const chip = row.querySelector('.behavior-color-chip');
                        if (select && chip) {
                            select.addEventListener('input', () => {
                                chip.style.background = select.value;
                            });
                        }
                    });
                }

                rows.addEventListener('click', (e) => {
                    const btn = e.target.closest('.label-remove');
                    if (!btn) return;
                    e.preventDefault();
                    btn.closest('.label-row')?.remove();
                });

                // Drag to reorder (HTML5 DnD)
                let dragging = null;
                const getRow = (el) => el?.closest?.('.label-row');
                rows.addEventListener('dragstart', (e) => {
                    const row = getRow(e.target);
                    if (!row) return;
                    dragging = row;
                    row.classList.add('dragging');
                    e.dataTransfer.effectAllowed = 'move';
                    try {
                        e.dataTransfer.setData('text/plain', '');
                    } catch (err) {}
                });
                rows.addEventListener('dragend', () => {
                    if (dragging) dragging.classList.remove('dragging');
                    rows.querySelectorAll('.label-row.drop-target').forEach((r) => r.classList.remove(
                        'drop-target'));
                    dragging = null;
                });
                rows.addEventListener('dragover', (e) => {
                    if (!dragging) return;
                    e.preventDefault();
                    const overRow = getRow(e.target);
                    rows.querySelectorAll('.label-row.drop-target').forEach((r) => r.classList.remove(
                        'drop-target'));
                    if (!overRow || overRow === dragging) return;
                    overRow.classList.add('drop-target');
                });
                rows.addEventListener('drop', (e) => {
                    if (!dragging) return;
                    e.preventDefault();
                    const overRow = getRow(e.target);
                    rows.querySelectorAll('.label-row.drop-target').forEach((r) => r.classList.remove(
                        'drop-target'));
                    if (!overRow || overRow === dragging) return;
                    const rect = overRow.getBoundingClientRect();
                    const after = (e.clientY - rect.top) > rect.height / 2;
                    if (after) {
                        overRow.insertAdjacentElement('afterend', dragging);
                    } else {
                        overRow.insertAdjacentElement('beforebegin', dragging);
                    }
                });
            }

            const form = document.querySelector('[data-label-form]');
            const copyLink = document.querySelector('[data-copy-link]');
            const applyAll = form?.querySelector('input[name="apply_all_rooms"]');
            const copyRoomsModalEl = document.getElementById('copyRoomsModal');
            const copyRoomsSelect = document.querySelector('[data-copy-rooms]');
            const copyRoomsSave = document.querySelector('[data-copy-rooms-save]');
            let copyRoomsModal = null;
            if (copyRoomsModalEl && window.bootstrap) {
                copyRoomsModal = new window.bootstrap.Modal(copyRoomsModalEl);
            }

            if (form && copyLink) {
                copyLink.addEventListener('click', (e) => {
                    e.preventDefault();
                    copyRoomsModal?.show?.();
                });
            }

            if (form && copyRoomsSave && copyRoomsSelect) {
                copyRoomsSave.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (applyAll) {
                        applyAll.checked = false;
                    }
                    // Remove old hidden copy inputs
                    form.querySelectorAll('input[name="copy_room_ids[]"]').forEach((i) => i.remove());
                    const selected = Array.from(copyRoomsSelect.selectedOptions || []).map((o) => o.value)
                        .filter(Boolean);
                    selected.forEach((id) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'copy_room_ids[]';
                        input.value = id;
                        form.appendChild(input);
                    });
                    copyRoomsModal?.hide?.();
                    if (selected.length > 0) {
                        form.submit();
                    }
                });
            }
        });
    </script>
@endsection
