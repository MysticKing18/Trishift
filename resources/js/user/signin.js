/* Password visibility */

function setupPasswordToggle(form) {
    const passwordInput = form.querySelector('#signin-password');
    const toggleButton = form.querySelector('[data-password-toggle]');

    if (!passwordInput || !toggleButton) {
        return;
    }

    toggleButton.addEventListener('click', () => {
        const showPassword = passwordInput.type === 'password';

        passwordInput.type = showPassword ? 'text' : 'password';
        toggleButton.setAttribute('aria-pressed', String(showPassword));
        toggleButton.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
    });
}

/* Keep the frontend preview separate from real authentication. */

function setupSignInFeedback(form) {
    const statusMessage = form.querySelector('[data-sign-in-status]');

    if (form.dataset.authConnected === 'true' || !statusMessage) {
        return;
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        statusMessage.textContent = 'Sign in is currently unavailable. Please contact your administrator.';
        statusMessage.hidden = false;
    });
}

function setupSignInLoading(form) {
    const button = form.querySelector('.ts-signin-submit');
    const label = button?.querySelector('span');

    form.addEventListener('submit', () => {
        if (!button || !form.reportValidity()) return;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        if (label) label.textContent = 'Signing in…';
    });
}

/* Page initialization */

const signInForm = document.querySelector('[data-sign-in-form]');

if (signInForm) {
    setupPasswordToggle(signInForm);
    setupSignInFeedback(signInForm);
    setupSignInLoading(signInForm);
}
