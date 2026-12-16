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
