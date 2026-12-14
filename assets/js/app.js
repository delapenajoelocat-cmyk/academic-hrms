const escapeSelector = value => { const text=String(value ?? ''); return window.CSS?.escape ? window.CSS.escape(text) : text.replace(/[^a-zA-Z0-9_-]/g, '\\$&'); };
document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    const credentialSearch = document.getElementById('credentialSearch');
    const credentialTypeFilter = document.getElementById('credentialTypeFilter');
    const credentialStatusFilter = document.getElementById('credentialStatusFilter');
    const credentialRows = [...document.querySelectorAll('[data-credential-row]')];
    const credentialCount = document.getElementById('credentialVisibleCount');
    const credentialNoResults = document.getElementById('credentialNoResults');
    const filterCredentials = () => {
        const query = (credentialSearch?.value || '').trim().toLocaleLowerCase();
        const selectedType = credentialTypeFilter?.value || '';
        const selectedStatus = credentialStatusFilter?.value || '';
        let visibleCount = 0;
        credentialRows.forEach(row => {
            const matches = (row.dataset.search || '').includes(query)
                && (!selectedType || row.dataset.type === selectedType)
                && (!selectedStatus || row.dataset.status === selectedStatus);
            row.hidden = !matches;
            if (matches) visibleCount++;
        });
        if (credentialCount) credentialCount.textContent = String(visibleCount);
        if (credentialNoResults) credentialNoResults.hidden = visibleCount !== 0 || credentialRows.length === 0;
    };
    credentialSearch?.addEventListener('input', filterCredentials);
    credentialTypeFilter?.addEventListener('change', filterCredentials);
    credentialStatusFilter?.addEventListener('change', filterCredentials);

    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');
    const themeToggle = document.getElementById('theme-toggle');
    const shell = document.querySelector('.civ-app');
    const mobile = () => window.matchMedia('(max-width: 900px)').matches;

    const closeMobileNav = () => {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
        toggle?.setAttribute('aria-expanded', 'false');
    };

    const syncThemeButton = () => {
        const dark = document.documentElement.classList.contains('dark-theme');
        themeToggle?.setAttribute('aria-pressed', dark ? 'true' : 'false');
        themeToggle?.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        themeToggle?.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
    };

    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            if (mobile()) {
                const open = sidebar.classList.toggle('open');
                overlay?.classList.toggle('show', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                return;
            }

            const collapsed = sidebar.classList.toggle('collapsed');
            shell?.classList.toggle('collapsed', collapsed);
            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            localStorage.setItem('sidebarCollapsed', collapsed ? 'true' : 'false');
        });

        overlay?.addEventListener('click', closeMobileNav);
        document.querySelectorAll('.civ-nav-link').forEach(link => {
            link.addEventListener('click', closeMobileNav);
        });

        if (!mobile() && localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
            shell?.classList.add('collapsed');
        }
    }

    themeToggle?.addEventListener('click', () => {
        document.documentElement.classList.toggle('dark-theme');
        localStorage.setItem(
            'agnes-theme',
            document.documentElement.classList.contains('dark-theme') ? 'dark' : 'light'
        );
        syncThemeButton();
    });
    syncThemeButton();

    const clock = document.getElementById('headerClock');
    if (clock) {
        const tick = () => {
            clock.textContent = new Date().toLocaleString([], {
                dateStyle: 'medium',
                timeStyle: 'short'
            });
        };
        tick();
        window.setInterval(tick, 1000);
    }

    const bell = document.getElementById('notification-toggle');
    const panel = document.getElementById('notification-panel');
    bell?.addEventListener('click', event => {
        event.stopPropagation();
        const open = panel?.classList.toggle('open');
        bell.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', event => {
        if (panel && !panel.contains(event.target) && !bell?.contains(event.target)) {
            panel.classList.remove('open');
            bell?.setAttribute('aria-expanded', 'false');
        }
    });

    const analyticsNode = document.getElementById('dashboard-analytics');
    if (analyticsNode) {
        try {
            const monthlyActivityByMonth = JSON.parse(analyticsNode.dataset.monthlyActivityByMonth || '[]');
            const selectedMonth = analyticsNode.dataset.selectedMonth || '';
            renderMonthlyCalendar(monthlyActivityByMonth, selectedMonth);
            renderMonthlyActivity(monthlyActivityByMonth.find(item => item.month === selectedMonth) || JSON.parse(analyticsNode.dataset.monthlyActivity || '{}'));
        } catch {
            renderMonthlyActivity({});
        }
    }
});

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    modal.querySelector('input, select, textarea, button')?.focus();
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
}

function resetManagedModal(modal) {
    const form = modal?.querySelector('form');
    if (!form) return;
    form.reset();

    const action = form.querySelector('input[name$="_action"]');
    if (action) {
        const createAction = modal.dataset.createAction || 'create';
        action.value = createAction;
    }

    const idFields = form.querySelectorAll('input[type="hidden"]');
    idFields.forEach(field => {
        if (/_id$/.test(field.name) || /Id$/.test(field.id)) field.value = '';
    });
}

function openCreateModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    resetManagedModal(modal);
    const title = modal.querySelector('[data-modal-title]');
    if (title && modal.dataset.createTitle) title.textContent = modal.dataset.createTitle;
    openModal(id);
}

function fillSimpleRecordForm(modalId, record, fields) {
    const modal = document.getElementById(modalId);
    if (!modal || !record) return;
    const form = modal.querySelector('form');
    if (!form) return;

    const action = form.querySelector('input[name$="_action"]');
    if (action) action.value = 'update';
    const idField = form.querySelector('input[name$="_id"]');
    if (idField) idField.value = record.id || '';

    Object.entries(fields).forEach(([name, value]) => {
        const field = form.elements.namedItem(name);
        if (field) field.value = value ?? '';
    });
    openModal(modalId);
}

function openEmployeeModal() {
    const form = document.querySelector('#employeeModal form');
    form?.reset();
    document.getElementById('employeeModalTitle').textContent = 'Add New Employee';
    document.getElementById('employeeAction').value = 'create';
    document.getElementById('employeeIdField').value = '';
    const roleControl = document.getElementById('employeeRole');
    if (roleControl?.dataset.roleEditOnly === 'true') {
        roleControl.disabled = false;
        roleControl.value = 'Employee';
    }
    document.getElementById('temporaryPasswordField')?.removeAttribute('hidden');
    const temporaryPassword = document.getElementById('temporaryPassword');
    if (temporaryPassword) {
        temporaryPassword.required = true;
        temporaryPassword.disabled = false;
    }
    document.getElementById('resetPasswordField')?.setAttribute('hidden', 'hidden');
    const accountEnabled = document.getElementById('accountEnabled');
    if (accountEnabled) accountEnabled.value = '1';
    openModal('employeeModal');
}

function fillEmployeeForm(employee) {
    if (!employee) return;

    const fields = {
        employeeId: ['employee_id', 'employeeId'],
        fullName: ['full_name', 'fullName'],
        gender: ['gender', 'gender'],
        birthday: ['birthday', 'birthday'],
        department: ['department', 'department'],
        position: ['position', 'position'],
        role: ['role', 'employeeRole'],
        employmentStatus: ['employment_status', 'employmentStatus'],
        email: ['email', 'employeeEmail'],
        phone: ['phone', 'employeePhone'],
        address: ['address', 'address'],
        emergencyContact: ['emergency_contact', 'emergencyContact'],
        dateHired: ['date_hired', 'dateHired'],
        salaryGrade: ['salary_grade', 'salaryGrade'],
        status: ['status', 'employeeStatus'],
        accountEnabled: ['account_enabled', 'accountEnabled']
    };

    document.getElementById('employeeModalTitle').textContent = 'Edit Employee';
    document.getElementById('employeeAction').value = 'update';
    document.getElementById('employeeIdField').value = employee.id || '';
    const roleControl = document.getElementById('employeeRole');
    if (roleControl?.dataset.roleEditOnly === 'true') {
        roleControl.disabled = !['Employee', 'HR I', 'HR II', 'HR III', 'HR IV']
            .includes(String(employee.role || '').trim());
    }
    document.getElementById('temporaryPassword').value = '';
    document.getElementById('temporaryPasswordField')?.setAttribute('hidden', 'hidden');
    const temporaryPassword = document.getElementById('temporaryPassword');
    if (temporaryPassword) {
        temporaryPassword.required = false;
        temporaryPassword.disabled = true;
    }
    const resetPassword = document.getElementById('resetPassword');
    if (resetPassword) resetPassword.value = '';
    document.getElementById('resetPasswordField')?.removeAttribute('hidden');

    Object.values(fields).forEach(([key, targetId]) => {
        const target = document.getElementById(targetId);
        if (target) target.value = employee[key] ?? '';
    });

    openModal('employeeModal');
}

function fillRecruitmentForm(applicant) {
    if (!applicant) return;

    document.getElementById('recruitmentModalTitle').textContent = 'Edit Applicant';
    document.getElementById('recruitmentAction').value = 'update';
    document.getElementById('recruitmentId').value = applicant.id || '';
    document.getElementById('candidateName').value = applicant.candidate_name || '';
    document.getElementById('recruitmentDepartment').value = applicant.department || '';
    document.getElementById('recruitmentStatus').value = applicant.status || 'New';
    document.getElementById('recruitmentEmail').value = applicant.email || '';
    document.getElementById('recruitmentPhone').value = applicant.phone || '';
    document.getElementById('recruitmentPosition').value = applicant.position || 'Teacher';
    document.getElementById('recruitmentCoverMessage').value = applicant.cover_message || '';
    openModal('recruitmentModal');
}

function fillCredentialForm(record) {
    if (!record) return;
    document.getElementById('credentialModalTitle').textContent='Edit Credential';
    document.getElementById('credentialAction').value='update';
    document.getElementById('credentialId').value=record.id||'';
    document.getElementById('credentialEmployee').value=record.employee_id||'';
    document.getElementById('credentialType').value=record.credential_type||'';
    document.getElementById('credentialName').value=record.credential_name||'';
    document.getElementById('credentialIssued').value=record.issued_date||'';
    document.getElementById('credentialExpiry').value=record.expiry_date||'';
    document.getElementById('credentialStatus').value=record.verification_status||'Pending';
    document.getElementById('credentialReference').value=record.reference_no||'';
    document.getElementById('credentialNotes').value=record.notes||'';
    openModal('credentialModal');
}

function fillPayrollForm(record) {
    const form = document.getElementById('payrollApiForm');
    const componentNames = ['sss_contribution', 'philhealth_contribution', 'pagibig_contribution', 'other_deductions'];
    componentNames.forEach(name => {
        const field = form?.elements.namedItem(name);
        if (field) field.value = record[name] ?? '0.00';
    });
    const storedComponentTotal = componentNames.reduce((sum, name) => sum + (Number(record[name]) || 0), 0);
    if (storedComponentTotal === 0 && Number(record.deductions) > 0) {
        const otherDeductions = form?.elements.namedItem('other_deductions');
        if (otherDeductions) otherDeductions.value = record.deductions;
    }
    fillSimpleRecordForm('payrollModal', record, {
        employee_id: record.employee_id,
        position: record.position || '',
        pay_period: String(record.pay_period || '').slice(0, 7),
        basic_salary: record.basic_salary,
        deductions: record.deductions,
        status: record.status
    });
    const roleField = document.getElementById('payrollPosition');
    if (roleField) roleField.value = record.position || '';
    const title = document.getElementById('payrollModalTitle');
    if (title) title.textContent = 'Edit Payroll Record';
    updatePayrollDeductions();
}

function updatePayrollDeductions() {
    const form = document.getElementById('payrollApiForm');
    if (!form) return;
    const total = [...form.querySelectorAll('[data-payroll-deduction]')]
        .reduce((sum, field) => sum + Math.max(0, Number(field.value) || 0), 0);
    form.elements.namedItem('deductions').value = total.toFixed(2);
}

document.addEventListener('input', event => {
    if (event.target.matches('#payrollApiForm [data-payroll-deduction]')) updatePayrollDeductions();
});

async function payrollRequest(method, id = '', payload = null) {
    const page = document.querySelector('.payroll-page');
    if (!page) throw new Error('Payroll page is unavailable.');
    const base = page.dataset.apiUrl;
    const endpoint = id ? `${base}/${encodeURIComponent(id)}` : base;
    const response = await fetch(endpoint, {
        method,
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-Token': page.dataset.csrfToken || ''
        },
        ...(payload ? { body: JSON.stringify(payload) } : {})
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(result.error || 'The payroll request could not be completed.');
    return result.data;
}

async function submitPayrollForm(form, submitter) {
    const error = document.getElementById('payrollFormError');
    const action = form.elements.namedItem('payroll_action').value;
    const id = form.elements.namedItem('payroll_id').value;
    const payload = Object.fromEntries(new FormData(form).entries());
    delete payload.payroll_action;
    delete payload.payroll_id;
    const originalLabel = submitter?.querySelector('.btn-label')?.textContent || 'Save Payroll';
    if (error) { error.hidden = true; error.textContent = ''; }
    form.dataset.busy = '1';
    if (submitter) { submitter.disabled = true; submitter.setAttribute('aria-busy', 'true'); }
    const label = submitter?.querySelector('.btn-label');
    if (label) label.textContent = 'Saving...';

    try {
        await payrollRequest(action === 'create' ? 'POST' : 'PATCH', id, payload);
        closeModal('payrollModal');
        window.location.reload();
    } catch (requestError) {
        if (error) { error.textContent = requestError.message; error.hidden = false; }
        form.dataset.busy = '0';
        if (submitter) { submitter.disabled = false; submitter.removeAttribute('aria-busy'); }
        if (label) label.textContent = originalLabel;
    }
}

async function changePayrollStatus(button, status) {
    const message = document.getElementById('payrollMessage');
    button.disabled = true;
    try {
        if (status === 'Archived') await payrollRequest('DELETE', button.dataset.id);
        else await payrollRequest('PATCH', button.dataset.id, { status });
        window.location.reload();
    } catch (requestError) {
        if (message) { message.textContent = requestError.message; message.hidden = false; }
        button.disabled = false;
    }
}

function initializePayrollPage() {
    const page = document.querySelector('.payroll-page');
    if (!page) return;
    const archiveToggle = document.getElementById('payrollArchiveToggle');
    const search = document.getElementById('payrollSearch');
    const rows = [...document.querySelectorAll('[data-payroll-row]')];
    const count = document.getElementById('payrollCount');
    const emptyRow = document.getElementById('payrollEmptyRow');
    const title = document.getElementById('payrollRecordsTitle');
    const metrics = [...document.querySelectorAll('.payroll-metric')];
    let archivedView = false;

    const filterRows = () => {
        const query = (search?.value || '').trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach(row => {
            const statusMatches = archivedView ? row.dataset.status === 'archived' : row.dataset.status !== 'archived';
            const searchMatches = (row.dataset.search || '').includes(query);
            row.hidden = !(statusMatches && searchMatches);
            if (!row.hidden) visible += 1;
        });
        if (count) count.textContent = `${visible} record${visible === 1 ? '' : 's'}`;
        if (emptyRow) emptyRow.hidden = visible !== 0;
        metrics.forEach(metric => {
            const label = metric.querySelector('span');
            const value = metric.querySelector('strong');
            if (label) label.textContent = archivedView ? label.dataset.archivedLabel : label.dataset.activeLabel;
            if (value) value.textContent = archivedView ? value.dataset.archivedValue : value.dataset.activeValue;
        });
    };

    archiveToggle?.addEventListener('click', () => {
        archivedView = !archivedView;
        archiveToggle.setAttribute('aria-pressed', archivedView ? 'true' : 'false');
        archiveToggle.innerHTML = archivedView ? 'View Active' : 'View Archived';
        if (title) title.textContent = archivedView ? 'Archived Payroll' : 'Payroll Records';
        filterRows();
    });
    search?.addEventListener('input', filterRows);
    filterRows();

    document.getElementById('payrollApiForm')?.addEventListener('submit', event => {
        event.preventDefault();
        if (event.currentTarget.dataset.busy === '1') return;
        submitPayrollForm(event.currentTarget, event.submitter);
    });
}

document.addEventListener('DOMContentLoaded', initializePayrollPage);

function fillBenefitForm(record) {
    fillSimpleRecordForm('benefitModal', record, {
        employee_id: record.employee_id,
        benefit_name: record.benefit_name,
        enrolled_on: record.enrolled_on,
        status: record.status
    });
    document.querySelector('#benefitModal .modal-card h3')?.replaceChildren(document.createTextNode('Edit Benefit Enrollment'));
}

function fillTrainingForm(record) {
    fillSimpleRecordForm('trainingModal', record, {
        employee_id: record.employee_id || '',
        program_name: record.program_name,
        training_date: record.training_date,
        facilitator: record.facilitator,
        status: record.status
    });
    document.querySelector('#trainingModal .modal-card h3')?.replaceChildren(document.createTextNode('Edit Training Record'));
}

function fillDisciplinaryForm(record) {
    fillSimpleRecordForm('disciplinaryModal', record, {
        employee_id: record.employee_id,
        case_date: record.case_date,
        case_type: record.case_type,
        status: record.status,
        notes: record.notes
    });
    document.querySelector('#disciplinaryModal .modal-card h3')?.replaceChildren(document.createTextNode('Edit Case / Grievance'));
}

function renderMonthlyActivity(activity) {
    const analyticsNode = document.getElementById('dashboard-analytics');
    const pie = document.getElementById('monthlyActivityPie');
    const legend = document.getElementById('monthlyActivityLegend');
    if (!analyticsNode || !pie || !legend) return;

    const month = String(activity.month || `${new Date().getFullYear()}-${String(new Date().getMonth() + 1).padStart(2, '0')}`);
    const [year, monthNumber] = month.split('-').map(Number);
    const monthLabel = new Intl.DateTimeFormat(undefined, {month: 'long', year: 'numeric'}).format(new Date(year, monthNumber - 1, 1));
    const categories = [
        {key: 'recruits', label: 'Recent recruitment', className: 'recruits'},
        {key: 'hires', label: 'Hired', className: 'hires'},
        {key: 'leaves', label: 'Leave', className: 'leaves'}
    ];
    const counts = categories.map(category => Math.max(0, Number(activity[category.key]) || 0));
    const total = counts.reduce((sum, count) => sum + count, 0);
    const percentages = counts.map(count => total ? count / total * 100 : 0);
    const recruitEnd = percentages[0];
    const hireEnd = recruitEnd + percentages[1];
    pie.style.background = total
        ? `conic-gradient(var(--activity-recruit) 0 ${recruitEnd}%, var(--activity-hire) ${recruitEnd}% ${hireEnd}%, var(--activity-leave) ${hireEnd}% 100%)`
        : 'conic-gradient(var(--line) 0 100%)';
    pie.setAttribute('aria-label', `${monthLabel}: ${categories.map((category, index) => `${counts[index]} ${category.label}`).join(', ')}`);
    document.getElementById('monthlyActivityMonth').textContent = monthLabel;
    analyticsNode.dataset.selectedMonth = month;
    document.querySelectorAll('#monthlyActivityCalendar [data-month]').forEach(button => {
        button.setAttribute('aria-pressed', button.dataset.month === month ? 'true' : 'false');
    });
    legend.replaceChildren(...categories.map((category, index) => {
        const item = document.createElement('li');
        const marker = document.createElement('span');
        marker.className = `monthly-legend-marker ${category.className}`;
        marker.setAttribute('aria-hidden', 'true');
        const label = document.createElement('span');
        label.textContent = category.label;
        const percentage = document.createElement('strong');
        percentage.textContent = `${Math.round(percentages[index])}%`;
        item.append(marker, label, percentage);
        return item;
    }));
}

function renderMonthlyCalendar(months, selectedMonth) {
    const calendar = document.getElementById('monthlyActivityCalendar');
    if (!calendar) return;
    const formatter = new Intl.DateTimeFormat(undefined, {month: 'short'});
    calendar.replaceChildren(...months.map(activity => {
        const [year, month] = String(activity.month || '').split('-').map(Number);
        if (!year || !month) return null;
        const total = ['recruits', 'hires', 'leaves'].reduce((sum, key) => sum + Math.max(0, Number(activity[key]) || 0), 0);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'monthly-calendar-cell';
        button.dataset.month = activity.month;
        button.setAttribute('aria-pressed', activity.month === selectedMonth ? 'true' : 'false');
        button.setAttribute('aria-label', `${new Intl.DateTimeFormat(undefined, {month: 'long', year: 'numeric'}).format(new Date(year, month - 1, 1))}, ${total} ${total === 1 ? 'record' : 'records'}`);
        const label = document.createElement('span');
        label.className = 'monthly-calendar-month';
        label.textContent = formatter.format(new Date(year, month - 1, 1));
        const count = document.createElement('span');
        count.className = 'monthly-calendar-total';
        count.textContent = `${total} ${total === 1 ? 'record' : 'records'}`;
        button.append(label, count);
        return button;
    }).filter(Boolean));
}

document.addEventListener('click', event => {
    const button = event.target.closest('#monthlyActivityCalendar [data-month]');
    if (!button) return;
    const analyticsNode = document.getElementById('dashboard-analytics');
    try {
        const months = JSON.parse(analyticsNode?.dataset.monthlyActivityByMonth || '[]');
        const selectedActivity = months.find(activity => activity.month === button.dataset.month);
        if (selectedActivity) renderMonthlyActivity(selectedActivity);
    } catch {}
});

document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-action]');
    if (!trigger) return;

    switch (trigger.dataset.action) {
        case 'open-employee':
            openEmployeeModal();
            break;
        case 'open-modal':
            openCreateModal(trigger.dataset.modal);
            break;
        case 'close-modal':
            closeModal(trigger.dataset.modal);
            break;
        case 'edit-employee':
            try { fillEmployeeForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        case 'edit-recruitment':
            try { fillRecruitmentForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        case 'edit-credential':
            try { fillCredentialForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        case 'edit-payroll':
            try { fillPayrollForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        case 'archive-payroll':
            if (!trigger.dataset.confirm || window.confirm(trigger.dataset.confirm)) changePayrollStatus(trigger, 'Archived');
            break;
        case 'restore-payroll':
            changePayrollStatus(trigger, 'Ready');
            break;
        case 'edit-benefit':
            try { fillBenefitForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        case 'edit-training':
            try { fillTrainingForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        case 'edit-disciplinary':
            try { fillDisciplinaryForm(JSON.parse(trigger.dataset.record)); } catch { return; }
            break;
        default:
            break;
    }
});

document.addEventListener('click', event => {
    const modal = event.target.closest('.modal');
    if (modal && event.target === modal) closeModal(modal.id);
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal.open').forEach(modal => closeModal(modal.id));
    }
});

document.addEventListener('submit', event => {
    const submitter = event.submitter;
    if (submitter?.dataset.confirm && !window.confirm(submitter.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.id === 'jobApplicationForm') return;
    if (form.dataset.busy === '1') {
        event.preventDefault();
        return;
    }

    form.dataset.busy = '1';
    if (submitter) {
        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
        submitter.dataset.originalLabel = submitter.textContent?.trim() || '';
        const label = submitter.querySelector('.btn-label');
        if (label) {
            label.textContent = 'Saving…';
        } else if (submitter.textContent?.trim()) {
            submitter.textContent = 'Saving…';
        }
    }
});


// Keep the dashboard synchronized with the server. SSE provides push-style updates;
// a short polling fallback keeps the MVP usable behind restrictive proxies.
(() => {
    const dashboardNode = document.getElementById('dashboard-live');
    const dashboardEndpoint = dashboardNode?.dataset.endpoint;
    const realtimeEndpoint = dashboardNode?.dataset.realtimeEndpoint;
    const notificationWrap = document.querySelector('[data-notification-endpoint]');
    const notificationEndpoint = notificationWrap?.dataset.notificationEndpoint;
    const toast = document.getElementById('notification-toast');
    let knownNotificationIds = new Set();
    let knownRecruitmentIds = new Set();
    let recruitmentStateReady = false;
    let notificationStateReady = false;
    let fallbackTimer = null;

    const showNotificationToast = notification => {
        if (!toast) return;
        toast.replaceChildren();
        const icon = document.createElement('span');
        icon.className = 'notification-toast-icon';
        icon.textContent = '✓';
        const body = document.createElement('span');
        body.className = 'notification-toast-body';
        const title = document.createElement('strong');
        title.textContent = 'New HRMS notification';
        const message = document.createElement('span');
        message.textContent = String(notification.message || 'You have a new HRMS notification.');
        body.append(title, message);
        toast.append(icon, body);
        toast.hidden = false;
        window.clearTimeout(window.__agnesToastTimer);
        window.__agnesToastTimer = window.setTimeout(() => { toast.hidden = true; }, 5000);
    };

    const showRecruitmentAlert = applicant => {
        const modal = document.getElementById('liveRecruitmentModal');
        if (!modal || !applicant) return;
        const name = String(applicant.candidate_name || 'New applicant');
        const position = String(applicant.position || 'Position not specified');
        const email = String(applicant.email || '');
        const message = document.getElementById('liveRecruitmentMessage');
        const meta = document.getElementById('liveRecruitmentMeta');
        if (message) message.textContent = `${name} has submitted a new application to the St. Agnes Academy recruitment pipeline.`;
        if (meta) {
            meta.replaceChildren();
            const positionEl = document.createElement('span');
            positionEl.textContent = position;
            const emailEl = document.createElement('span');
            emailEl.textContent = email;
            meta.append(positionEl, emailEl);
        }
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    };

    const closeRecruitmentAlert = () => {
        const modal = document.getElementById('liveRecruitmentModal');
        if (!modal) return;
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
    };

    document.getElementById('closeLiveRecruitment')?.addEventListener('click', closeRecruitmentAlert);
    document.getElementById('dismissLiveRecruitment')?.addEventListener('click', closeRecruitmentAlert);
    document.getElementById('liveRecruitmentModal')?.addEventListener('click', event => {
        if (event.target === event.currentTarget) closeRecruitmentAlert();
    });

    const renderNotifications = (notifications, unreadCount) => {
        const panel = document.getElementById('notification-panel');
        const badge = document.querySelector('[data-notification-count]');
        const headButton = panel?.querySelector('.notification-read');
        if (badge) {
            badge.textContent = String(unreadCount);
            badge.hidden = unreadCount < 1;
        } else if (unreadCount > 0) {
            const bell = document.getElementById('notification-toggle');
            if (bell) {
                const next = document.createElement('span');
                next.className = 'notification-badge';
                next.dataset.notificationCount = '';
                next.textContent = String(unreadCount);
                bell.append(next);
            }
        }
        if (headButton) headButton.disabled = unreadCount < 1;
        if (!panel) return;
        let list = panel.querySelector('.notification-list');
        if (!list) {
            const empty = panel.querySelector('.notification-empty');
            if (empty) empty.remove();
            list = document.createElement('div');
            list.className = 'notification-list';
            panel.append(list);
        }
        list.replaceChildren(...notifications.map(note => {
            const item = document.createElement('div');
            item.className = 'notification-item';
            const dot = document.createElement('span');
            dot.className = 'notification-dot';
            const body = document.createElement('div');
            const message = document.createElement('p');
            message.textContent = String(note.message || '');
            const time = document.createElement('small');
            time.textContent = String(note.timestamp || '');
            body.append(message, time);
            item.append(dot, body);
            return item;
        }));
    };

    const applyUpdate = data => {
        Object.entries(data.stats || {}).forEach(([key, value]) => {
            const target = document.querySelector(`[data-live-stat="${escapeSelector(key)}"]`);
            if (target) target.textContent = String(value ?? 0);
        });
        const recruitmentList = document.querySelector('[data-live-recruitment]');
        if (recruitmentList && Array.isArray(data.recent_recruitment)) {
            if (data.recent_recruitment.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'empty-row';
                empty.textContent = 'No recent recruitment records.';
                recruitmentList.replaceChildren(empty);
            } else {
                recruitmentList.replaceChildren(...data.recent_recruitment.map(item => {
                    const li = document.createElement('li');
                    const name = document.createElement('strong');
                    name.textContent = String(item.candidate_name || 'Applicant');
                    const status = document.createElement('span');
                    status.className = 'status-pill';
                    status.textContent = String(item.status || 'New');
                    li.append(name, status);
                    return li;
                }));
            }
        }
        const activityList = document.querySelector('[data-live-activity]');
        if (activityList && Array.isArray(data.recent_activity)) {
            if (data.recent_activity.length === 0) {
                const row = document.createElement('tr');
                const empty = document.createElement('td');
                empty.className = 'empty-row';
                empty.colSpan = 4;
                empty.textContent = 'No activity has been recorded yet.';
                row.append(empty);
                activityList.replaceChildren(row);
            } else {
                activityList.replaceChildren(...data.recent_activity.slice(0, 10).map(item => {
                    const row = document.createElement('tr');
                    const values = [
                        item.actor || 'System',
                        item.actor_role || 'System',
                        [item.action, item.entity_type].filter(Boolean).map(value => String(value).replaceAll('_', ' ').replace(/\b\w/g, character => character.toUpperCase())).join(' · '),
                        item.timestamp || ''
                    ];
                    values.forEach(value => {
                        const cell = document.createElement('td');
                        cell.textContent = String(value);
                        row.append(cell);
                    });
                    return row;
                }));
            }
        }
        if (Array.isArray(data.monthly_activity_by_month)) {
            const analyticsNode = document.getElementById('dashboard-analytics');
            const nextActivityByMonth = JSON.stringify(data.monthly_activity_by_month);
            if (analyticsNode && analyticsNode.dataset.monthlyActivityByMonth !== nextActivityByMonth) {
                analyticsNode.dataset.monthlyActivityByMonth = nextActivityByMonth;
                const selectedMonth = analyticsNode.dataset.selectedMonth || '';
                renderMonthlyCalendar(data.monthly_activity_by_month, selectedMonth);
                const selectedActivity = data.monthly_activity_by_month.find(activity => activity.month === selectedMonth);
                if (selectedActivity) renderMonthlyActivity(selectedActivity);
            }
        }
        if (Array.isArray(data.recent_recruitment)) {
            const incoming = data.recent_recruitment.filter(item => item && item.id && !knownRecruitmentIds.has(String(item.id)));
            if (recruitmentStateReady && incoming.length) showRecruitmentAlert(incoming[0]);
            knownRecruitmentIds = new Set(data.recent_recruitment.map(item => String(item.id || '')));
            recruitmentStateReady = true;
        }
        if (Array.isArray(data.notifications)) {
            if (notificationStateReady) {
                const newest = data.notifications.find(note => !knownNotificationIds.has(String(note.id)));
                if (newest) showNotificationToast(newest);
            } else {
                notificationStateReady = true;
            }
            knownNotificationIds = new Set(data.notifications.map(note => String(note.id)));
            renderNotifications(data.notifications, Number(data.unread_count) || 0);
        }
    };

    window.addEventListener('agnes-dashboard-refresh', event => {
        if (event.detail) applyUpdate(event.detail);
    });

    const fallbackRefresh = async () => {
        if (!dashboardEndpoint) return;
        try {
            const response = await fetch(dashboardEndpoint, {
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                credentials: 'same-origin', cache: 'no-store'
            });
            if (!response.ok) return;
            applyUpdate(await response.json());
        } catch (_) {}
    };

    // Keep polling as a fallback for Apache/proxies that buffer SSE, but avoid
    // querying the database every few seconds on every open page.
    fallbackRefresh();
    const reliableSync = window.setInterval(fallbackRefresh, 10000);

    if (realtimeEndpoint && window.EventSource) {
        const connect = () => {
            const stream = new EventSource(realtimeEndpoint, {withCredentials: true});
            stream.addEventListener('update', event => {
                try { applyUpdate(JSON.parse(event.data)); } catch (_) {}
            });
            stream.addEventListener('close', () => {
                stream.close();
                window.setTimeout(connect, 500);
            });
            stream.addEventListener('error', () => {
                stream.close();
                window.setTimeout(connect, 2000);
            });
        };
        connect();
    }
})();

// Supabase Realtime bridge for Vercel/serverless deployments. The PHP endpoint
// issues a short-lived, role-scoped JWT; the publishable key alone never grants
// access to recruitment records.
(async () => {
    const node = document.querySelector('[data-supabase-realtime="1"]');
    if (!node || !window.supabase) return;
    const url = node.dataset.supabaseUrl;
    const key = node.dataset.supabaseKey;
    const tokenEndpoint = node.dataset.supabaseTokenEndpoint;
    const userId = node.dataset.supabaseUserId;
    if (!url || !key || !tokenEndpoint || !userId) return;

    try {
        const tokenResponse = await fetch(tokenEndpoint, {
            credentials: 'same-origin',
            headers: {'Accept': 'application/json'},
            cache: 'no-store'
        });
        if (!tokenResponse.ok) return;
        const tokenData = await tokenResponse.json();
        if (!tokenData.ok || !tokenData.token) return;

        const client = window.supabase.createClient(url, key, {
            auth: {persistSession: false, autoRefreshToken: false, detectSessionInUrl: false},
            realtime: {params: {eventsPerSecond: 5}}
        });
        client.realtime.setAuth(tokenData.token);

        const dashboardEndpoint = document.getElementById('dashboard-live')?.dataset.endpoint;
        const refresh = async () => {
            if (!dashboardEndpoint) return;
            try {
                const response = await fetch(dashboardEndpoint, {
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                    credentials: 'same-origin', cache: 'no-store'
                });
                if (response.ok) {
                    // Reuse the dashboard's live update renderer without duplicating state logic.
                    const data = await response.json();
                    window.dispatchEvent(new CustomEvent('agnes-dashboard-refresh', {detail: data}));
                }
            } catch (_) {}
        };

        const channel = client.channel('hrms-recruitment-live', {config: {private: false}})
            .on('postgres_changes', {event: 'INSERT', schema: 'public', table: 'recruitment'}, () => refresh())
            .on('postgres_changes', {event: 'INSERT', schema: 'public', table: 'notifications', filter: `user_id=eq.${userId}`}, () => refresh())
            .subscribe();

        // The JWT is intentionally short-lived. Refresh the Realtime auth token
        // before expiry rather than keeping a long-lived privileged browser token.
        const refreshToken = async () => {
            try {
                const response = await fetch(tokenEndpoint, {credentials: 'same-origin', headers: {'Accept':'application/json'}, cache:'no-store'});
                if (!response.ok) return;
                const data = await response.json();
                if (data.ok && data.token) client.realtime.setAuth(data.token);
            } catch (_) {}
        };
        window.setInterval(refreshToken, 8 * 60 * 1000);
        window.addEventListener('beforeunload', () => { client.removeChannel(channel); });
    } catch (_) {
        // Same-origin polling and SSE remain the fallback if Supabase Realtime is unavailable.
    }
})();
