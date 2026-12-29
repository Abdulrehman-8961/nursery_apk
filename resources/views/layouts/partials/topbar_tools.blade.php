{{-- Top bar "+ New" menu and search (client document, section 4). The dashboard has its own search box. --}}
@php
    $newMenu = array_values(array_filter([
        ['label' => __('Add child'), 'url' => route('children.create'), 'icon' => 'fa-solid fa-child'],
        ['label' => __('Log accident'), 'url' => route('compliance.incidents.create'), 'icon' => 'fa-solid fa-kit-medical'],
        ['label' => __('Log nappy'), 'url' => route('home', ['log' => 'diaper']), 'icon' => 'fa-solid fa-baby'],
        ['label' => __('Log sleep'), 'url' => route('home', ['log' => 'sleep']), 'icon' => 'fa-solid fa-moon'],
        ['label' => __('Log meal'), 'url' => route('home', ['log' => 'solid']), 'icon' => 'fa-solid fa-utensils'],
        ($user->role ?? null) === 'nursery' ? ['label' => __('Add staff'), 'url' => route('staff.create'), 'icon' => 'fa-solid fa-id-badge'] : null,
    ]));
@endphp
<div class="topbar-tools d-flex align-items-center gap-2" data-topbar-tools>
    {{-- Search first, then "+ New" next to the profile (all pages). --}}
    @unless (request()->routeIs('home'))
        <form class="topbar-search position-relative d-none d-md-block" method="GET" action="{{ route('search') }}" role="search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input class="form-control form-control-sm" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                placeholder="{{ __('Search children, staff or records...') }}" autocomplete="off" aria-label="Search" data-global-search>
        </form>
        <a class="btn btn-outline-secondary btn-sm d-md-none" href="{{ route('search') }}" aria-label="Search" title="Search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        </a>
    @endunless
    <div class="dropdown">
        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('New') }}" data-new-menu>
            <i class="fa-solid fa-plus" aria-hidden="true"></i><span class="topbar-new-label">{{ __('New') }}</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            @foreach ($newMenu as $item)
                <li><a class="dropdown-item" href="{{ $item['url'] }}"><i class="{{ $item['icon'] }} me-2" aria-hidden="true"></i>{{ $item['label'] }}</a></li>
            @endforeach
        </ul>
    </div>
</div>
<script>
    // Live results under every top bar search box; Enter opens the full search page.
    document.addEventListener('DOMContentLoaded', () => {
        const searchUrl = @json(route('search'));
        const escape = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        document.querySelectorAll('[data-global-search]').forEach((input) => {
            const form = input.closest('form');
            if (!form) return;
            const box = document.createElement('div');
            box.className = 'global-search-results d-none';
            box.setAttribute('data-global-search-results', '');
            form.appendChild(box);
            let timer = null;
            let lastQuery = '';
            const hide = () => box.classList.add('d-none');
            input.addEventListener('input', () => {
                clearTimeout(timer);
                const q = input.value.trim();
                if (q.length < 2) { hide(); return; }
                timer = setTimeout(async () => {
                    lastQuery = q;
                    try {
                        const response = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                        if (!response.ok || q !== lastQuery) return;
                        const data = await response.json();
                        box.innerHTML = data.groups.length
                            ? data.groups.map((group) => `<div class="gs-heading">${escape(group.label)}</div>` + group.items.map((item) => `<a href="${escape(item.url)}"><span>${escape(item.title)}</span><small>${escape(item.detail)}</small></a>`).join('')).join('')
                            : `<div class="gs-empty">Nothing found for "${escape(q)}".</div>`;
                        box.classList.remove('d-none');
                    } catch (e) {
                        hide();
                    }
                }, 250);
            });
            input.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide(); });
            document.addEventListener('click', (e) => { if (!form.contains(e.target)) hide(); });
        });
    });
</script>
