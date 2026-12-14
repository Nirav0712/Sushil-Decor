/**
 * Sushil Decor - Super Admin Live Notification & Lead Stream Polling
 */
(function () {
    'use strict';

    const cfg = window.SD_ADMIN_LIVE || {};
    const apiUrl = cfg.apiUrl;
    const baseUrl = (cfg.baseUrl || '/').replace(/\/+$/, '') + '/';
    const csrfToken = cfg.csrfToken || '';
    if (!apiUrl) return;

    const badgeEl = document.getElementById('adminNotifBadge');
    const listEl = document.getElementById('adminNotifDropdownList');
    const markAllBtn = document.getElementById('adminMarkAllReadBtn');
    const toastWrap = document.getElementById('adminLiveToastContainer');

    let lastNotifId = Number(cfg.initialLatestNotifId || 0);
    let lastLeadId = Number(cfg.initialLatestLeadId || 0);
    let lastLeadCount = Number(cfg.initialLeadCount || 0);

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function showToast(notif) {
        if (!toastWrap || !window.bootstrap) return;
        const el = document.createElement('div');
        el.className = 'toast align-items-center border-0 shadow-lg bg-white';
        el.setAttribute('role', 'alert');
        el.innerHTML = `
            <div class="d-flex p-3 align-items-start gap-2">
                <div class="flex-grow-1">
                    <div class="small fw-bold text-espresso">${esc(notif.title)}</div>
                    <div class="small text-muted-ink">${esc(notif.message)}</div>
                    ${notif.link_url ? `<a href="${esc(baseUrl + notif.link_url.replace(/^\/+/, ''))}" class="small text-champagne fw-semibold text-decoration-none d-inline-block mt-1">Open Record &rarr;</a>` : ''}
                </div>
                <button type="button" class="btn-close ms-2" data-bs-dismiss="toast"></button>
            </div>
        `;
        toastWrap.appendChild(el);
        const toast = new window.bootstrap.Toast(el, { delay: 6500 });
        toast.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    }

    function renderNotifications(data) {
        if (badgeEl) {
            const count = Number(data.unread_count || 0);
            badgeEl.textContent = count > 99 ? '99+' : String(count);
            badgeEl.classList.toggle('d-none', count <= 0);
        }

        if (!listEl) return;
        const items = Array.isArray(data.notifications) ? data.notifications : [];
        if (items.length === 0) {
            listEl.innerHTML = '<div class="p-3 text-center small text-muted-ink">No notifications yet.</div>';
            return;
        }

        listEl.innerHTML = items.map((n) => {
            const unreadCls = Number(n.is_read) === 0 ? 'bg-sand bg-opacity-50' : 'bg-white';
            const target = n.link_url ? (baseUrl + String(n.link_url).replace(/^\/+/, '')) : (baseUrl + 'admin/notifications/index.php');
            return `
                <a href="${esc(target)}"
                   class="dropdown-item px-3 py-2 border-bottom sd-border-subtle text-wrap sd-admin-notif-item ${unreadCls}"
                   data-notif-id="${Number(n.id)}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-espresso">${esc(n.title)}</span>
                        ${Number(n.is_read) === 0 ? '<span class="badge rounded-pill bg-warning text-dark" style="font-size:0.62rem;">New</span>' : ''}
                    </div>
                    <div class="small text-muted-ink" style="font-size:0.78rem;">${esc(n.message)}</div>
                    <div class="text-muted-ink mt-1" style="font-size:0.7rem;">${esc(n.created_at || '')}</div>
                </a>
            `;
        }).join('');

        listEl.querySelectorAll('.sd-admin-notif-item').forEach((link) => {
            link.addEventListener('click', async (ev) => {
                const nid = Number(link.dataset.notifId || 0);
                if (nid > 0) {
                    ev.preventDefault();
                    try {
                        await fetch(apiUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                            body: JSON.stringify({ action: 'mark_read', id: nid })
                        });
                    } catch (_) {}
                    window.location.href = link.href;
                }
            });
        });
    }

    async function refreshLiveLeadsContainer() {
        const container = document.getElementById('liveLeadsContainer');
        if (!container) return;

        // Avoid clobbering active partner checkbox selections while admin is assigning a lead
        const hasCheckedBoxes = container.querySelector('input[type="checkbox"]:checked') !== null;
        if (hasCheckedBoxes) {
            let notice = document.getElementById('liveLeadPendingNotice');
            if (!notice) {
                notice = document.createElement('div');
                notice.id = 'liveLeadPendingNotice';
                notice.className = 'alert alert-warning small d-flex justify-content-between align-items-center mb-3';
                notice.innerHTML = '<span>A new lead arrived while you were selecting partners.</span><button type="button" class="btn btn-sm btn-dark">Refresh List</button>';
                notice.querySelector('button').addEventListener('click', () => window.location.reload());
                container.prepend(notice);
            }
            return;
        }

        try {
            const resp = await fetch(window.location.href, { headers: { 'X-Requested-With': 'fetch' } });
            if (!resp.ok) return;
            const html = await resp.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('liveLeadsContainer');
            if (fresh) {
                container.innerHTML = fresh.innerHTML;
                if (window.lucide) window.lucide.createIcons();
            }
        } catch (err) {
            console.error('Live leads refresh error:', err);
        }
    }

    async function poll() {
        try {
            const res = await fetch(apiUrl, { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok) return;

            renderNotifications(data);

            const latestId = Number(data.latest_id || 0);
            if (latestId > lastNotifId) {
                const freshItems = (data.notifications || []).filter((n) => Number(n.id) > lastNotifId && Number(n.is_read) === 0);
                freshItems.slice(0, 2).forEach(showToast);
                lastNotifId = latestId;
            }

            const newLeadId = Number(data.latest_lead_id || 0);
            const newLeadCount = Number(data.total_leads || 0);
            if (newLeadId !== lastLeadId || newLeadCount !== lastLeadCount) {
                lastLeadId = newLeadId;
                lastLeadCount = newLeadCount;
                await refreshLiveLeadsContainer();
            }
        } catch (err) {
            // Silent retry on next poll tick
        }
    }

    if (markAllBtn) {
        markAllBtn.addEventListener('click', async (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            const res = await fetch(apiUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
                body: JSON.stringify({ action: 'mark_all_read' })
            });
            const data = await res.json();
            if (data.ok) renderNotifications(data);
        });
    }

    poll();
    setInterval(poll, 5000);
})();

