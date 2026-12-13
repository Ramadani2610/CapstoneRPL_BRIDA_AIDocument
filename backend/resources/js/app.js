/**
 * SIGAP Inovasi — UI shell interactions (sidebar drawer, native <dialog>, popovers).
 */

function openSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openIcon = document.getElementById('menuOpenIcon');
    const closeIcon = document.getElementById('menuCloseIcon');

    if (sidebar) sidebar.classList.remove('-translate-x-full');
    if (overlay) overlay.classList.remove('hidden');
    if (openIcon) openIcon.classList.add('hidden');
    if (closeIcon) closeIcon.classList.remove('hidden');
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openIcon = document.getElementById('menuOpenIcon');
    const closeIcon = document.getElementById('menuCloseIcon');

    if (sidebar) sidebar.classList.add('-translate-x-full');
    if (overlay) overlay.classList.add('hidden');
    if (openIcon) openIcon.classList.remove('hidden');
    if (closeIcon) closeIcon.classList.add('hidden');
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    if (sidebar.classList.contains('-translate-x-full')) {
        openSidebar();
    } else {
        closeSidebar();
    }
}

function openNativeDialog(id) {
    const dialog = document.getElementById(id);
    if (!dialog) return;
    if (typeof dialog.showModal === 'function') {
        if (!dialog.open) dialog.showModal();
    } else {
        dialog.classList.remove('hidden');
        dialog.classList.add('flex');
    }
}

function closeNativeDialog(id) {
    const dialog = document.getElementById(id);
    if (!dialog) return;
    if (typeof dialog.close === 'function') {
        if (dialog.open) dialog.close();
    } else {
        dialog.classList.add('hidden');
        dialog.classList.remove('flex');
    }
}

function initDialogLightDismissFallback() {
    if ('closedBy' in HTMLDialogElement.prototype) {
        return;
    }

    const isOutside = (e, dialog) => {
        const rect = dialog.getBoundingClientRect();
        return e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom;
    };

    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = isOutside(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && isOutside(e, dialog) && dialog.open) {
                dialog.close();
            }
            pressedOutside = false;
        });
    });
}

// Keep global helpers available for legacy/progressive callers
window.toggleSidebar = toggleSidebar;
window.openSidebar = openSidebar;
window.closeSidebar = closeSidebar;
window.showLogoutModal = () => openNativeDialog('logoutModal');
window.hideLogoutModal = () => closeNativeDialog('logoutModal');

document.addEventListener('DOMContentLoaded', () => {
    initDialogLightDismissFallback();

    // Declarative dialog triggers
    document.addEventListener('click', (e) => {
        const openTrigger = e.target.closest('[data-dialog-open]');
        if (openTrigger) {
            openNativeDialog(openTrigger.getAttribute('data-dialog-open'));
            return;
        }

        const closeTrigger = e.target.closest('[data-dialog-close]');
        if (closeTrigger) {
            const targetId = closeTrigger.getAttribute('data-dialog-close');
            if (targetId) {
                closeNativeDialog(targetId);
            } else {
                const parentDialog = closeTrigger.closest('dialog');
                if (parentDialog?.open) parentDialog.close();
            }
            return;
        }

        if (e.target.closest('[data-sidebar-toggle]')) {
            toggleSidebar();
            return;
        }

        if (e.target.closest('[data-sidebar-close]')) {
            closeSidebar();
            return;
        }

        const notifBtn = e.target.closest('[data-notif-toggle]');
        const notifPanel = document.getElementById('topbarNotifPanel');
        if (notifBtn && notifPanel) {
            const willOpen = notifPanel.classList.contains('hidden');
            notifPanel.classList.toggle('hidden', !willOpen);
            notifBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }

        if (notifPanel && !notifPanel.classList.contains('hidden') && !e.target.closest('#topbarNotifPanel')) {
            notifPanel.classList.add('hidden');
            document.querySelector('[data-notif-toggle]')?.setAttribute('aria-expanded', 'false');
        }
    });

    // Close mobile sidebar on link click or Escape
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) closeSidebar();
            });
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const notifPanel = document.getElementById('topbarNotifPanel');
        if (notifPanel && !notifPanel.classList.contains('hidden')) {
            notifPanel.classList.add('hidden');
            document.querySelector('[data-notif-toggle]')?.setAttribute('aria-expanded', 'false');
        }
        if (window.innerWidth < 1024) {
            closeSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            const sb = document.getElementById('sidebar');
            const ov = document.getElementById('sidebarOverlay');
            if (sb) sb.classList.remove('-translate-x-full');
            if (ov) ov.classList.add('hidden');
        }
    });
});
