{{-- Section 6: the most-used actions in a bar at the bottom of the screen on tablets. --}}
<nav class="nf-tablet-bar" aria-label="{{ __('Quick actions') }}" data-tablet-bar>
    <button type="button" data-tablet-bar-click="[data-sign-in-trigger]">
        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i><span>{{ __('Arrive') }}</span>
    </button>
    <button type="button" data-tablet-bar-click="[data-sign-out-trigger]">
        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>{{ __('Leave') }}</span>
    </button>
    <button type="button" data-tablet-bar-log>
        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span>{{ __('Log') }}</span>
    </button>
    <button type="button" data-tablet-bar-click='[data-qa-group="photo"]'>
        <i class="fa-solid fa-camera" aria-hidden="true"></i><span>{{ __('Photo') }}</span>
    </button>
    <button type="button" data-tablet-bar-click='[data-qa-group="message"]'>
        <i class="fa-regular fa-comment-dots" aria-hidden="true"></i><span>{{ __('Message') }}</span>
    </button>
</nav>
<div class="modal fade" id="tabletLogModal" tabindex="-1" aria-labelledby="tabletLogModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tabletLogModalTitle">{{ __('Quick actions') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="nf-child-more-grid" data-tablet-log-groups></div>
            </div>
        </div>
    </div>
</div>
<script>
    (() => {
        const bar = document.querySelector('[data-tablet-bar]');
        if (!bar) return;
        // Hide a bar button when its action is switched off for this room.
        bar.querySelectorAll('[data-tablet-bar-click]').forEach((button) => {
            const target = () => document.querySelector(button.dataset.tabletBarClick);
            if (!target()) {
                button.hidden = true;
                return;
            }
            button.addEventListener('click', () => target()?.click());
        });
        // "Log" opens the 9 quick action groups in a popup: at tablet and laptop widths the
        // Quick actions panel on the page is hidden, so scrolling to it showed nothing.
        const logModalElement = document.getElementById('tabletLogModal');
        const logGrid = logModalElement?.querySelector('[data-tablet-log-groups]');
        bar.querySelector('[data-tablet-bar-log]')?.addEventListener('click', () => {
            const groups = [...document.querySelectorAll('.home-action-rail [data-qa-group]')];
            if (!logModalElement || !logGrid || !window.bootstrap || !groups.length) return;

            logGrid.innerHTML = '';
            groups.forEach((group) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'nf-child-more-action';
                item.innerHTML = `<span class="nf-child-more-action-icon">${group.querySelector('.home-action-icon')?.innerHTML || ''}</span>`;
                const label = document.createElement('span');
                label.textContent = group.querySelector('.home-action-label')?.textContent?.trim() || group.title || '';
                item.appendChild(label);
                // Close this popup first, then open the group's form as the rail button does.
                item.addEventListener('click', () => {
                    logModalElement.addEventListener('hidden.bs.modal', () => group.click(), { once: true });
                    window.bootstrap.Modal.getOrCreateInstance(logModalElement).hide();
                });
                logGrid.appendChild(item);
            });
            window.bootstrap.Modal.getOrCreateInstance(logModalElement).show();
        });
    })();
</script>
