{{--
    Keeps an open conversation up to date (parent and nursery Messages pages).
    Every few seconds, while the tab is in view, it fetches only the message list from the
    data-live-chat address. The text being typed is not touched.
--}}
<script>
    (() => {
        const chat = document.querySelector('[data-live-chat]');
        if (!chat) return;

        const lastId = () => chat.querySelector('[data-last-id]')?.dataset.lastId || '';
        const scroller = () => chat.querySelector('[data-live-chat-scroll]');
        const toEnd = () => { const box = scroller(); if (box) box.scrollTop = box.scrollHeight; };
        toEnd();

        let busy = false;
        let timer = null;
        const stop = () => { window.clearInterval(timer); timer = null; };

        const refresh = async () => {
            if (busy || !timer || document.hidden) return;
            busy = true;
            try {
                const response = await fetch(chat.dataset.liveChat, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                // Signed out or no longer allowed: stop asking.
                if (response.redirected || [401, 403, 404].includes(response.status)) return stop();
                if (!response.ok) return;
                const html = await response.text();
                if (!timer) return;
                const before = lastId();
                const next = document.createElement('template');
                next.innerHTML = html;
                if ((next.content.querySelector('[data-last-id]')?.dataset.lastId || '') === before) return;

                // Follow new messages, unless the reader has scrolled up to older ones.
                const box = scroller();
                const top = box ? box.scrollTop : 0;
                const atEnd = !box || box.scrollHeight - box.scrollTop - box.clientHeight < 60;
                chat.replaceChildren(next.content);
                if (atEnd) toEnd(); else if (scroller()) scroller().scrollTop = top;
            } catch (error) {
                // No connection: try again next time.
            } finally {
                busy = false;
            }
        };

        timer = window.setInterval(refresh, 4000);
        document.addEventListener('visibilitychange', refresh);
        // While a message is being sent the page reloads anyway.
        chat.parentElement.querySelectorAll('form').forEach((form) => form.addEventListener('submit', stop));
    })();
</script>
