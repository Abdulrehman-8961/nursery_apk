@php
    $childPanelActions = [
        ['key' => 'solid', 'label' => 'Meal', 'icon' => 'fa-solid fa-utensils', 'tone' => 'orange', 'enabled' => 'solid'],
        ['key' => 'sleep', 'label' => 'Sleep', 'icon' => 'fa-solid fa-moon', 'tone' => 'purple', 'enabled' => 'sleep'],
        ['key' => 'diaper', 'label' => 'Nappy', 'icon' => 'fa-solid fa-baby', 'tone' => 'teal', 'enabled' => 'diaper'],
        ['key' => 'potty', 'label' => 'Toileting', 'icon' => 'fa-solid fa-toilet', 'tone' => 'teal', 'enabled' => 'potty'],
        ['key' => 'medicine', 'label' => 'Medication', 'icon' => 'fa-solid fa-capsules', 'tone' => 'red', 'enabled' => 'medicine'],
        ['key' => 'incident', 'label' => 'Incident', 'icon' => 'fa-solid fa-triangle-exclamation', 'tone' => 'red', 'enabled' => 'incident_report'],
        ['key' => 'behavior', 'label' => 'Behaviour', 'icon' => 'fa-solid fa-face-smile', 'tone' => 'purple', 'enabled' => 'behavior'],
        ['key' => 'nursing', 'label' => 'Nursing', 'icon' => 'fa-solid fa-heart-pulse', 'tone' => 'pink', 'enabled' => 'nursing'],
        ['key' => 'pumping', 'label' => 'Pumping', 'icon' => 'fa-solid fa-bottle-water', 'tone' => 'pink', 'enabled' => 'pumping'],
        ['key' => 'bath', 'label' => 'Bath', 'icon' => 'fa-solid fa-bath', 'tone' => 'teal', 'enabled' => 'bath'],
        ['key' => 'lesson', 'label' => 'Lesson', 'icon' => 'fa-solid fa-book-open', 'tone' => 'blue', 'enabled' => 'lesson'],
        ['key' => 'need', 'label' => 'Need', 'icon' => 'fa-solid fa-hand-holding-heart', 'tone' => 'orange', 'enabled' => 'need'],
    ];
@endphp

<div class="nf-child-panel-backdrop" data-child-panel-backdrop hidden></div>
<aside class="nf-child-slideout" data-child-slideout aria-hidden="true" hidden>
    <div class="nf-child-slideout-inner" role="dialog" aria-modal="true" aria-labelledby="childPanelTitle">
        <header class="nf-child-slideout-header">
            <div class="nf-child-panel-profile">
                <div class="nf-child-panel-photo" data-child-panel-photo aria-hidden="true">C</div>
                <div class="nf-child-panel-identity">
                    <span class="nf-child-panel-room" data-child-panel-room>{{ __('Child') }}</span>
                    <h2 id="childPanelTitle" data-child-panel-name>{{ __('Select a child') }}</h2>
                    <span class="nf-child-panel-meta" data-child-panel-meta></span>
                </div>
            </div>
            <span class="nf-child-panel-presence" data-child-panel-presence aria-live="polite"></span>
            <button type="button" class="nf-child-panel-close" data-child-panel-close aria-label="Close child panel">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <div class="nf-child-panel-tabs" role="tablist" aria-label="Child record views">
            <button type="button" class="nf-child-panel-tab is-active" role="tab" aria-selected="true"
                aria-controls="childPanelActions" data-child-panel-tab="actions">{{ __('Actions') }}</button>
            <button type="button" class="nf-child-panel-tab" role="tab" aria-selected="false"
                aria-controls="childPanelToday" data-child-panel-tab="today">{{ __('Today') }}</button>
            <button type="button" class="nf-child-panel-tab" role="tab" aria-selected="false"
                aria-controls="childPanelDetails" data-child-panel-tab="details">{{ __('Details') }}</button>
        </div>

        <div class="nf-child-panel-content">
            <section id="childPanelActions" class="nf-child-panel-tab-panel" role="tabpanel"
                data-child-panel-tab-panel="actions">
                <div class="nf-child-panel-section-heading">
                    <div>
                        <h3>{{ __('Record for') }} <span data-child-panel-heading-name>{{ __('this child') }}</span></h3>
                        <p>{{ __('Choose an action to add today\'s record.') }}</p>
                    </div>
                </div>
                <div class="nf-child-panel-actions" data-child-panel-actions>
                    @foreach ($childPanelActions as $action)
                        @if ($isFeedEnabled($action['enabled']))
                            <button type="button" class="nf-child-panel-action is-{{ $action['tone'] }}"
                                data-child-panel-action="{{ $action['key'] }}">
                                <span class="nf-child-panel-action-icon"><i class="{{ $action['icon'] }}" aria-hidden="true"></i></span>
                                <span>{{ $action['label'] }}</span>
                            </button>
                        @endif
                    @endforeach
                    <button type="button" class="nf-child-panel-action is-neutral" data-child-panel-action="more">
                        <span class="nf-child-panel-action-icon"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></span>
                        <span>{{ __('More') }}</span>
                    </button>
                </div>
            </section>

            <section id="childPanelToday" class="nf-child-panel-tab-panel" role="tabpanel"
                data-child-panel-tab-panel="today" hidden>
                <div class="nf-child-panel-section-heading">
                    <div>
                        <h3>{{ __('Today\'s records') }}</h3>
                        <p>{{ __('Latest updates for the selected child.') }}</p>
                    </div>
                </div>
                <div class="nf-child-panel-today-list" data-child-panel-today-list></div>
            </section>

            <section id="childPanelDetails" class="nf-child-panel-tab-panel" role="tabpanel"
                data-child-panel-tab-panel="details" hidden>
                <div class="nf-child-panel-section-heading">
                    <div>
                        <h3>{{ __('Child details') }}</h3>
                        <p>{{ __('Basic information for the selected child.') }}</p>
                    </div>
                </div>
                <dl class="nf-child-panel-details">
                    <div><dt>{{ __('Name') }}</dt><dd data-child-panel-detail="name">—</dd></div>
                    <div><dt>{{ __('Age') }}</dt><dd data-child-panel-detail="age">—</dd></div>
                    <div><dt>{{ __('Room') }}</dt><dd data-child-panel-detail="room">—</dd></div>
                    <div><dt>{{ __('Attendance') }}</dt><dd data-child-panel-detail="status">—</dd></div>
                    <div><dt>{{ __('Last update') }}</dt><dd data-child-panel-detail="last-update">—</dd></div>
                </dl>
            </section>
        </div>

        <p class="nf-child-panel-status" data-child-panel-status role="status" aria-live="polite"></p>
    </div>
</aside>
