<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Kiosk') }} | {{ $room->name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('public/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <style>
        /* Section 6: kiosk mode. One room, a grid of children, Arrive and Leave. No menu. */
        body.kiosk-body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            margin: 0;
            background: #f4f6f5;
            font-family: var(--font-sans);
            -webkit-user-select: none;
            user-select: none;
            overscroll-behavior: none;
        }
        .kiosk-bar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
        }
        .kiosk-title { margin: 0; font-size: 1.25rem; font-weight: 800; }
        .kiosk-sub { color: var(--nursery-muted); font-size: 0.9rem; }
        .kiosk-clock { margin-left: auto; font-size: 1.25rem; font-weight: 700; font-variant-numeric: tabular-nums; }
        .kiosk-counts { display: flex; gap: 0.5rem; font-weight: 600; }
        .kiosk-counts span { padding: 0.25rem 0.6rem; border-radius: 999px; background: #eef2f1; }
        .kiosk-counts .is-in { background: #e3f4ec; color: #136c45; }
        .kiosk-main { flex: 1 0 auto; }
        .kiosk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 0.9rem;
            padding: 1rem;
        }
        .kiosk-child {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem 0.5rem 0.9rem;
            border: 3px solid transparent;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 2px 10px rgba(22, 39, 53, .06);
            cursor: pointer;
            text-align: center;
        }
        .kiosk-child:focus-visible { outline: 3px solid var(--nursery-primary); outline-offset: 2px; }
        .kiosk-child.is-selected { border-color: var(--nursery-primary); }
        .kiosk-child.is-selected::after {
            content: "\f00c";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            top: 8px;
            right: 8px;
            width: 28px;
            height: 28px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--nursery-primary);
            color: #fff;
            font-size: 14px;
        }
        .kiosk-photo {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            object-fit: cover;
            display: grid;
            place-items: center;
            background: #e3f1ee;
            color: var(--nursery-primary-dark);
            font-size: 2.2rem;
            font-weight: 800;
        }
        .kiosk-name { font-weight: 700; line-height: 1.2; overflow-wrap: anywhere; }
        .kiosk-state { font-size: 0.85rem; font-weight: 700; padding: 0.15rem 0.6rem; border-radius: 999px; background: #f1f2f4; color: #6b7280; }
        .kiosk-child.is-in .kiosk-state { background: #e3f4ec; color: #136c45; }
        .kiosk-actions {
            position: sticky;
            bottom: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem calc(0.75rem + env(safe-area-inset-bottom));
            background: #fff;
            border-top: 1px solid #e5e7eb;
        }
        .kiosk-selection { flex: 1; min-width: 0; font-weight: 600; }
        .kiosk-actions .btn { min-width: 9rem; min-height: 3.25rem; font-size: 1.1rem; font-weight: 700; border-radius: 12px; }
        .kiosk-leave { background: #c46a12; border-color: #c46a12; color: #fff; }
        .kiosk-leave:hover, .kiosk-leave:focus { background: #a95a0f; border-color: #a95a0f; color: #fff; }
        .kiosk-toast {
            position: fixed;
            left: 50%;
            bottom: 6rem;
            transform: translateX(-50%);
            z-index: 20;
            max-width: calc(100% - 2rem);
            padding: 0.75rem 1.1rem;
            border-radius: 12px;
            background: #1f2a37;
            color: #fff;
            font-weight: 600;
            box-shadow: 0 10px 30px rgba(0, 0, 0, .2);
        }
        .kiosk-empty { padding: 3rem 1rem; text-align: center; color: var(--nursery-muted); }
        @media (max-width: 575.98px) {
            .kiosk-grid { grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 0.6rem; padding: 0.75rem; }
            .kiosk-photo { width: 72px; height: 72px; font-size: 1.7rem; }
            .kiosk-actions { flex-wrap: wrap; }
            .kiosk-selection { flex-basis: 100%; }
            .kiosk-actions .btn { flex: 1; min-width: 0; }
            .kiosk-clock, .kiosk-counts { display: none; }
        }
    </style>
</head>
<body class="kiosk-body">
    <header class="kiosk-bar">
        <div>
            <h1 class="kiosk-title">{{ $room->name }}</h1>
            <div class="kiosk-sub">{{ $nursery->name }} &middot; {{ __('Tap a child, then Arrive or Leave') }}</div>
        </div>
        <div class="kiosk-counts" aria-live="polite">
            <span class="is-in"><span data-kiosk-in-count>0</span> {{ __('in') }}</span>
            <span><span data-kiosk-out-count>0</span> {{ __('not in') }}</span>
        </div>
        <div class="kiosk-clock" data-kiosk-clock aria-hidden="true"></div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-kiosk-fullscreen>
            <i class="fa-solid fa-expand me-1" aria-hidden="true"></i>{{ __('Full screen') }}
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-kiosk-exit>
            {{ __('Exit') }}
        </button>
    </header>

    <main class="kiosk-main">
        @if ($children->isEmpty())
            <p class="kiosk-empty">{{ __('No children in this room yet.') }}</p>
        @else
            <div class="kiosk-grid" role="list">
                @foreach ($children as $child)
                    @php
                        $photo = $child->photoUrl();
                    @endphp
                    <button type="button" class="kiosk-child" role="listitem" aria-pressed="false"
                        data-kiosk-child="{{ $child->id }}" data-name="{{ $child->name }}">
                        @if ($photo)
                            <img class="kiosk-photo" src="{{ $photo }}" alt="">
                        @else
                            <span class="kiosk-photo" aria-hidden="true">{{ $child->initials }}</span>
                        @endif
                        <span class="kiosk-name">{{ $child->name }}</span>
                        <span class="kiosk-state" data-kiosk-state></span>
                    </button>
                @endforeach
            </div>
        @endif
    </main>

    <footer class="kiosk-actions">
        <div class="kiosk-selection" data-kiosk-selection aria-live="polite">{{ __('Choose a child') }}</div>
        <button type="button" class="btn btn-success" data-kiosk-action="sign_in" disabled>
            <i class="fa-solid fa-right-to-bracket me-1" aria-hidden="true"></i>{{ __('Arrive') }}
        </button>
        <button type="button" class="btn kiosk-leave" data-kiosk-action="sign_out" disabled>
            <i class="fa-solid fa-right-from-bracket me-1" aria-hidden="true"></i>{{ __('Leave') }}
        </button>
    </footer>

    <div class="kiosk-toast d-none" data-kiosk-toast role="status" aria-live="polite"></div>

    <script>
        (() => {
            const config = {
                storeUrl: @json(route('signs.store')),
                statusUrl: @json(route('kiosk.status', $room)),
                exitUrl: @json(route('home')),
                roomId: @json($room->id),
                timezone: @json($timezone),
                csrf: document.querySelector('meta[name="csrf-token"]').content,
                labels: {
                    in: @json(__('In')),
                    out: @json(__('Not in')),
                    choose: @json(__('Choose a child')),
                    arriving: @json(__('Arriving')),
                    leaving: @json(__('Leaving')),
                    error: @json(__('Could not save. Please try again.')),
                    exit: @json(__('Leave kiosk mode?')),
                },
            };
            let signedIn = new Set(@json($signedInIds));
            let selected = null;
            let busy = false;

            const cards = [...document.querySelectorAll('[data-kiosk-child]')];
            const selection = document.querySelector('[data-kiosk-selection]');
            const arrive = document.querySelector('[data-kiosk-action="sign_in"]');
            const leave = document.querySelector('[data-kiosk-action="sign_out"]');
            const toast = document.querySelector('[data-kiosk-toast]');
            let toastTimer = null;

            // Date and time in the nursery's timezone, the same clock the dashboard uses.
            const nurseryNow = () => {
                const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
                    timeZone: config.timezone, year: 'numeric', month: '2-digit', day: '2-digit',
                    hour: '2-digit', minute: '2-digit', hour12: false,
                }).formatToParts(new Date()).map((p) => [p.type, p.value]));
                const hour = parts.hour === '24' ? '00' : parts.hour;
                return { date: `${parts.year}-${parts.month}-${parts.day}`, time: `${hour}:${parts.minute}` };
            };

            const showToast = (text) => {
                toast.textContent = text;
                toast.classList.remove('d-none');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => toast.classList.add('d-none'), 4000);
            };

            const render = () => {
                let inCount = 0;
                cards.forEach((card) => {
                    const id = Number(card.dataset.kioskChild);
                    const isIn = signedIn.has(id);
                    if (isIn) inCount++;
                    card.classList.toggle('is-in', isIn);
                    card.querySelector('[data-kiosk-state]').textContent = isIn ? config.labels.in : config.labels.out;
                    const isSelected = selected === id;
                    card.classList.toggle('is-selected', isSelected);
                    card.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                });
                document.querySelector('[data-kiosk-in-count]').textContent = inCount;
                document.querySelector('[data-kiosk-out-count]').textContent = cards.length - inCount;

                const card = cards.find((c) => Number(c.dataset.kioskChild) === selected);
                if (!card) {
                    selection.textContent = config.labels.choose;
                    arrive.disabled = true;
                    leave.disabled = true;
                    return;
                }
                const isIn = signedIn.has(selected);
                selection.textContent = `${isIn ? config.labels.leaving : config.labels.arriving}: ${card.dataset.name}`;
                // Arrive only for children who are not in yet, Leave only for children who are in.
                arrive.disabled = busy || isIn;
                leave.disabled = busy || !isIn;
            };

            cards.forEach((card) => card.addEventListener('click', () => {
                const id = Number(card.dataset.kioskChild);
                selected = selected === id ? null : id;
                render();
            }));

            const save = async (kind) => {
                if (busy || selected === null) return;
                const card = cards.find((c) => Number(c.dataset.kioskChild) === selected);
                const now = nurseryNow();
                const body = new FormData();
                body.append('room_id', config.roomId);
                body.append('sign_type', kind);
                body.append('sign_children[]', selected);
                body.append('sign_date', now.date);
                body.append('sign_time', now.time);
                body.append('sign_note', `${card.dataset.name}: ${kind === 'sign_out' ? 'Sign Out' : 'Sign In'}`);

                busy = true;
                render();
                try {
                    const response = await fetch(config.storeUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body,
                        credentials: 'same-origin',
                    });
                    if (!response.ok) throw new Error(String(response.status));
                    const data = await response.json().catch(() => ({}));
                    if (kind === 'sign_in') signedIn.add(selected); else signedIn.delete(selected);
                    showToast(data.summary || `${card.dataset.name}: ${kind === 'sign_out' ? 'Sign Out' : 'Sign In'}`);
                    selected = null;
                } catch (error) {
                    if (error.message === '419' || error.message === '401') {
                        window.location.reload();
                        return;
                    }
                    showToast(config.labels.error);
                } finally {
                    busy = false;
                    render();
                }
            };
            arrive.addEventListener('click', () => save('sign_in'));
            leave.addEventListener('click', () => save('sign_out'));

            // Keep in step with sign-ins made on the dashboard or another tablet.
            const refresh = async () => {
                if (busy) return;
                try {
                    const response = await fetch(config.statusUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                    if (response.status === 401 || response.status === 419) { window.location.reload(); return; }
                    if (!response.ok) return;
                    const data = await response.json();
                    signedIn = new Set((data.signed_in_child_ids || []).map(Number));
                    render();
                } catch (error) { /* offline for a moment: try again next time */ }
            };
            setInterval(refresh, 30000);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });

            const clock = document.querySelector('[data-kiosk-clock]');
            const tick = () => {
                clock.textContent = new Intl.DateTimeFormat('en-GB', { timeZone: config.timezone, hour: '2-digit', minute: '2-digit' }).format(new Date());
            };
            tick();
            setInterval(tick, 15000);

            document.querySelector('[data-kiosk-fullscreen]').addEventListener('click', () => {
                const root = document.documentElement;
                if (document.fullscreenElement) document.exitFullscreen?.();
                else root.requestFullscreen?.().catch(() => {});
            });
            document.querySelector('[data-kiosk-exit]').addEventListener('click', () => {
                if (window.confirm(config.labels.exit)) {
                    document.fullscreenElement && document.exitFullscreen?.();
                    window.location.href = config.exitUrl;
                }
            });

            render();
        })();
    </script>
</body>
</html>
