import { showToast } from './toast';

/**
 * Polling status pesanan untuk customer.
 *
 * Cara pakai (di blade):
 *   <div id="customer-polling"
 *        data-url="{{ route('customer.polling') }}"
 *        data-interval="10000"
 *        data-auto-refresh="on"></div>
 *
 * Kartu pesanan aktif wajib punya:
 *   data-order-id, data-order-status, data-order-active="1"
 */
export function initCustomerPolling() {
    const el = document.getElementById('customer-polling');
    if (!el) return;

    const url = el.dataset.url;
    const interval = parseInt(el.dataset.interval || '10000', 10);
    const autoRefresh = el.dataset.autoRefresh === 'on';

    /** @type {Map<string, string>} id pesanan aktif -> status terakhir */
    const statuses = new Map();
    document.querySelectorAll('[data-order-active="1"]').forEach((node) => {
        if (node.dataset.orderId) {
            statuses.set(String(node.dataset.orderId), node.dataset.orderStatus || '');
        }
    });

    let initialised = false;
    let stopped = false;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[char]));
    }

    async function poll() {
        if (stopped) return;

        try {
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const data = await res.json();
            const terbaru = new Map(
                (data.aktif || []).map((order) => [String(order.id), order])
            );

            // Polling pertama: sinkronkan tanpa memunculkan toast.
            if (!initialised) {
                terbaru.forEach((order, id) => statuses.set(id, order.status));
                initialised = true;
                return;
            }

            let perluRefresh = false;

            terbaru.forEach((order, id) => {
                const sebelumnya = statuses.get(id);

                if (sebelumnya !== undefined && sebelumnya !== order.status) {
                    const siap = order.status === 'Siap Diambil';
                    const nomorPesanan = escapeHtml(order.nomor_pesanan);
                    const statusPesanan = escapeHtml(order.status);

                    showToast(
                        `<b>${nomorPesanan}</b> sekarang <b>${statusPesanan}</b>.`,
                        {
                            type: siap ? 'success' : 'info',
                            title: siap ? '✅ Pesanan siap diambil!' : 'Status pesanan diperbarui',
                            duration: 9000,
                            onClick: () => { window.location.reload(); },
                        }
                    );

                    perluRefresh = true;
                }

                statuses.set(id, order.status);
            });

            // Pesanan aktif yang hilang dari respons = sudah selesai/dibatalkan.
            for (const id of Array.from(statuses.keys())) {
                if (!terbaru.has(id)) {
                    statuses.delete(id);
                    perluRefresh = true;
                }
            }

            if (perluRefresh && autoRefresh && !document.hidden) {
                setTimeout(() => {
                    if (!document.hidden) window.location.reload();
                }, 2200);
            }
        } catch (err) {
            // Jaringan putus sesaat bukan error fatal; coba lagi di interval berikutnya.
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) poll();
    });

    setTimeout(poll, 2500);
    setInterval(() => {
        if (!document.hidden) poll();
    }, interval);
}
