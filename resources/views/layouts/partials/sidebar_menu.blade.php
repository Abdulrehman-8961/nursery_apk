@php
    // The nursery menu (client document, section 4): 12 entries, no "Overview" pages.
    // A section opens its main page directly; sections with more than one page open a short list.
    $role = $user->role ?? null;
    $isOwner = $role === 'nursery';
    $sidebarMenu = \App\Support\SidebarMenu::sections($isOwner, $role === 'staff');
@endphp

@foreach ($sidebarMenu as $entry)
    @php $entryActive = request()->routeIs(...$entry['active']); @endphp
    @if (empty($entry['links']))
        <a class="nav-link {{ $entryActive ? 'active' : '' }}" href="{{ route($entry['route']) }}"
            title="{{ __($entry['label']) }}" aria-label="{{ __($entry['label']) }}" data-nav-key="{{ $entry['key'] }}">
            <i class="{{ $entry['icon'] }} nav-icon" aria-hidden="true"></i>
            <span class="nav-label">{{ __($entry['label']) }}</span>
        </a>
    @else
        <div class="nav-group {{ $entryActive ? 'active' : 'is-collapsed' }}" data-nav-key="{{ $entry['key'] }}">
            <button type="button" class="nav-link nav-group-toggle {{ $entryActive ? 'active' : '' }}"
                title="{{ __($entry['label']) }}" aria-label="{{ __($entry['label']) }}"
                aria-expanded="{{ $entryActive ? 'true' : 'false' }}" data-nav-group-toggle>
                <i class="{{ $entry['icon'] }} nav-icon" aria-hidden="true"></i>
                <span class="nav-label">{{ __($entry['label']) }}</span>
                <span class="nav-caret" aria-hidden="true"><i class="fa-solid {{ $entryActive ? 'fa-caret-up' : 'fa-caret-down' }}"></i></span>
            </button>
            <div class="nav-sub">
                @foreach ($entry['links'] as $link)
                    <a class="nav-link nav-sub-link {{ request()->routeIs(...$link['active']) ? 'active' : '' }}"
                        href="{{ route($link['route']) }}" title="{{ __($link['label']) }}" aria-label="{{ __($link['label']) }}">
                        <span class="nav-label">{{ __($link['label']) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endforeach
