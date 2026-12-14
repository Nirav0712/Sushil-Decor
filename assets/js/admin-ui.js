/**
 * Sushil Decor - Admin UI Shell Controls (Sidebar Toggle, Search Filter)
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'sd_admin_sidebar_collapsed';
    const desktopToggleBtn = document.getElementById('sidebarToggleBtn');

    if (localStorage.getItem(STORAGE_KEY) === '1' && window.innerWidth >= 992) {
        document.body.classList.add('sd-sidebar-collapsed');
    }

    if (desktopToggleBtn) {
        desktopToggleBtn.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                const drawerEl = document.getElementById('adminMobileSidebar');
                if (drawerEl && window.bootstrap) {
                    window.bootstrap.Offcanvas.getOrCreateInstance(drawerEl).toggle();
                }
                return;
            }
            document.body.classList.toggle('sd-sidebar-collapsed');
            localStorage.setItem(
                STORAGE_KEY,
                document.body.classList.contains('sd-sidebar-collapsed') ? '1' : '0'
            );
        });
    }

    // Live table row search filter helper for any [data-table-filter] input
    document.querySelectorAll('[data-table-filter]').forEach((input) => {
        const targetSelector = input.dataset.tableFilter;
        const tbody = targetSelector ? document.querySelector(targetSelector) : null;
        if (!tbody) return;

        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            tbody.querySelectorAll('tr').forEach((tr) => {
                const text = (tr.textContent || '').toLowerCase();
                tr.classList.toggle('d-none', term !== '' && !text.includes(term));
            });
        });
    });
})();

