                    <div class="nf-card nf-overview-card" data-dashboard-part="children-today">
                    <div class="nf-children-section-head">
                        <div class="nf-panel-header">
                            <div>
                                <h2 class="nf-card-title" data-children-room-title>Children ({{ $registeredChildrenCount }})</h2>
                            </div>
                        </div>

                        <div class="nf-children-toolbar">
                            <div class="nf-child-search">
                                <i class="fa-solid fa-search" aria-hidden="true"></i>
                                <input type="search" data-children-search placeholder="Search child..."
                                    aria-label="Search children">
                            </div>
                            <div class="nf-filter-pills" aria-label="Children filters">
                                <button type="button" class="nf-badge is-active" data-children-filter="all"
                                    aria-pressed="true">All {{ $registeredChildrenCount }}</button>
                                <button type="button" class="nf-badge" data-children-filter="present"
                                    aria-pressed="false">Present {{ $presentChildrenCount }}</button>
                                <button type="button" class="nf-badge is-warning" data-children-filter="absent"
                                    aria-pressed="false">Absent {{ $absentChildrenCount }}</button>
                                <button type="button" class="nf-children-view-toggle" data-children-view-toggle
                                    aria-label="Switch to list view" aria-pressed="false">
                                    <i class="fa-solid fa-list-ul"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="nf-children-grid">
                        @forelse ($overviewChildren as $child)
                            @php
                                $childInitial = strtoupper(substr($child->name ?? 'C', 0, 1));
                                $childPhoto = $child->photo_path
                                    ? asset('public/' . ltrim($child->photo_path, '/')) . '?v=' . optional($child->updated_at)->timestamp
                                    : null;
                                $childRoomName = optional($roomOptions->firstWhere('id', $child->room_id))->name ?? 'No room';
                                $childIsPresent = $presentChildIds->contains((int) $child->id);
                                $childIsSleeping = $sleepingChildIds->contains((int) $child->id);
                                $childStatusTone = $childIsPresent ? 'present' : 'absent';
                                $childActivity = $latestChildActivityById[(int) $child->id] ?? null;
                                $childAge = trim((string) ($child->age ?? ''));
                                if ($childAge === '' && $child->date_of_birth) {
                                    $ageDiff = $child->date_of_birth->diff($nurseryNow);
                                    $childAge = $ageDiff->y > 0
                                        ? $ageDiff->y . 'y ' . $ageDiff->m . 'm'
                                        : $ageDiff->m . 'm';
                                }
                            @endphp
                            <div class="nf-child-card"
                                data-child-id="{{ $child->id }}"
                                data-child-status="{{ $childIsPresent ? 'present' : 'absent' }}"
                                data-child-name="{{ $child->name }}"
                                data-child-age="{{ $childAge }}"
                                data-child-room="{{ $childRoomName }}"
                                data-child-photo="{{ $childPhoto ?? '' }}"
                                data-child-last-action="{{ $childActivity['label'] ?? ($childIsSleeping ? 'Sleep' : ($childIsPresent ? 'Checked in' : 'No update')) }}"
                                data-child-last-action-time="{{ optional($childActivity['time'] ?? null)->format('g:i A') ?: 'Today' }}"
                                data-child-search="{{ strtolower(trim(($child->name ?? '') . ' ' . $childRoomName . ' ' . $childAge)) }}"
                                role="button" tabindex="0" aria-label="Open actions for {{ $child->name }}">
                                <div class="nf-child-photo">
                                    <span class="nf-status-dot is-{{ $childStatusTone }}"></span>
                                    @if ($childPhoto)
                                        <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                    @else
                                        {{ $childInitial }}
                                    @endif
                                </div>
                                <div class="nf-child-body">
                                    <div class="nf-child-name">{{ $child->name }}</div>
                                    <div class="nf-child-meta">Age {{ $childAge ?: '—' }}</div>
                                    <div class="nf-child-status is-{{ $childIsPresent ? 'present' : 'absent' }}"
                                        data-child-status-label>{{ $childIsPresent ? 'Present' : 'Absent' }}</div>
                                    <div class="nf-last-action">
                                        <span>Last update</span>
                                        <strong>
                                            <i class="{{ $childActivity['icon'] ?? 'fa-regular fa-clock' }}"
                                                aria-hidden="true"></i>
                                            {{ $childActivity['label'] ?? ($childIsSleeping ? 'Sleep' : ($childIsPresent ? 'Checked in' : 'No update')) }}
                                        </strong>
                                        <small>{{ optional($childActivity['time'] ?? null)->format('g:i A') ?: 'Today' }}</small>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="nf-empty-state">No children available for this room.</div>
                        @endforelse
                        <div class="nf-empty-state nf-child-search-empty is-hidden" data-child-search-empty>
                            No children match this search.
                        </div>
                    </div>

                        <div class="nf-children-footer">
                            <a class="nf-children-view-all" href="{{ route('children.index') }}">
                                <span>View all children</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>

                    <button type="button" class="nf-children-prev" aria-label="Previous children">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </button>

                    <button type="button" class="nf-children-next" aria-label="Next children">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>

                        <div class="nf-children-dots" aria-hidden="true">
                            <span class="is-active"></span>
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
