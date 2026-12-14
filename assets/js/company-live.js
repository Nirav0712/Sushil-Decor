/**
 * Sushil Decor - Partner Company Scoped Live Notification, Lead Stream & Server-Synced 60-Min SLA Timer
 */
(function () {
    'use strict';

    const cfg = window.SD_COMPANY_LIVE || {};
    const apiUrl = cfg.apiUrl;
    const baseUrl = (cfg.baseUrl || '/').replace(/\/+$/, '') + '/';
    const csrfToken = cfg.csrfToken || '';
    const serverSkewMs = cfg.serverNowUnix ? ((Number(cfg.serverNowUnix) * 1000) - Date.now()) : 0;

    const badgeEl = document.getElementById('companyNotifBadge');
    const listEl = document.getElementById('companyNotifDropdownList');
    const markAllBtn = document.getElementById('companyMarkAllReadBtn');
    const toastWrap = document.getElementById('companyLiveToastContainer');

    let lastNotifId = Number(cfg.initialLatestNotifId || 0);
    let lastAssignId = Number(cfg.initialLatestAssignId || 0);
    let lastAssignCount = Number(cfg.initialAssignCount || 0);

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    // Server-synchronized 60-minute SLA countdown renderer (UI indicator only; server enforces real expiration)
    function updateSlaCountdowns() {
        const syncedNowSec = Math.floor((Date.now() + serverSkewMs) / 1000);
        document.querySelectorAll('[data-sla-expires-ts]').forEach((el) => {
            const expTs = Number(el.dataset.slaExpiresTs || 0);
            if (!expTs) return;
            const remaining = expTs - syncedNowSec;
            const card = el.closest('.sd-lead-card');
            const acceptBtn = card ? card.querySelector('.sd-accept-btn') : null;

            if (remaining <= 0) {
                el.textContent = 'Expired';
                el.className = 'sd-pill sd-pill-danger';
                if (acceptBtn) {
                    acceptBtn.disabled = true;
                    acceptBtn.textContent = 'SLA Expired';
                }
                return;
            }

            const mins = Math.floor(remaining / 60);
            const secs = remaining % 60;
            el.textContent = `${mins}m ${String(secs).padStart(2, '0')}s remaining`;
            if (remaining <= 600) {
                el.className = 'sd-pill sd-pill-danger';
            } else {
                el.className = 'sd-pill sd-pill-warning';
            }
        });
    }

    updateSlaCountdowns();
    setInterval(updateSlaCountdowns, 1000);

    if (!apiUrl) return;

    function showToast(notif) {
        if (!toastWrap || !window.bootstrap) return;
        const el = document.createElement('div');
        el.className = 'toast align-items-center border-0 shadow-lg bg-white';
        el.setAttribute('role', 'alert');
        el.innerHTML = `
            <div class="d-flex p-3 align-items-start gap-2">
                <div class="flex-grow-1">
                    <div class="small fw-bold text-dark">${esc(notif.title)}</div>
                    <div class="small text-muted">${esc(notif.message)}</div>
                    ${notif.link_url ? `<a href="${esc(baseUrl + notif.link_url.replace(/^\/+/, ''))}" class="small fw-semibold text-decoration-none d-inline-block mt-1">View Lead &rarr;</a>` : ''}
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
            listEl.innerHTML = '<div class="p-3 text-center small text-muted">No notifications yet.</div>';
            return;
        }

        listEl.innerHTML = items.map((n) => {
            const unreadCls = Number(n.is_read) === 0 ? 'bg-light' : 'bg-white';
            const target = n.link_url ? (baseUrl + String(n.link_url).replace(/^\/+/, '')) : (baseUrl + 'company/notifications.php');
            return `
                <a href="${esc(target)}"
                   class="dropdown-item px-3 py-2 border-bottom text-wrap sd-company-notif-item ${unreadCls}"
                   data-notif-id="${Number(n.id)}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold text-dark">${esc(n.title)}</span>
                        ${Number(n.is_read) === 0 ? '<span class="badge rounded-pill bg-warning text-dark" style="font-size:0.62rem;">New</span>' : ''}
                    </div>
                    <div class="small text-muted" style="font-size:0.78rem;">${esc(n.message)}</div>
                    <div class="text-muted mt-1" style="font-size:0.7rem;">${esc(n.created_at || '')}</div>
                </a>
            `;
        }).join('');

        listEl.querySelectorAll('.sd-company-notif-item').forEach((link) => {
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

    async function refreshLiveCompanyLeads() {
        const container = document.getElementById('liveCompanyLeadsContainer');
        if (!container) return;
        try {
            const resp = await fetch(window.location.href, { headers: { 'X-Requested-With': 'fetch' } });
            if (!resp.ok) return;
            const html = await resp.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('liveCompanyLeadsContainer');
            if (fresh) {
                container.innerHTML = fresh.innerHTML;
                if (window.lucide) window.lucide.createIcons();
                updateSlaCountdowns();
            }
        } catch (err) {
            console.error('Company live leads refresh error:', err);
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

            const newAssignId = Number(data.latest_assignment_id || 0);
            const newAssignCount = Number(data.assignments_count || 0);
            if (newAssignId !== lastAssignId || newAssignCount !== lastAssignCount) {
                lastAssignId = newAssignId;
                lastAssignCount = newAssignCount;
                await refreshLiveCompanyLeads();
            }
        } catch (_) {}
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
