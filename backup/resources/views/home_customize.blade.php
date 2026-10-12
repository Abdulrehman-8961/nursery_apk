@extends('layouts.app')

@section('page_heading', 'Customize Home')

@section('content')
@php
    // Simple UI stub to match the reference screen. Persistence + drag/drop can be added next.
    $roomA = $rooms->first();
    $roomB = $rooms->skip(1)->first();
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-3">
        @include('partials.settings_sidebar')
    </div>
    <div class="col-12 col-lg-9">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Customize Home</h2>
                    {{-- <div class="dev-banner" role="status" aria-live="polite">
                        Under development
                    </div> --}}
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                </div>
            </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    {{-- Auto-save runs on toggle; we don't show a "Saved" alert to keep the UI quiet. --}}

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <button class="nav-link active" type="button">For Rooms</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" type="button" disabled>For Parents</button>
        </li>
    </ul>

    <div class="small text-muted mb-2">
        Add and remove the categories that will be available for each room, drag boxes to reorder.
        The customization will automatically synchronize on each room devices.
    </div>

    <label class="form-check mb-3">
        <input class="form-check-input" type="checkbox" checked>
        <span class="form-check-label">Teachers can modify their home page</span>
    </label>

    <form method="POST" action="{{ route('home.customize.save') }}" data-customize-form>
        @csrf

        <div class="row g-3">
            @foreach ($rooms as $room)
                @php
                    $row = $customizations[(string) $room->id] ?? null;
                    $enabled = is_array($row?->enabled_actions) && !empty($row->enabled_actions) ? $row->enabled_actions : $defaultKeys;
                @endphp
                <div class="col-12 col-md-5 col-lg-4">
                    <div class="customize-room-card">
                        <div class="customize-room-title">{{ $room->name }}</div>
                        <input type="hidden" name="rooms[{{ $room->id }}][present]" value="1">

                        @foreach ($actions as $action)
                            @php
                                // "medical" is a group in quick actions; in feed we control the individual items.
                                if ($action['key'] === 'medical') {
                                    continue;
                                }
                                $checked = in_array($action['key'], $enabled, true);
                            @endphp
                            <label class="customize-item">
                                <span class="customize-item-left">
                                    <span class="customize-icon">
                                        <img src="{{ asset('public/icons/' . $action['icon']) }}" alt="{{ $action['alt'] ?? $action['label'] }}">
                                    </span>
                                    <span>{{ $action['label'] }}</span>
                                </span>
                                <input type="checkbox" name="rooms[{{ $room->id }}][enabled][]" value="{{ $action['key'] }}" {{ $checked ? 'checked' : '' }}>
                            </label>
                        @endforeach

                        <a href="#" class="small d-inline-block mt-2" data-copy-room="{{ $room->id }}">Copy to other rooms</a>
                    </div>
                </div>
            @endforeach
        </div>

    </form>
        </div>
    </div>
</div>

<style>
    .dev-banner {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 8px;
        padding: 6px 10px;
        border-radius: 999px;
        border: 1px solid #f5c2c7;
        background: #fff5f5;
        color: #b42318;
        font-weight: 700;
        font-size: 12px;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        box-shadow: 0 8px 18px rgba(180, 35, 24, 0.12);
    }
    .dev-banner::before {
        content: "";
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #ef4444;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.18);
    }
    .customize-room-card {
        border: 0;
        border-radius: 0;
        padding: 0;
        background: transparent;
        max-width: 360px;
    }
    .customize-room-title {
        font-weight: 600;
        margin-bottom: 10px;
        color: #111827;
    }
    .customize-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 8px 10px;
        margin-bottom: 8px;
        background: #f8fafc;
    }
    .customize-item-left {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: #111827;
    }
    .customize-icon {
        width: 22px;
        height: 22px;
        border-radius: 6px;
        background: #ffffff;
        border: 1px solid #dbe7ff;
        display: grid;
        place-items: center;
        flex: 0 0 22px;
    }
    .customize-icon img {
        width: 16px;
        height: 16px;
        object-fit: contain;
        display: block;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-customize-form]');
        if (!form) {
            return;
        }
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        let saveTimer = null;
        const saveAll = async () => {
            try {
                const body = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    credentials: 'same-origin',
                    body,
                });
                if (res.redirected) {
                    return;
                }
                if (!res.ok) {
                    return;
                }
                // Intentionally no "Saved" toast/alert for auto-save; it feels noisy.
            } catch (e) {
                // ignore
            }
        };

        const extractEnabledForRoom = (roomId) => {
            const inputs = Array.from(form.querySelectorAll(`input[type="checkbox"][name="rooms[${roomId}][enabled][]"]`));
            return inputs.filter((i) => i.checked).map((i) => i.value);
        };

        const applyEnabledToOtherRooms = (sourceRoomId, enabledKeys) => {
            const enabledSet = new Set((enabledKeys || []).map(String));
            const roomBlocks = Array.from(form.querySelectorAll(`input[type="hidden"][name="rooms[${sourceRoomId}][present]"]`))
                .map((h) => h.closest('.customize-room-card'))
                .filter(Boolean);
            const sourceBlock = roomBlocks[0] || null;

            const allCards = Array.from(form.querySelectorAll('.customize-room-card'));
            allCards.forEach((card) => {
                if (sourceBlock && card === sourceBlock) {
                    return;
                }
                const checkboxes = Array.from(card.querySelectorAll('input[type="checkbox"][name$="[enabled][]"]'));
                checkboxes.forEach((cb) => {
                    cb.checked = enabledSet.has(String(cb.value));
                });
            });
        };

        const copyRoomToOthers = async (sourceRoomId) => {
            try {
                const enabled = extractEnabledForRoom(sourceRoomId);
                const res = await fetch('{{ route('home.customize.copy') }}', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        source_room_id: parseInt(sourceRoomId, 10),
                        enabled,
                    }),
                });
                if (!res.ok) {
                    return;
                }
                const data = await res.json();
                applyEnabledToOtherRooms(sourceRoomId, data.enabled || enabled);
            } catch (e) {
                // ignore
            }
        };

        form.addEventListener('change', (e) => {
            const input = e.target.closest('input[type="checkbox"][name^="rooms["]');
            if (!input) {
                return;
            }
            if (saveTimer) {
                clearTimeout(saveTimer);
            }
            // Debounce to avoid spamming requests while user clicks multiple toggles.
            saveTimer = setTimeout(() => {
                saveAll();
            }, 350);
        });

        form.addEventListener('click', (e) => {
            const link = e.target.closest('[data-copy-room]');
            if (!link) {
                return;
            }
            e.preventDefault();
            const roomId = link.getAttribute('data-copy-room');
            if (!roomId) {
                return;
            }
            copyRoomToOthers(roomId);
        });
    });
</script>
@endsection
