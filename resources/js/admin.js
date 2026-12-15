import { Modal, Offcanvas } from 'bootstrap';

// Isolated, illustrative records. No requests, localStorage, or database writes.
const assignments = [];
const payments = [];
const services = [];
const normalize = (value) => String(value).trim().toLowerCase();

export function assignmentError({ unit, driver, start, end }) {
    if (!unit || !driver || !start || !end) return 'Choose a unit, driver, and both operating times.';
    if (!Number.isFinite(Date.parse(start)) || !Number.isFinite(Date.parse(end)) || start >= end) return 'End time must be after start time.';
    const conflict = assignments.find((row) => (row.unit === unit || row.driver === driver) && start < row.end && end > row.start);
    return conflict ? `Schedule conflict: ${conflict.driver} / Unit ${conflict.unit} operates ${conflict.start.replace('T', ' ')} to ${conflict.end.replace('T', ' ')}.` : '';
}

// RFC-style quoted fields, embedded newlines, CRLF, escaped quotes, and UTF-8 BOM.
export function parseCsv(text) {
    const rows = [];
    let row = [], field = '', quoted = false, closed = false;
    const source = text.replace(/^\uFEFF/, '');
    for (let i = 0; i < source.length; i++) {
        const char = source[i];
        if (quoted) {
            if (char === '"' && source[i + 1] === '"') { field += '"'; i++; }
            else if (char === '"') { quoted = false; closed = true; }
            else field += char;
        } else if (char === '"') {
            if (field || closed) throw new Error('Unexpected quote in an unquoted field.');
            quoted = true;
        } else if (char === ',' || char === '\n' || char === '\r') {
            row.push(field); field = ''; closed = false;
            if (char !== ',') {
                if (row.some((cell) => cell.trim())) rows.push(row);
                row = [];
                if (char === '\r' && source[i + 1] === '\n') i++;
            }
        } else {
            if (closed) throw new Error('Unexpected character after a closing quote.');
            field += char;
        }
    }
    if (quoted) throw new Error('Unclosed quoted field.');
    row.push(field);
    if (row.some((cell) => cell.trim())) rows.push(row);
    return rows;
}

export function validateCsv(rows, type) {
    if (rows.length < 2) throw new Error('The CSV must contain a header and at least one record.');
    if (rows.length > 1001) throw new Error('Use a file with no more than 1,000 records.');
    const headers = rows[0].map(normalize);
    const required = type === 'drivers' ? ['name', 'contact', 'type'] : ['unit', 'plate', 'model', 'rate', 'status'];
    if (new Set(headers).size !== headers.length) throw new Error('Duplicate column headings are not allowed.');
    if (required.some((key) => !headers.includes(key))) throw new Error(`Required columns: ${required.join(', ')}.`);
    const seen = new Set();
    const plates = new Set();
    return rows.slice(1).map((cells, index) => {
        const record = Object.fromEntries(headers.map((key, position) => [key, (cells[position] ?? '').trim()]));
        const label = type === 'drivers'
            ? [record.name, record.username, record.email, record.contact, record.type].filter(Boolean).join(' · ') || '(Missing name)'
            : [record.unit, record.plate, record.model, record.rate ? `₱${record.rate}` : '', record.status].filter(Boolean).join(' · ') || '(Missing unit)';
        const key = normalize(record.name || record.unit || '');
        const reasons = [];
        if (cells.length !== headers.length) reasons.push('Column count does not match the header');
        if (required.some((column) => !record[column])) reasons.push('Missing required value');
        if (Object.values(record).some((value) => value.length > 250)) reasons.push('Value exceeds 250 characters');
        if (seen.has(key)) reasons.push(type === 'drivers' ? 'Duplicate name' : 'Duplicate unit');
        if (type === 'drivers') {
            if (!['regular', 'substitute'].includes(normalize(record.type))) reasons.push('Type must be Regular or Substitute');
            if (!/^[+()\d\s-]{7,30}$/.test(record.contact)) reasons.push('Invalid contact number');
        } else {
            if (plates.has(normalize(record.plate))) reasons.push('Duplicate plate');
            if (!/^\d+(\.\d{1,2})?$/.test(record.rate) || Number(record.rate) <= 0 || Number(record.rate) > 999999.99) reasons.push('Rate must be a positive amount up to 999999.99 with at most two decimals');
            if (!['available', 'maintenance', 'active'].includes(normalize(record.status))) reasons.push('Status must be Available or Maintenance');
        }
        if (!reasons.length) { seen.add(key); if (type === 'tricycles') plates.add(normalize(record.plate)); }
        return { row: index + 2, label, valid: !reasons.length, reason: reasons.join('; ') || 'Ready for preview' };
    });
}

export function csvText(rows) {
    // Prevent formula execution when opening exported text in spreadsheet apps.
    const escape = (value) => {
        let cell = String(value ?? '');
        if (/^[\s]*[=+@-]/.test(cell) || /^[\t\r\n]/.test(cell)) cell = `'${cell}`;
        return `"${cell.replaceAll('"', '""')}"`;
    };
    return '\uFEFF' + rows.map((row) => row.map(escape).join(',')).join('\r\n');
}

function initializeAdmin() {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
    const logoutForm = $('[data-logout-form]');
    const loginUrl = logoutForm?.dataset.loginUrl || '/login';
    const navigationType = performance.getEntriesByType?.('navigation')?.[0]?.type;
    if (sessionStorage.getItem('ts_admin_logged_out') === '1') {
        if (navigationType === 'back_forward') {
            window.location.replace(loginUrl);
            return;
        }
        sessionStorage.removeItem('ts_admin_logged_out');
    }
    const value = (id) => document.getElementById(id).value.trim();
    const money = (amount) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', maximumFractionDigits: 2 }).format(amount);
    const fileInput = $('#csv_file');
    const preview = $('#csv-preview');
    const previewBody = $('#csv-preview-body');
    const confirmBtn = $('#csv-confirm-btn') || fileInput.form.querySelector('[type="submit"]');
    const templateLink = $('#csv-template-download');
    let previewId = 0;
    function renderPreviewRows(rows) {
        if (!previewBody) return;
        previewBody.replaceChildren();
        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 4;
            td.className = 'text-center ts-muted';
            td.textContent = 'No records to preview yet.';
            tr.append(td);
            previewBody.append(tr);
            return;
        }
        rows.slice(0, 100).forEach((row) => {
            const tr = document.createElement('tr');
            const c1 = document.createElement('td'); c1.textContent = String(row.row);
            const c2 = document.createElement('td'); c2.textContent = row.label;
            const c3 = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = `ts-status ${row.valid ? 'ts-status-active' : 'ts-status-warning'}`;
            badge.textContent = row.valid ? 'Valid' : 'Invalid';
            c3.append(badge);
            const c4 = document.createElement('td'); c4.textContent = row.reason;
            tr.append(c1, c2, c3, c4);
            previewBody.append(tr);
        });
    }
    async function previewCsv() {
        const id = ++previewId;
        const file = fileInput.files[0];
        if (confirmBtn) confirmBtn.disabled = true;
        preview.classList.remove('is-error');
        preview.textContent = file ? 'Checking CSV...' : 'No file selected. Choose a CSV to preview its records.';
        if (!file) { renderPreviewRows([]); return; }
        try {
            if (file.size > 1048576) throw new Error('Choose a CSV up to 1 MB.');
            const bytes = await file.arrayBuffer();
            if (id !== previewId) return;
            const rows = validateCsv(parseCsv(new TextDecoder('utf-8', { fatal: true }).decode(bytes)), value('record_type'));
            const errors = rows.filter(row => !row.valid);
            renderPreviewRows(rows);
            preview.classList.toggle('is-error', errors.length > 0);
            preview.textContent = errors.length
                ? errors.length + ' rows need attention. ' + errors.slice(0, 5).map(row => 'Row ' + row.row + ': ' + row.reason).join('. ')
                : rows.length + ' rows ready for server validation. Preview: ' + rows.slice(0, 3).map(row => row.label).join(', ');
            if (confirmBtn) confirmBtn.disabled = errors.length > 0;
        } catch (error) {
            if (id === previewId) {
                renderPreviewRows([]);
                preview.classList.add('is-error');
                preview.textContent = error.message;
            }
        }
    }
    fileInput.addEventListener('change', previewCsv);
    $('#record_type').addEventListener('change', previewCsv);
    templateLink?.addEventListener('click', (event) => {
        event.preventDefault();
        const type = value('record_type');
        const rows = type === 'drivers'
            ? [
                ['name', 'username', 'email', 'contact', 'type'],
                ['Juan Dela Cruz', 'juandc', 'juan@example.com', '09123456789', 'Regular'],
                ['Pedro Santos', 'pedrosantos', 'pedro@example.com', '09987654321', 'Substitute'],
            ]
            : [['unit', 'plate', 'model', 'rate', 'status'], ['Unit 04', 'ABC-1234', 'TMX 125', '250.00', 'available']];
        const blob = new Blob([csvText(rows)], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `trishift-${type}-template.csv`;
        a.click();
        URL.revokeObjectURL(url);
    });
    const dropzone = $('#csv-dropzone');
    if (dropzone) {
        ['dragenter', 'dragover'].forEach((name) => dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            dropzone.classList.add('is-dragging');
        }));
        ['dragleave', 'drop'].forEach((name) => dropzone.addEventListener(name, (event) => {
            event.preventDefault();
            dropzone.classList.remove('is-dragging');
        }));
        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer?.files?.length) {
                fileInput.files = event.dataTransfer.files;
                previewCsv();
            }
        });
        fileInput.form?.addEventListener('reset', () => {
            renderPreviewRows([]);
            preview.classList.remove('is-error');
            preview.textContent = 'No file selected. Choose a CSV to preview its records.';
            if (confirmBtn) confirmBtn.disabled = true;
        });
    }

    const showAdminAlert = (message, isError = true) => {
        const content = $('.ts-content');
        if (!content) return;
        content.querySelectorAll('.ts-client-alert').forEach((el) => el.remove());
        const alert = document.createElement('div');
        alert.className = `alert ${isError ? 'alert-danger' : 'alert-success'} alert-dismissible fade show ts-client-alert`;
        alert.setAttribute('role', isError ? 'alert' : 'status');
        alert.textContent = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close';
        close.setAttribute('aria-label', 'Close');
        close.addEventListener('click', () => alert.remove());
        alert.append(close);
        content.prepend(alert);
        window.dispatchEvent(new CustomEvent('admin:notification', { detail: { error: isError, message } }));
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.classList.contains('ts-complete-form')) return;
        const remaining = Number(form.dataset.remainingBalance || 0);
        if (remaining > 0) {
            event.preventDefault();
            showAdminAlert(`Cannot complete assignment. Remaining balance of ${money(remaining)} must be paid first.`, true);
        }
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        if (form.method !== 'post' || event.defaultPrevented) return;
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        if (form.matches('[data-logout-form]')) {
            sessionStorage.setItem('ts_admin_logged_out', '1');
            sessionStorage.removeItem('ts_admin_screen');
        } else {
            const activePage = $('[data-admin-page]:not([hidden])')?.dataset.adminPage;
            if (activePage) sessionStorage.setItem('ts_admin_screen', activePage);
        }
        form.setAttribute('aria-busy', 'true');
        const buttons = new Set([
            ...form.querySelectorAll('button[type="submit"]:enabled'),
            ...(form.id ? document.querySelectorAll(`button[type="submit"][form="${form.id}"]:enabled`) : []),
        ]);
        buttons.forEach(button => {
            button.dataset.pending = 'true';
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm';
            spinner.setAttribute('aria-hidden', 'true');
            button.replaceChildren(spinner, document.createTextNode(' Processing…'));
        });
    });
    window.addEventListener('pageshow', (event) => {
        if (sessionStorage.getItem('ts_admin_logged_out') === '1') {
            window.location.replace(loginUrl);
            return;
        }
        if (event.persisted) {
            window.location.reload();
            return;
        }
        document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
        document.querySelectorAll('button[data-pending]').forEach(button => {
            delete button.dataset.pending;
            if (button.dataset.originalHtml) {
                button.innerHTML = button.dataset.originalHtml;
                delete button.dataset.originalHtml;
            }
            button.disabled = false;
        });
        if (fileInput.files.length) previewCsv();
    });

    function navigate(moveFocus = true) {
        const storedScreen = sessionStorage.getItem('ts_admin_screen');
        if (storedScreen) sessionStorage.removeItem('ts_admin_screen');
        const key = location.hash.slice(1).split('?')[0] || new URLSearchParams(location.search).get('_screen') || storedScreen || 'dashboard';
        const page = $$('[data-admin-page]').find((item) => item.dataset.adminPage === key) || $('[data-admin-page="dashboard"]');
        $$('[data-admin-page]').forEach((item) => { item.hidden = item !== page; });
        $$('[data-page-link]').forEach((link) => {
            const active = link.dataset.pageLink === page.dataset.adminPage;
            link.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
        });
        $('#admin-title').textContent = page.dataset.title;
        $('#admin-description').textContent = page.dataset.description;
        document.title = `${page.dataset.title} · TriShift Admin`;
        const sidebar = $('#admin-sidebar');
        if (sidebar.classList.contains('show')) {
            sidebar.addEventListener('hidden.bs.offcanvas', () => $('#admin-content').focus({ preventScroll: true }), { once: true });
            Offcanvas.getInstance(sidebar)?.hide();
        }
        if (moveFocus) { $('#admin-content').focus({ preventScroll: true }); window.scrollTo({ top: 0, behavior: 'instant' }); }
    }
    window.addEventListener('hashchange', () => navigate());
    navigate(false);
    $$('[data-page-link]').forEach((link) => link.addEventListener('click', () => {
        if (location.hash === link.hash) Offcanvas.getInstance($('#admin-sidebar'))?.hide();
    }));
    $$('[data-focus]').forEach((button) => button.addEventListener('click', () => document.getElementById(button.dataset.focus)?.focus()));
    const assignmentUnit = $('#assignment-unit-id');
    const assignmentStart = $('#assignment-starts-at');
    const assignmentEnd = $('#assignment-ends-at');
    const assignmentRatePreview = $('#assignment-rate-preview');
    const updateAssignmentRatePreview = () => {
        if (!assignmentRatePreview || !assignmentUnit || !assignmentStart || !assignmentEnd) return;
        const unitRate = Number(assignmentUnit.selectedOptions[0]?.dataset.dailyRate || 0);
        const startVal = assignmentStart.value;
        const endVal = assignmentEnd.value;
        if (!unitRate || !startVal || !endVal || endVal < startVal) {
            assignmentRatePreview.hidden = true;
            assignmentRatePreview.textContent = '';
            return;
        }
        const days = Math.max(1, Math.round((Date.parse(`${endVal}T00:00:00`) - Date.parse(`${startVal}T00:00:00`)) / 86400000));
        const total = unitRate * days;
        assignmentRatePreview.textContent = `Estimated Rate: ${money(total)} (${days} ${days === 1 ? 'day' : 'days'} × ${money(unitRate)}/day)`;
        assignmentRatePreview.hidden = false;
    };
    [assignmentUnit, assignmentStart, assignmentEnd].forEach((el) => {
        el?.addEventListener('change', updateAssignmentRatePreview);
        el?.addEventListener('input', updateAssignmentRatePreview);
    });
    $('#new-assignment-dialog')?.addEventListener('hidden.bs.modal', () => {
        if (assignmentRatePreview) {
            assignmentRatePreview.hidden = true;
            assignmentRatePreview.textContent = '';
        }
    });

    const swapForm = $('#swap-form');
    const swapSelect = $('#swap-assignment-select');
    const swapAtInput = $('#swap-at');
    const syncSwapAction = (assignmentId) => {
        if (!swapForm) return;
        const id = assignmentId || '0';
        swapForm.action = swapForm.dataset.baseAction.replace(/\/0\/swap$/, `/${id}/swap`);
        const option = swapSelect?.selectedOptions[0];
        if (swapAtInput && option?.dataset.startsAt && option?.dataset.endsAt) {
            const start = option.dataset.startsAt;
            const end = option.dataset.endsAt;
            const now = new Date();
            const localNow = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}T${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
            if (!swapAtInput.value || swapAtInput.value < start || swapAtInput.value > end) {
                swapAtInput.value = localNow >= start && localNow <= end ? localNow : start;
            }
        }
    };
    swapSelect?.addEventListener('change', () => syncSwapAction(swapSelect.value));
    $('#swap-dialog').addEventListener('show.bs.modal', (event) => {
        const assignmentId = event.relatedTarget?.dataset.assignmentId || '';
        if (swapSelect) swapSelect.value = assignmentId;
        syncSwapAction(assignmentId);
    });

    $$('.modal').forEach((dialog) => dialog.addEventListener('hidden.bs.modal', () => {
        $$('form', dialog).forEach((form) => { form.reset(); const message = $('.ts-form-message', form); if (message) message.hidden = true; });
        $$('[data-toggle-password]', dialog).forEach((button) => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (input) input.type = 'password';
            button.setAttribute('aria-label', 'Show password');
            button.setAttribute('aria-pressed', 'false');
            const icon = button.querySelector('i');
            if (icon) { icon.classList.add('bi-eye'); icon.classList.remove('bi-eye-slash'); }
        });
    }));
    let driverType = 'All';
    function filterDrivers() {
        const rows = $$('[data-driver-row]');
        rows.forEach((row) => {
            const haystack = row.dataset.search || row.textContent;
            row.hidden = !normalize(haystack).includes(normalize(value('driver-search'))) || (driverType !== 'All' && row.dataset.type !== driverType);
        });
        $('#driver-empty').hidden = rows.some((row) => !row.hidden);
    }
    $('#assignment-search')?.addEventListener('input', (event) => {
        const cards = $$('[data-assignment-card]');
        const query = normalize(event.target.value);
        cards.forEach(card => { card.hidden = !normalize(card.textContent).includes(query); });
        $('#assignment-no-match').hidden = !cards.length || cards.some(card => !card.hidden);
    });
    const paymentQuery = $('#payment-query');
    if (paymentQuery) {
        paymentQuery.addEventListener('input', () => {
            const term = normalize(paymentQuery.value);
            if (!term && paymentQuery.dataset.serverQuery) {
                paymentQuery.form.submit();
                return;
            }
            const rows = $$('[data-payment-row]');
            rows.forEach((row) => { row.hidden = Boolean(term) && !normalize(row.textContent).includes(term); });
            const noMatch = $('#payment-no-match');
            if (noMatch) noMatch.hidden = !rows.length || rows.some((row) => !row.hidden);
        });
    }
    filterDrivers();
    $('#driver-search').addEventListener('input', filterDrivers);
    $$('[data-driver-type]').forEach((button) => button.addEventListener('click', () => {
        driverType = button.dataset.driverType;
        $$('[data-driver-type]').forEach((item) => {
            const selected = item === button; item.setAttribute('aria-pressed', String(selected));
            item.classList.toggle('btn-soft', selected); item.classList.toggle('btn-white', !selected);
        }); filterDrivers();
    }));
    function filterUnits() {
        const cards = $$('[data-unit-card]');
        cards.forEach((card) => { card.hidden = !normalize(card.dataset.search).includes(normalize(value('unit-search'))) || Boolean(value('unit-status') && value('unit-status') !== card.dataset.status); });
        $('#unit-empty').hidden = cards.some((card) => !card.hidden);
    }
    filterUnits();
    ['unit-search', 'unit-status'].forEach((id) => document.getElementById(id).addEventListener('input', filterUnits));
    $$('[data-profile]').forEach((button) => button.addEventListener('click', () => {
        const editor = $('#edit-driver');
        editor.closest('details').open = button.dataset.openEdit === 'true';
        editor.action = button.dataset.updateUrl;
        editor.elements.namedItem('name').value = button.dataset.profile;
        editor.elements.contact.value = button.dataset.contact;
        editor.elements.driver_type.value = button.dataset.type.toLowerCase();
        editor.elements.version.value = button.dataset.version;
        $('#profile-name').textContent = button.dataset.profile;
        $('#profile-type').textContent = button.dataset.type || '';
        $('#profile-status').textContent = button.dataset.status || '';
        $('#profile-contact').textContent = button.dataset.contact || 'Not provided';
        $('#profile-history').textContent = button.dataset.history || 'No operating periods recorded.';
        $('#profile-dialog [data-archive-kind="driver"]').dataset.archiveUrl = button.dataset.archiveUrl;
    }));
    const directoryView = $('#drivers-directory-view');
    const profileView = $('#driver-profile-view');
    const closeDriverProfileView = () => {
        if (directoryView && profileView) {
            profileView.hidden = true;
            directoryView.hidden = false;
        }
    };
    window.addEventListener('hashchange', closeDriverProfileView);
    $('#driver-profile-back')?.addEventListener('click', closeDriverProfileView);
    $$('[data-view-driver]').forEach((button) => button.addEventListener('click', () => {
        if (!directoryView || !profileView) return;
        $('#driver-view-name').textContent = button.dataset.profile || '—';
        $('#driver-view-contact').textContent = button.dataset.contact || 'Not provided';
        $('#driver-view-type').textContent = button.dataset.type || '—';
        $('#driver-view-status').textContent = button.dataset.status || '—';
        $('#driver-view-username').textContent = button.dataset.username || '—';
        $('#driver-view-email').textContent = button.dataset.email || '—';
        const tbody = $('#driver-view-assignments');
        if (tbody) {
            tbody.replaceChildren();
            let rows = [];
            try { rows = JSON.parse(button.dataset.assignments || '[]'); } catch { rows = []; }
            if (!rows.length) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 5;
                td.className = 'text-center ts-muted';
                td.textContent = 'No assignment history found.';
                tr.append(td);
                tbody.append(tr);
            } else {
                rows.forEach((row) => {
                    const tr = document.createElement('tr');
                    [row.tricycle, row.start_date, row.return_date, row.daily_rate, row.status].forEach((val, idx) => {
                        const cell = document.createElement(idx === 0 ? 'th' : 'td');
                        if (idx === 0) cell.scope = 'row';
                        cell.textContent = val || '—';
                        tr.append(cell);
                    });
                    tbody.append(tr);
                });
            }
        }
        directoryView.hidden = true;
        profileView.hidden = false;
        window.scrollTo({ top: 0, behavior: 'instant' });
    }));
    $$('[data-edit-driver]').forEach((button) => button.addEventListener('click', () => {
        const form = $('#edit-driver-form');
        if (!form) return;
        form.action = button.dataset.updateUrl;
        form.elements.version.value = button.dataset.version;
        form.elements.name.value = button.dataset.profile || '';
        form.elements.contact.value = button.dataset.contact || '';
        form.elements.driver_type.value = (button.dataset.type || 'regular').toLowerCase();
        form.elements.username.value = button.dataset.username || '';
        form.elements.email.value = button.dataset.email || '';
        form.elements.password.value = '';
        form.elements.password_confirmation.value = '';
    }));
    $$('[data-direct-archive]').forEach((button) => button.addEventListener('click', () => {
        archiveTrigger = null;
        $('#archive-record').textContent = button.dataset.directArchive;
        $('#archive-form').action = button.dataset.archiveUrl;
    }));
    const serviceType = $('#service-type');
    const otherWrap = $('#service-other-reason-wrap');
    const otherInput = $('#service-other-reason');
    const syncServiceOther = () => {
        if (!serviceType || !otherWrap || !otherInput) return;
        const isOther = serviceType.value === 'other';
        otherWrap.hidden = !isOther;
        otherInput.required = isOther;
        if (!isOther) otherInput.value = '';
    };
    serviceType?.addEventListener('change', syncServiceOther);
    $('#maintenance-dialog')?.addEventListener('hidden.bs.modal', syncServiceOther);
    $$('[data-toggle-password]').forEach((button) => button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(show));
        const icon = button.querySelector('i');
        if (icon) {
            icon.classList.toggle('bi-eye', !show);
            icon.classList.toggle('bi-eye-slash', show);
        }
    }));
    $$('[data-unit-detail]').forEach((button) => button.addEventListener('click', () => {
        const unit = button.dataset.unitDetail;
        $('#unit-detail-name').textContent = `Unit ${unit}`;
        $('#unit-detail-plate').textContent = button.dataset.plate || '';
        $('#unit-detail-model').textContent = button.dataset.model || '';
        $('#unit-detail-rate').textContent = `₱${button.dataset.rate || '0.00'}`;
        $('#unit-detail-status').textContent = button.dataset.status || '';
        $('#unit-details-dialog [data-archive-kind="unit"]').dataset.archiveUrl = button.dataset.archiveUrl;
        const editPanel = $('#edit-unit-panel');
        const unitActions = $('#unit-detail-actions');
        if (editPanel) editPanel.hidden = true;
        if (unitActions) unitActions.hidden = false;
        const editForm = $('#edit-unit-form');
        if (editForm) {
            editForm.action = button.dataset.updateUrl || '#';
            editForm.elements.unit_number.value = unit || '';
            editForm.elements.plate_number.value = button.dataset.plate || '';
            editForm.elements.model.value = button.dataset.model || '';
            editForm.elements.daily_rate.value = button.dataset.rawRate || '';
            editForm.elements.status.value = button.dataset.rawStatus || 'active';
        }
    }));
    $('#unit-edit-trigger')?.addEventListener('click', () => {
        const editPanel = $('#edit-unit-panel');
        const unitActions = $('#unit-detail-actions');
        if (editPanel) {
            editPanel.hidden = false;
            if (unitActions) unitActions.hidden = true;
            $('#edit-unit-number')?.focus();
        }
    });
    let archiveTrigger;
    $$('[data-archive-kind]').forEach((button) => button.addEventListener('click', () => {
        archiveTrigger = button;
        $('#archive-record').textContent = button.dataset.archiveKind === 'driver' ? $('#profile-name').textContent : $('#unit-detail-name').textContent;
        $('#archive-form').action = button.dataset.archiveUrl;
        const current = button.closest('.modal');
        current.addEventListener('hidden.bs.modal', () => Modal.getOrCreateInstance($('#archive-dialog')).show(), { once: true });
        Modal.getInstance(current)?.hide();
    }));
    $('#archive-dialog').addEventListener('hidden.bs.modal', () => {
        if (archiveTrigger) {
            const parent = archiveTrigger.closest('.modal');
            parent.addEventListener('shown.bs.modal', () => archiveTrigger.focus(), { once: true });
            Modal.getOrCreateInstance(parent).show();
        }
    });
    $$('[data-payment-detail]').forEach((button) => button.addEventListener('click', () => {
        $('#correction-record').textContent = button.dataset.paymentDetail;
        $('#correction-form').action = button.dataset.paymentUrl;
        $('#correction-form').elements.amount_received.value = button.dataset.paymentAmount;
    }));
    const activitySummaries = {
        'driver.created': 'A new driver profile was recorded.',
        'driver.updated': 'Driver profile details were updated.',
        'driver.archived': 'The driver profile was archived while retaining history.',
        'driver.status_updated': 'The driver account status was updated.',
        'driver.restored': 'The driver profile was restored to the active directory.',
        'tricycle.created': 'A new tricycle unit was registered.',
        'tricycle.updated': 'Tricycle unit details were updated.',
        'tricycle.archived': 'The tricycle unit was archived while retaining history.',
        'assignment.created': 'A new tricycle assignment was scheduled.',
        'assignment.segment_replaced': 'A driver or unit replacement segment was recorded.',
        'assignment.completed': 'The tricycle assignment was marked as completed.',
        'rental_payment.recorded': 'A rental payment was recorded against an assignment.',
        'rental_payment.corrected': 'A rental payment correction was recorded.',
        'maintenance.created': 'A tricycle maintenance service record was created.',
        'maintenance.completed': 'A maintenance service was marked as completed.',
        'csv_import.completed': 'Records were imported from a validated CSV file.',
    };
    $$('[data-activity-detail]').forEach((button) => button.addEventListener('click', () => {
        const key = button.dataset.actionKey || '';
        $('#activity-record').textContent = button.dataset.actionLabel || button.dataset.record || 'Activity record';
        $('#activity-summary').textContent = activitySummaries[key] || `${button.dataset.record || 'Record'} change recorded.`;
        if ($('#activity-datetime')) $('#activity-datetime').value = button.dataset.timestamp || '';
        if ($('#activity-admin')) $('#activity-admin').value = button.dataset.actor || 'System';
        const reasonEl = $('#activity-reason');
        if (reasonEl) {
            let detail = {};
            try { detail = JSON.parse(button.dataset.activityDetail || '{}'); } catch { detail = {}; }
            reasonEl.hidden = !detail.reason;
            reasonEl.textContent = detail.reason ? `Reason: ${detail.reason}` : '';
        }
    }));
    function rangeError() {
        const start = value('activity-start'), end = value('activity-end');
        const invalid = start && end && start > end;
        const message = $('#activity-error');
        message.hidden = !invalid; message.textContent = invalid ? 'Start date must be on or before end date.' : '';
        message.classList.toggle('is-error', Boolean(invalid));
        return Boolean(invalid);
    }
    function filterActivity() {
        const invalid = rangeError(), rows = $$('[data-activity-row]');
        rows.forEach((row) => {
            const date = row.dataset.date;
            row.hidden = invalid || Boolean(value('activity-start') && date < value('activity-start')) || Boolean(value('activity-end') && date > value('activity-end')) || Boolean(value('activity-account') && row.dataset.account !== value('activity-account')) || Boolean(value('activity-action') && row.dataset.action !== value('activity-action'));
        });
        $('#activity-empty').hidden = rows.some((row) => !row.hidden);
    }
    filterActivity();
    ['activity-start', 'activity-end', 'activity-account', 'activity-action'].forEach((id) => document.getElementById(id).addEventListener('input', filterActivity));
}

if (typeof document !== 'undefined' && document.body.classList.contains('ts-admin')) initializeAdmin();

// Session-only UI notifications; backend alerts can dispatch the same event.
if (typeof document !== 'undefined' && document.querySelector('#notification-list')) {
    const list = document.querySelector('#notification-list');
    const count = document.querySelector('#notification-count');
    const empty = document.querySelector('#notifications-empty');
    const refresh = () => { count.textContent = String(list.querySelectorAll('[data-unread]').length); empty.hidden = list.children.length > 0; };
    window.addEventListener('admin:notification', (event) => {
        if (!event.detail || typeof event.detail.message !== 'string') return;
        const item = document.createElement('li'); item.className = 'ts-notification'; item.dataset.unread = 'true';
        const heading = document.createElement('strong'); heading.textContent = event.detail.error ? 'Needs attention' : 'Form update';
        const message = document.createElement('p'); message.textContent = event.detail.message;
        const time = document.createElement('small'); time.textContent = new Date().toLocaleTimeString('en-PH', {hour:'2-digit',minute:'2-digit'});
        const dismiss = document.createElement('button'); dismiss.type = 'button'; dismiss.className = 'ts-text-button'; dismiss.textContent = 'Dismiss'; dismiss.addEventListener('click', () => {item.remove();refresh();});
        item.append(heading,message,time,dismiss); list.prepend(item); if(list.children.length > 30) list.lastElementChild.remove(); refresh();
    });
    document.querySelectorAll('.ts-content > .alert').forEach(alert => {
        window.dispatchEvent(new CustomEvent('admin:notification', {
            detail: { error: alert.classList.contains('alert-danger'), message: alert.textContent.trim() },
        }));
    });
    document.querySelector('#notifications-read').addEventListener('click', () => {list.querySelectorAll('[data-unread]').forEach(item => delete item.dataset.unread);refresh();});
    document.querySelector('#notifications-clear').addEventListener('click', () => {list.replaceChildren();refresh();});
}


if (typeof document !== 'undefined' && document.body.classList.contains('ts-admin')) {
    const iso = date => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    const parse = value => { const [y,m,d] = value.split('T')[0].split('-').map(Number); return y && m && d ? new Date(y,m-1,d) : new Date(); };
    document.querySelectorAll('input[type="date"],input[type="datetime-local"]').forEach(input => {
        if (!('showPopover' in HTMLElement.prototype)) return;
        const timed = input.type === 'datetime-local';
        const wrapper = document.createElement('div'); wrapper.className = 'ts-date-control';
        input.before(wrapper); wrapper.append(input); input.classList.add('ts-date-enhanced');
        const trigger = document.createElement('button'); trigger.type = 'button'; trigger.className = 'ts-calendar-trigger';
        const label = input.labels?.[0]?.textContent.trim() || 'date';
        trigger.setAttribute('aria-label', `Choose ${label}`); trigger.setAttribute('aria-haspopup','dialog'); trigger.setAttribute('aria-expanded','false');
        const icon = document.createElement('i'); icon.className = 'bi bi-calendar3'; icon.setAttribute('aria-hidden','true'); trigger.append(icon); wrapper.append(trigger);
        const popup = document.createElement('div'); popup.className = 'ts-calendar'; popup.id = `${input.id}-calendar`; popup.setAttribute('popover','auto'); popup.setAttribute('role','dialog'); popup.setAttribute('aria-label', `Choose ${label}`); wrapper.append(popup); trigger.setAttribute('aria-controls',popup.id);
        let month, draft, timeValue;
        const allowed = date => (!input.min || date >= input.min.slice(0,10)) && (!input.max || date <= input.max.slice(0,10));
        function commit(value) { input.value = value; input.dispatchEvent(new Event('input',{bubbles:true})); input.dispatchEvent(new Event('change',{bubbles:true})); popup.hidePopover(); trigger.focus(); }
        function button(text, name, action) { const b=document.createElement('button'); b.type='button'; b.textContent=text; b.setAttribute('aria-label',name); b.addEventListener('click',action); return b; }
        function position() {
            const r=input.getBoundingClientRect(), width=Math.min(292,window.innerWidth-24);
            popup.style.width=`${width}px`; popup.style.left=`${Math.max(12,Math.min(r.left,window.innerWidth-width-12))}px`;
            const h=popup.getBoundingClientRect().height;
            popup.style.top=`${Math.max(12, r.bottom+h+8 <= innerHeight ? r.bottom+6 : r.top-h-6)}px`;
        }
        function render() {
            popup.replaceChildren();
            const header=document.createElement('div');header.className='ts-calendar-header';
            const title=document.createElement('strong'); title.textContent=month.toLocaleDateString('en-PH',{month:'long',year:'numeric'}); title.setAttribute('aria-live','polite');
            header.append(button('‹','Previous month',()=>{month.setMonth(month.getMonth()-1);render();popup.querySelector('[aria-label="Previous month"]')?.focus();}),title,button('›','Next month',()=>{month.setMonth(month.getMonth()+1);render();popup.querySelector('[aria-label="Next month"]')?.focus();}));popup.append(header);
            const weekdays=document.createElement('div');weekdays.className='ts-calendar-weekdays';weekdays.setAttribute('aria-hidden','true');
            ['Su','Mo','Tu','We','Th','Fr','Sa'].forEach(day=>{const span=document.createElement('span');span.textContent=day;weekdays.append(span);});popup.append(weekdays);
            const grid=document.createElement('div');grid.className='ts-calendar-days';
            const start=new Date(month.getFullYear(),month.getMonth(),1-month.getDay());
            for(let i=0;i<42;i++) {
                const day=new Date(start); day.setDate(start.getDate()+i); const value=iso(day);
                const b=button(String(day.getDate()),day.toLocaleDateString('en-PH',{weekday:'long',day:'numeric',month:'long',year:'numeric'}),()=>{draft=value;if(timed){render();popup.querySelector('input[type="time"]').focus();}else commit(value);});
                b.dataset.date=value;b.disabled=!allowed(value);b.classList.toggle('outside-month',day.getMonth()!==month.getMonth());b.classList.toggle('selected',value===draft);b.setAttribute('aria-pressed',String(value===draft));if(value===iso(new Date()))b.setAttribute('aria-current','date');
                b.tabIndex=value===(draft || iso(new Date()))?0:-1;
                b.addEventListener('keydown',event=>{const offsets={ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7};if(!(event.key in offsets))return;event.preventDefault();const next=new Date(day);next.setDate(next.getDate()+offsets[event.key]);const nextValue=iso(next);if(!allowed(nextValue))return;month=new Date(next.getFullYear(),next.getMonth(),1);render();const target=popup.querySelector(`[data-date="${nextValue}"]`);popup.querySelectorAll('.ts-calendar-days button').forEach(day=>day.tabIndex=-1);target.tabIndex=0;target.focus();});grid.append(b);
            }
            if(!grid.querySelector('button[tabindex="0"]:not(:disabled)')){const first=grid.querySelector('button:not(:disabled)');if(first)first.tabIndex=0;}popup.append(grid);
            if(timed){const timeLabel=document.createElement('label');timeLabel.className='ts-calendar-time';timeLabel.textContent='Time';const time=document.createElement('input');time.type='time';time.className='form-control';time.value=timeValue;time.addEventListener('input',()=>{timeValue=time.value;});timeLabel.append(time);popup.append(timeLabel);}
            const footer=document.createElement('div');footer.className='ts-calendar-footer';footer.append(button('Clear','Clear date',()=>commit('')));
            const today=button('Today','Choose today',()=>{draft=iso(new Date());month=new Date(new Date().getFullYear(),new Date().getMonth(),1);if(timed)render();else commit(draft);});today.disabled=!allowed(iso(new Date()));footer.append(today);
            if(timed){const apply=button('Apply','Apply date and time',()=>{const value=`${draft}T${timeValue}`;if(draft&&timeValue&&(!input.min||value>=input.min)&&(!input.max||value<=input.max))commit(value);else {const message=popup.querySelector('.ts-calendar-error');message.textContent='Choose a date and time within the allowed range.';}});footer.append(apply);}popup.append(footer);
            const error=document.createElement('p');error.className='ts-calendar-error';error.setAttribute('role','status');popup.append(error);
            if(popup.matches(':popover-open'))position();
        }
        function open(){if(input.disabled||input.readOnly)return;if(popup.matches(':popover-open')){popup.hidePopover();return;}draft=input.value.slice(0,10);timeValue=input.value.split('T')[1]?.slice(0,5)||'00:00';const date=parse(input.value);month=new Date(date.getFullYear(),date.getMonth(),1);render();popup.showPopover();position();popup.querySelector('.ts-calendar-days button[tabindex="0"]')?.focus();}
        trigger.addEventListener('click',open);
        input.addEventListener('keydown',event=>{if(event.key==='ArrowDown'&&event.altKey){event.preventDefault();open();}});
        popup.addEventListener('toggle',()=>trigger.setAttribute('aria-expanded',String(popup.matches(':popover-open'))));
        popup.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();popup.hidePopover();trigger.focus();}});
        window.addEventListener('resize',()=>{if(popup.matches(':popover-open'))position();});
        document.addEventListener('scroll',event=>{if(popup.matches(':popover-open')&&!popup.contains(event.target))popup.hidePopover();},true);
        window.addEventListener('hashchange',()=>{if(popup.matches(':popover-open'))popup.hidePopover();});
        input.closest('.modal')?.addEventListener('hide.bs.modal',()=>{if(popup.matches(':popover-open'))popup.hidePopover();});
    });
}
