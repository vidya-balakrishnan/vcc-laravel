/*
| Small progressive enhancements. Every screen works without JavaScript.
*/

// Show / hide password fields.
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (!toggle) return;
    const input = document.getElementById(toggle.dataset.passwordToggle);
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(reveal));
    toggle.querySelector('[data-icon-show]')?.toggleAttribute('hidden', reveal);
    toggle.querySelector('[data-icon-hide]')?.toggleAttribute('hidden', !reveal);
});

// Elements that only apply to one sign-in method (local password vs directory).
const syncSignInMethod = () => {
    const checked = document.querySelector('input[name="LDAP"]:checked');
    if (!checked) return;
    const directory = checked.value === '1';
    document.querySelectorAll('[data-show-when-local]').forEach((el) => {
        el.hidden = directory;
        el.querySelectorAll('input').forEach((input) => (input.disabled = directory));
    });
    document.querySelectorAll('[data-show-when-directory]').forEach((el) => (el.hidden = !directory));
};
document.addEventListener('change', (event) => {
    if (event.target.matches('input[name="LDAP"]')) syncSignInMethod();
});
syncSignInMethod();

// Confirmation dialogs: <button data-confirm="dialog-id">.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) document.getElementById(opener.dataset.dialogOpen)?.showModal();
    const closer = event.target.closest('[data-dialog-close]');
    if (closer) closer.closest('dialog')?.close();
});

// Prevent double submission and show progress.
document.addEventListener('submit', (event) => {
    const button = event.target.querySelector('[data-loading-text]');
    if (!button) return;
    button.disabled = true;
    button.querySelector('[data-label]').textContent = button.dataset.loadingText;
    button.querySelector('[data-spinner]')?.removeAttribute('hidden');
});

// Mobile navigation drawer.
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-nav-open]')) document.documentElement.classList.add('nav-open');
    if (event.target.closest('[data-nav-close]')) document.documentElement.classList.remove('nav-open');
});

// Auto-dismiss flash messages.
document.querySelectorAll('[data-autodismiss]').forEach((el) => {
    setTimeout(() => el.classList.add('opacity-0', 'translate-y-1'), 5000);
    setTimeout(() => el.remove(), 5400);
});

// ---------------------------------------------------------------------------
// Multisite client form: site/account pairs, permission-dependent sections, call types.
// ---------------------------------------------------------------------------
const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

const permissionBox = (name) => document.querySelector(`[data-client-permission="${name}"]`);

const syncPermissionSections = () => {
    document.querySelectorAll('[data-show-with-permission]').forEach((section) => {
        const enabled = permissionBox(section.dataset.showWithPermission)?.checked ?? false;
        section.hidden = !enabled;
    });
};

document.addEventListener('change', (event) => {
    const name = event.target.dataset?.clientPermission;
    if (!name) return;
    // Recordings require call logs (same rule as the .NET form).
    if (name === 'recordings' && event.target.checked) permissionBox('callLogs').checked = true;
    if (name === 'callLogs' && !event.target.checked) permissionBox('recordings').checked = false;
    syncPermissionSections();
    if (name === 'dispatch' && event.target.checked) loadCallTypes();
});

const pairSection = document.querySelector('[data-site-accounts]');

const currentPairs = () => [...document.querySelectorAll('[data-pair]')].map((row) => ({
    site: row.querySelector('input[name$="[site]"]').value,
    account: row.querySelector('input[name$="[account]"]').value,
}));

const renumberPairs = () => {
    document.querySelectorAll('[data-pair]').forEach((row, index) => {
        row.querySelectorAll('input[type=hidden]').forEach((input) => {
            input.name = input.name.replace(/pairs\[\d+\]/, `pairs[${index}]`);
        });
    });
    const empty = document.querySelector('[data-pair-empty]');
    if (empty) empty.hidden = document.querySelectorAll('[data-pair]').length > 0;
};

async function loadCallTypes() {
    const box = document.querySelector('[data-call-types]');
    if (!box || box.hidden) return;
    const list = box.querySelector('[data-call-type-list]');
    const status = box.querySelector('[data-call-type-status]');
    const checked = new Set([...list.querySelectorAll('input:checked')].map((i) => i.value));
    const params = new URLSearchParams();
    currentPairs().forEach((pair, i) => {
        params.append(`pairs[${i}][site]`, pair.site);
        params.append(`pairs[${i}][account]`, pair.account);
    });
    status.textContent = 'Loading call types…';
    try {
        const response = await fetch(`${box.dataset.callTypesUrl}?${params}`, { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message);
        const keep = [...list.querySelectorAll('input:checked')].filter((i) => !data.callTypes.some((c) => c.value === i.value));
        list.innerHTML = data.callTypes.map((c) => `
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="call_types[]" value="${escapeHtml(c.value)}" class="size-4 rounded accent-brand-600" ${checked.has(c.value) ? 'checked' : ''}>
                ${escapeHtml(c.label)}
            </label>`).join('');
        keep.forEach((input) => list.append(input.closest('label')));
        status.textContent = data.callTypes.length ? `${data.callTypes.length} call types available.` : 'These accounts have no call types.';
    } catch (error) {
        status.textContent = error.message || 'Call types could not be loaded.';
    }
}

if (pairSection) {
    const siteSelect = pairSection.querySelector('[data-pair-site]');
    const accountInput = pairSection.querySelector('[data-pair-account]');
    const options = pairSection.querySelector('datalist');
    const addButton = pairSection.querySelector('[data-pair-add]');
    const status = pairSection.querySelector('[data-pair-status]');
    const list = pairSection.querySelector('[data-pair-list]');
    let accounts = [];

    // A single-site form (Client Users) has its site fixed: no site badge on rows, accounts load at once.
    const singleSite = pairSection.hasAttribute('data-single-site');

    siteSelect.addEventListener('change', async (event) => {
        accounts = [];
        options.innerHTML = '';
        accountInput.value = '';
        accountInput.disabled = addButton.disabled = !siteSelect.value;
        if (!siteSelect.value) return;
        status.textContent = 'Loading accounts…';
        try {
            const response = await fetch(pairSection.dataset.accountsUrl.replace('__SITE__', siteSelect.value), { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message);
            accounts = data.accounts;
            options.innerHTML = accounts.map((a) => `<option value="${escapeHtml(a.number)}">${escapeHtml(a.label)}</option>`).join('');
            status.textContent = `${accounts.length} accounts at this site. Start typing to filter.`;
        } catch (error) {
            status.textContent = `${error.message || 'Accounts could not be loaded.'} You can still type an account number.`;
        }
        if (event.isTrusted) accountInput.focus();
    });

    addButton.addEventListener('click', () => {
        const account = accountInput.value.trim();
        if (!siteSelect.value || !account) return;
        if (currentPairs().some((p) => p.site === siteSelect.value && p.account === account)) {
            status.textContent = 'That site account is already in the list.';
            return;
        }
        const name = accounts.find((a) => a.number === account)?.name ?? '';
        const index = document.querySelectorAll('[data-pair]').length;
        list.insertAdjacentHTML('beforeend', `
            <li class="flex items-center gap-3 px-4 py-2.5 text-sm" data-pair>
                <input type="hidden" name="pairs[${index}][site]" value="${escapeHtml(siteSelect.value)}">
                <input type="hidden" name="pairs[${index}][account]" value="${escapeHtml(account)}">
                ${singleSite ? '' : `<span class="inline-flex items-center gap-1 rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700 ring-1 ring-inset ring-brand-600/20">${escapeHtml(siteSelect.selectedOptions[0].text)}</span>`}
                <span class="font-mono text-slate-700">${escapeHtml(account)}</span>
                <span class="truncate text-slate-500">${escapeHtml(name)}</span>
                <button type="button" class="ml-auto rounded-md p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600" data-pair-remove aria-label="Remove ${escapeHtml(account)}">✕</button>
            </li>`);
        renumberPairs();
        accountInput.value = '';
        status.textContent = `Added ${account}.`;
        loadCallTypes();
    });

    accountInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            addButton.click();
        }
    });

    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-pair-remove]');
        if (!remove) return;
        remove.closest('[data-pair]').remove();
        renumberPairs();
        loadCallTypes();
    });

    syncPermissionSections();
    loadCallTypes();
    if (singleSite && siteSelect.value) siteSelect.dispatchEvent(new Event('change'));
}

// Re-open a dialog after a validation error inside it.
document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => dialog.showModal());

/*
| Calls page: expandable detail rows, dialogs loaded on demand and the recording player.
| Without JavaScript every link still opens the detail as its own page.
*/
const loadFragment = async (url, target) => {
    target.innerHTML = '<p class="text-sm text-slate-500">Loading…</p>';
    try {
        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
        // 503 carries a readable explanation (e.g. OpenAnswer or Call Scripter is down).
        target.innerHTML = response.ok || response.status === 503 ? await response.text() : '<p class="text-sm text-rose-600">This could not be loaded. Please try again.</p>';
    } catch {
        target.innerHTML = '<p class="text-sm text-rose-600">This could not be loaded. Check your connection and try again.</p>';
    }
};

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-detail-toggle]');
    if (toggle) {
        const row = document.getElementById(toggle.dataset.detailToggle);
        const body = row?.querySelector('[data-detail-body]');
        if (!row || !body) return;
        const sameView = row.dataset.loadedFrom === toggle.dataset.url;
        const open = !row.hidden && sameView;
        document.querySelectorAll(`[data-detail-toggle="${toggle.dataset.detailToggle}"]`).forEach((b) => b.setAttribute('aria-expanded', 'false'));
        row.hidden = open;
        if (!open) {
            toggle.setAttribute('aria-expanded', 'true');
            if (!sameView) {
                row.dataset.loadedFrom = toggle.dataset.url;
                loadFragment(toggle.dataset.url, body);
            }
        }
        return;
    }

    const loader = event.target.closest('[data-dialog-load]');
    if (loader) {
        event.preventDefault();
        const dialog = document.getElementById(loader.dataset.dialogLoad);
        dialog.querySelector('[data-dialog-heading]').textContent = loader.dataset.dialogTitle || 'Details';
        loadFragment(loader.href, dialog.querySelector('[data-dialog-body]')).then(() => dialog.querySelector('textarea')?.focus());
        dialog.showModal();
        return;
    }

    const play = event.target.closest('[data-play]');
    if (play) {
        const player = document.querySelector('[data-player]');
        const audio = player.querySelector('[data-player-audio]');
        player.querySelector('[data-player-title]').textContent = play.dataset.playTitle || '';
        player.querySelector('[data-player-download]').href = play.dataset.download;
        player.querySelector('[data-player-error]').classList.add('hidden');
        audio.src = play.dataset.play;
        player.showModal();
        audio.play().catch(() => {});
    }
});

document.querySelector('[data-player-audio]')?.addEventListener('error', () => {
    document.querySelector('[data-player-error]')?.classList.remove('hidden');
});

document.querySelector('[data-player]')?.addEventListener('close', (event) => {
    const audio = event.target.querySelector('[data-player-audio]');
    audio.pause();
    audio.removeAttribute('src');
    audio.load();
});

// Fold the desktop sidebar to icons; remembered in this browser.
const syncSidebarToggle = () => {
    const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.setAttribute('aria-expanded', String(!collapsed));
        button.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
        button.querySelector('[data-sidebar-toggle-label]').textContent = button.title;
    });
};
document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-sidebar-toggle], [data-sidebar-toggle-chip]')) return;
    const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
    try { localStorage.setItem('vcc.sidebar', collapsed ? 'collapsed' : 'expanded'); } catch {}
    syncSidebarToggle();
});
syncSidebarToggle();

// System minder form: show repeat hours / days only for the frequencies that use them.
document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-frequency]')) return;
    document.querySelectorAll('[data-show-for-frequency]').forEach((el) => {
        el.hidden = !el.dataset.showForFrequency.split(',').includes(event.target.value);
    });
});

// Reorderable lists (on-call contacts and calling order): up / down buttons move the row;
// the form submits rows in their on-screen order.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-move]');
    if (!button) return;
    const item = button.closest('[data-reorder-item]');
    const sibling = button.dataset.move === 'up' ? item?.previousElementSibling : item?.nextElementSibling;
    if (!item || !sibling) return;
    button.dataset.move === 'up' ? sibling.before(item) : sibling.after(item);
    button.focus();
});

// On-call contact rows: add from the template, remove new rows, show the fields of the chosen type.
const syncContactRow = (row) => {
    const type = row.querySelector('[data-contact-type]')?.value;
    if (!type) return;
    row.querySelectorAll('[data-contact-for]').forEach((el) => (el.hidden = el.dataset.contactFor !== type));
    const input = row.querySelector('input[name$="[contact]"]');
    if (input) input.placeholder = type === '3' ? 'name@example.com' : type === '5' ? 'Mobile number' : 'Phone number';
};
let contactKey = 0;
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-contact-add]')) {
        const template = document.querySelector('[data-contact-template]');
        const rows = document.querySelector('[data-contact-rows]');
        if (!template || !rows) return;
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__KEY__', `js${Date.now()}${contactKey++}`));
        rows.lastElementChild?.querySelector('input[name$="[contact]"]')?.focus();
    }
    const remove = event.target.closest('[data-contact-remove]');
    if (remove) remove.closest('[data-contact-row]')?.remove();
});
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-contact-type]')) syncContactRow(event.target.closest('[data-contact-row]'));
});

// On-call schedules: only show the fields of the chosen schedule type.
const syncSchedule = () => {
    const checked = document.querySelector('[data-schedule-type]:checked');
    if (!checked) return;
    document.querySelectorAll('[data-schedule-for]').forEach((el) => {
        const off = !el.dataset.scheduleFor.split(' ').includes(checked.value);
        el.hidden = off;
        el.querySelectorAll('input, select').forEach((input) => (input.disabled = off));
    });
};
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-schedule-type]')) syncSchedule();
});
syncSchedule();
