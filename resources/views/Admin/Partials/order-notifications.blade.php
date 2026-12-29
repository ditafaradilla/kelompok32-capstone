<!-- Toast Notifikasi Pesanan Baru Admin -->
<div id="admin-order-toast-container" class="fixed top-24 right-6 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none"></div>

<script>
(function () {
    const endpoint = @json(route('admin.pesanan.notifikasi'));
    const pollIntervalMs = 30000;
    const knownIds = new Set(@json($pendingOrderIds ?? []));
    let lastCount = Number(@json($pendingOrdersCount ?? 0));
    let timerId = null;

    function updateBadge(count) {
        const badge = document.getElementById('sidebar-pesanan-badge');
        if (badge) {
            if (count > 0) {
                badge.textContent = String(count);
                badge.classList.remove('hidden');
                badge.classList.add('inline-flex');
            } else {
                badge.textContent = '';
                badge.classList.remove('inline-flex');
                badge.classList.add('hidden');
            }
        }

        const headerDot = document.getElementById('header-pesanan-dot');
        if (headerDot) {
            if (count > 0) {
                headerDot.classList.remove('hidden');
            } else {
                headerDot.classList.add('hidden');
            }
        }

        const dashboardKpi = document.getElementById('dashboard-pending-orders-kpi');
        if (dashboardKpi) dashboardKpi.textContent = count;

        const dashboardCount = document.getElementById('dashboard-pending-orders-count');
        if (dashboardCount) {
            dashboardCount.textContent = String(count);
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function showToast(order) {
        const container = document.getElementById('admin-order-toast-container');
        if (!container) return;

        const nomor = escapeHtml(order.nomor_pesanan);
        const nama = escapeHtml(order.nama_pelanggan || 'Pelanggan');
        const url = escapeHtml(order.url || '#');

        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto bg-surface-container-lowest border border-primary/30 shadow-lg rounded-2xl p-4 flex items-start gap-3 text-xs text-on-surface transition-all';
        toast.innerHTML = `
            <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-lg">notifications_active</span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-bold text-on-surface leading-snug">Ada pesanan baru #${nomor} dari ${nama}</p>
                <div class="mt-2 flex items-center gap-3">
                    <a href="${url}" class="font-bold text-primary hover:underline">Proses Sekarang &rarr;</a>
                </div>
            </div>
            <button type="button" aria-label="Tutup notifikasi" class="text-outline hover:text-on-surface shrink-0">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        `;

        const closeBtn = toast.querySelector('button');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => toast.remove());
        }

        container.appendChild(toast);

        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, 8000);
    }

    async function checkNotifications() {
        if (document.hidden) return;

        try {
            const response = await fetch(endpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) return;

            const data = await response.json();
            const count = Number(data.count ?? 0);
            const latest = Array.isArray(data.latest) ? data.latest : [];

            updateBadge(count);

            const newOrders = latest.filter(item => item && item.id && !knownIds.has(item.id));
            if (newOrders.length > 0 && count >= lastCount) {
                newOrders.forEach(showToast);
            }

            latest.forEach(item => {
                if (item && item.id) {
                    knownIds.add(item.id);
                }
            });
            lastCount = count;
        } catch (err) {
            // Abaikan error jaringan sementara saat polling
        }
    }

    function startPolling() {
        if (timerId !== null || document.hidden) return;
        timerId = setInterval(checkNotifications, pollIntervalMs);
    }

    function stopPolling() {
        if (timerId !== null) {
            clearInterval(timerId);
            timerId = null;
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopPolling();
        } else {
            checkNotifications();
            startPolling();
        }
    });

    startPolling();
})();
</script>

