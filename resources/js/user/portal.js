/* Shared helpers */

const announce = (message) => {
    const status = document.querySelector('[data-user-status]');

    if (status) {
        status.textContent = message;
    }
};

/* Mobile sidebar */

function setupNavigation() {
    const openButton = document.querySelector('[data-open-navigation]');
    const sidebar = document.querySelector('#user-sidebar');
    const backdrop = document.querySelector('.ts-user-sidebar-backdrop');
    const mobile = window.matchMedia('(max-width: 767px)');

    if (!openButton || !sidebar || !backdrop) {
        return;
    }

    const close = (restoreFocus = true) => {
        document.body.classList.remove('is-navigation-open');
        openButton.setAttribute('aria-expanded', 'false');
        backdrop.hidden = true;
        sidebar.inert = mobile.matches;

        if (restoreFocus) {
            openButton.focus();
        }
    };

    openButton.addEventListener('click', () => {
        document.body.classList.add('is-navigation-open');
        openButton.setAttribute('aria-expanded', 'true');
        backdrop.hidden = false;
        sidebar.inert = false;
        sidebar.querySelector('[data-close-navigation]').focus();
    });

    document.querySelectorAll('[data-close-navigation]').forEach((button) => {
        button.addEventListener('click', () => close());
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('is-navigation-open')) {
            close();
        }

        if (event.key === 'Tab' && document.body.classList.contains('is-navigation-open')) {
            const controls = [...sidebar.querySelectorAll('a, button')].filter((control) => control.getClientRects().length);
            const first = controls[0];
            const last = controls.at(-1);

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    mobile.addEventListener('change', () => close(false));
    close(false);
}

/* Compare calendar dates using the Manila business date supplied by Laravel. */

function matchesPeriod(date, period) {
    if (period === 'all') {
        return true;
    }

    const reference = new Date(`${document.body.dataset.previewDate}T12:00:00`);
    const value = new Date(`${date}T12:00:00`);
    const daysAgo = Math.round((reference - value) / 86400000);

    if (period === 'today') {
        return daysAgo === 0;
    }

    if (period === 'week') {
        return daysAgo >= 0 && daysAgo < 7;
    }

    return value.getMonth() === reference.getMonth() && value.getFullYear() === reference.getFullYear();
}

function matchesAssignmentPeriod(startDate, endDate, period) {
    if (period === 'all') {
        return true;
    }

    const reference = new Date(`${document.body.dataset.previewDate}T12:00:00`);
    const start = new Date(`${startDate}T12:00:00`);
    const end = new Date(`${endDate || startDate}T12:00:00`);

    if (period === 'today') {
        return start <= reference && end >= reference;
    }

    if (period === 'week') {
        const weekStart = new Date(reference);
        weekStart.setDate(weekStart.getDate() - 6);
        return start <= reference && end >= weekStart;
    }

    const monthStart = new Date(reference.getFullYear(), reference.getMonth(), 1, 12, 0, 0);
    const monthEnd = new Date(reference.getFullYear(), reference.getMonth() + 1, 0, 12, 0, 0);
    return start <= monthEnd && end >= monthStart;
}

function setupFilters() {
    const rows = [...document.querySelectorAll('[data-payment-row]')];
    const search = document.querySelector('[data-payment-search]');
    const emptyPayments = document.querySelector('[data-payment-empty]');
    let period = 'all';

    const filterPayments = () => {
        const query = (search?.value ?? '').trim().toLowerCase();

        rows.forEach((row) => {
            row.hidden = !matchesPeriod(row.dataset.date, period) || !row.textContent.toLowerCase().includes(query);
        });

        if (emptyPayments) {
            emptyPayments.hidden = !rows.length || rows.some((row) => !row.hidden);
        }

        announce(`${rows.filter((row) => !row.hidden).length} payments shown.`);
    };

    const filterAssignments = (selected, shouldAnnounce = true) => {
        const cards = [...document.querySelectorAll('[data-assignment-card]')];
        const empty = document.querySelector('[data-assignment-empty]');
        const previewDate = document.body.dataset.previewDate;
        const hasOpenAssignment = selected === 'today' && cards.some((card) => {
            const end = card.dataset.endDate || card.dataset.recordDate;
            const status = card.dataset.status || 'scheduled';
            return (status === 'active' || status === 'scheduled') && end >= previewDate;
        });

        cards.forEach((card) => {
            const start = card.dataset.startDate || card.dataset.recordDate;
            const end = card.dataset.endDate || start;
            const status = card.dataset.status || 'scheduled';
            const isOpen = status === 'active' || status === 'scheduled';

            if (selected === 'today') {
                card.hidden = isOpen
                    ? end < previewDate
                    : (hasOpenAssignment || !matchesAssignmentPeriod(start, end, 'today'));
                return;
            }

            card.hidden = !matchesAssignmentPeriod(start, end, selected);
        });

        const anyVisible = cards.some((card) => !card.hidden);
        if (empty) {
            empty.hidden = anyVisible;
        }

        if (shouldAnnounce) {
            announce(anyVisible ? 'Your assignments are shown.' : 'No assignment for this period.');
        }
    };

    search?.addEventListener('input', filterPayments);

    document.querySelectorAll('[data-period-filter]').forEach((form) => {
        if (form.dataset.filterTarget === 'assignments') {
            filterAssignments(form.elements.period.value, false);
        } else {
            period = form.elements.period.value;
            filterPayments();
        }

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const selected = form.elements.period.value;

            if (form.dataset.filterTarget === 'assignments') {
                filterAssignments(selected, true);
                return;
            }

            period = selected;
            filterPayments();
        });
    });
}

/* Download the currently visible payment records. */

function setupPaymentExport() {
    document.querySelector('[data-export-payments]')?.addEventListener('click', () => {
        const table = document.querySelector('[data-payment-table]');
        const rows = [table.tHead.rows[0], ...[...table.tBodies[0].rows].filter((row) => !row.hidden)];

        const escape = (value) => {
            let text = value.trim();

            if (/^[=+@-]/.test(text)) {
                text = `'${text}`;
            }

            return `"${text.replaceAll('"', '""')}"`;
        };

        const csv = '\uFEFF' + rows.map((row) => [...row.cells].map((cell) => escape(cell.textContent)).join(',')).join('\r\n');
        const file = new Blob([csv], { type: 'text/csv;charset=utf-8' });
        const url = URL.createObjectURL(file);
        const link = document.createElement('a');
link.href = url;
        const today = new Date().toLocaleDateString('en-CA');
        link.download = `TriShift-payments-${today}.csv`;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        announce('Visible payment records exported.');
    });
}

/* Native dialogs provide keyboard focus handling and Escape support. */

function setupDialogs() {
    document.querySelectorAll('[data-open-dialog]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById(button.dataset.openDialog)?.showModal();
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach((button) => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
}

/* Notifications persist read state to the database. */

function setupNotifications() {
    const notifications = [...document.querySelectorAll('[data-notification]')];
    const tabs = [...document.querySelectorAll('[data-notification-filter]')];
    const markAll = document.querySelector('[data-mark-all-read]');
    const empty = document.querySelector('[data-notifications-empty]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    let activeFilter = 'all';

    if (!notifications.length) {
        return;
    }

    const persistReadState = async (key = null) => {
        if (!csrfToken) {
            announce('Could not save notification read status. Refresh and try again.');
            return false;
        }

        try {
            const response = await fetch(document.querySelector('[data-read-url]').dataset.readUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(key ? { key } : {}),
            });
            if (!response.ok || (await response.json()).status !== 'ok') throw new Error('Notification update failed.');
            return true;
        } catch {
            announce('Could not save notification read status. Refresh and try again.');
            return false;
        }
    };

    const updateBadges = () => {
        const unreadTotal = notifications.filter((n) => n.classList.contains('is-unread')).length;
        const bellLink = document.querySelector('.ts-user-notifications-link');
        const bellBadge = document.querySelector('.ts-user-bell-badge');
        const sidebarBadges = document.querySelectorAll('#user-sidebar .ts-user-nav-badge');

        if (unreadTotal <= 0) {
            bellLink?.classList.remove('has-unread');
            bellBadge?.remove();
            sidebarBadges.forEach((badge) => badge.remove());
        } else {
            const label = unreadTotal > 9 ? '9+' : String(unreadTotal);
            if (bellBadge) {
                bellBadge.textContent = label;
            }
            sidebarBadges.forEach((badge) => {
                badge.textContent = label;
            });
        }
    };

    const refresh = () => {
        notifications.forEach((notification) => {
            notification.hidden = activeFilter === 'unread' && !notification.classList.contains('is-unread');
        });

        if (empty) {
            empty.hidden = notifications.some((notification) => !notification.hidden);
        }

        if (markAll) {
            markAll.disabled = !notifications.some((notification) => notification.classList.contains('is-unread'));
        }

        updateBadges();
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            activeFilter = tab.dataset.notificationFilter;

            tabs.forEach((item) => {
                const selected = item === tab;
                item.classList.toggle('is-active', selected);
                item.setAttribute('aria-pressed', String(selected));
            });

            refresh();
        });
    });

    markAll?.addEventListener('click', async () => {
        markAll.disabled = true;
        if (!await persistReadState()) {
            markAll.disabled = false;
            return;
        }
        notifications.forEach((notification) => {
            notification.classList.remove('is-unread');
            notification.querySelector('.ts-user-unread-dot')?.remove();
        });
        refresh();
        announce('All notifications marked as read.');
    });

    notifications.forEach((notification) => {
        notification.addEventListener('click', async () => {
            const dialog = document.querySelector('#notification-details');
            const wasUnread = notification.classList.contains('is-unread');

            dialog.querySelector('[data-notification-dialog-title]').textContent = notification.dataset.notificationTitle;
            dialog.querySelector('[data-notification-dialog-message]').textContent = notification.dataset.notificationMessage;
            dialog.showModal();
            if (wasUnread && notification.dataset.notificationKey && await persistReadState(notification.dataset.notificationKey)) {
                notification.classList.remove('is-unread');
                notification.querySelector('.ts-user-unread-dot')?.remove();
                refresh();
            }
        });
    });

    refresh();
}

/* Profile editing is a visible, temporary frontend preview. */

function setupProfile() {
    document.querySelector('[data-profile-form]')?.addEventListener('submit', (event) => {
        const form = event.currentTarget;
        const button = form.querySelector('[type="submit"]');
        if (!form.reportValidity()) return;
        if (button) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = 'Saving…';
        }
    });
}

/* Initialize only the controls present on the current screen. */

setupNavigation();
setupFilters();
setupPaymentExport();
setupDialogs();
setupNotifications();
setupProfile();
