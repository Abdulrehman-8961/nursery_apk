{{--
    Photos that cannot be loaded (the file is gone, or the page was open so long its links expired).
    A broken photo becomes a plain "Photo unavailable" tile, and the Lightbox popup, which has no
    error handling of its own and would show its spinner forever, closes instead.
    Goes in <head>, so it is listening before the first photo can fail.
--}}
<script data-photo-guard>
    (() => {
        const label = @json(__('Photo unavailable'));

        const markMissing = (link) => {
            const title = link.querySelector('img')?.alt;
            const tile = document.createElement('span');
            tile.className = 'photo-missing';
            tile.setAttribute('role', 'img');
            tile.setAttribute('aria-label', title ? `${label}: ${title}` : label);
            const icon = document.createElement('i');
            icon.className = 'fa-regular fa-image';
            const text = document.createElement('span');
            text.textContent = label;
            tile.append(icon, text);
            link.replaceWith(tile);
        };

        // Image errors do not bubble, so listen while they travel down.
        document.addEventListener('error', (event) => {
            const link = event.target instanceof HTMLImageElement && event.target.closest('a[data-lightbox]');
            if (link) markMissing(link);
        }, true);

        // The popup can still reach a photo whose tile has not loaded yet (next / previous).
        document.addEventListener('DOMContentLoaded', () => {
            const popup = window.lightbox;
            if (!popup) return;

            let current = 0;
            const { changeImage, end } = popup;
            popup.changeImage = function (index) {
                const request = ++current;
                const url = this.album[index].link;
                const probe = new Image();
                probe.onerror = () => {
                    document.querySelectorAll('a[data-lightbox]').forEach((link) => {
                        if (link.getAttribute('href') === url) markMissing(link);
                    });
                    if (request === current) this.end();
                };
                probe.src = url;
                return changeImage.call(this, index);
            };
            popup.end = function () {
                current++;
                return end.call(this);
            };
        });
    })();
</script>
