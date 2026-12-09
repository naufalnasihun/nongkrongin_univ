/**
 * Chat per pesanan (customer <-> kasir).
 *
 * Panel statis (kasir):
 *   <div data-chat-panel data-chat-url="..." data-chat-store="...">
 *     <div data-chat-messages></div>
 *     <form data-chat-form> @csrf <input data-chat-input> </form>
 *   </div>
 *
 * Modal (customer):
 *   <button data-chat-open data-chat-url="..." data-chat-store="..." data-chat-order="NRG-...">
 */

const panels = new WeakMap();

export function initOrderChat() {
    document.querySelectorAll('[data-chat-panel]').forEach((panel) => {
        if (!panel.dataset.chatUrl) return;
        const api = getChatPanel(panel);
        api.load(true);
        api.start();
    });

    initChatModal();
}

function getChatPanel(panel) {
    if (panels.has(panel)) return panels.get(panel);

    const list = panel.querySelector('[data-chat-messages]');
    const form = panel.querySelector('[data-chat-form]');
    const input = panel.querySelector('[data-chat-input]');

    let url = panel.dataset.chatUrl || '';
    let store = panel.dataset.chatStore || url;
    let timer = null;
    let loading = false;

    const token = () => form?.querySelector('input[name="_token"]')?.value || '';

    function scrollBottom() {
        if (list) list.scrollTop = list.scrollHeight;
    }

    function render(messages) {
        if (!list) return;

        if (!messages.length) {
            const empty = document.createElement('div');
            empty.className = 'chat-empty';
            empty.textContent = 'Belum ada pesan. Mulai komunikasi terkait pesanan ini.';
            list.replaceChildren(empty);
            return;
        }

        const frag = document.createDocumentFragment();

        messages.forEach((m) => {
            const row = document.createElement('div');
            row.className = 'chat-row' + (m.milik_saya ? ' is-mine' : '');

            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble' + (m.milik_saya ? ' is-mine' : '');

            const meta = document.createElement('div');
            meta.className = 'chat-meta';
            meta.textContent = `${m.nama} · ${m.waktu}`;

            const text = document.createElement('p');
            text.className = 'chat-text';
            text.textContent = m.pesan;

            bubble.append(meta, text);
            row.append(bubble);
            frag.append(row);
        });

        list.replaceChildren(frag);
    }

    async function load(scroll = false) {
        if (!url || loading) return;
        loading = true;

        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!res.ok) return;

            const data = await res.json();
            render(data.messages || []);
            if (scroll) scrollBottom();
        } catch (err) {
            // Jaringan putus sesaat; coba lagi pada polling berikutnya.
        } finally {
            loading = false;
        }
    }

    async function send(event) {
        event.preventDefault();

        const text = (input?.value || '').trim();
        if (!text) return;

        input.disabled = true;

        try {
            const res = await fetch(store, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                credentials: 'same-origin',
                body: new URLSearchParams({ _token: token(), pesan: text }),
            });

            if (res.ok) {
                input.value = '';
                await load(true);
                return;
            }

            const data = await res.json().catch(() => null);
            const pesan = data?.message || (data?.errors?.pesan?.[0]) || 'Gagal mengirim pesan.';
            window.Nongkrongin?.showToast?.(pesan, { type: 'error', duration: 4000 });
        } catch (err) {
            window.Nongkrongin?.showToast?.('Tidak bisa mengirim pesan. Cek koneksi.', {
                type: 'error',
                duration: 4000,
            });
        } finally {
            input.disabled = false;
            input.focus();
        }
    }

    form?.addEventListener('submit', send);

    const api = {
        setEndpoint(newUrl, newStore) {
            url = newUrl || '';
            store = newStore || newUrl || '';
            if (list) list.replaceChildren();
        },
        load,
        scrollBottom,
        start() {
            if (timer) return;
            timer = setInterval(() => {
                if (panel.offsetParent !== null) load();
            }, 5000);
        },
        stop() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        },
    };

    panels.set(panel, api);

    return api;
}

function initChatModal() {
    const modal = document.getElementById('chatModal');
    if (!modal) return;

    const panel = modal.querySelector('[data-chat-panel]');
    const title = modal.querySelector('[data-chat-title]');
    const closeButtons = modal.querySelectorAll('[data-chat-close]');

    if (!panel) return;

    const api = getChatPanel(panel);

    const close = () => {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
        api.stop();
    };

    document.querySelectorAll('[data-chat-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            api.setEndpoint(btn.dataset.chatUrl, btn.dataset.chatStore);
            if (title) title.textContent = btn.dataset.chatOrder || 'Chat Pesanan';
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            api.load(true);
            api.start();
        });
    });

    closeButtons.forEach((btn) => btn.addEventListener('click', close));

    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });
}
