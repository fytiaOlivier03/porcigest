const themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');

function updateThemeToggleButtons(isDark) {
    const label = isDark ? 'Activer le mode clair' : 'Activer le mode sombre';

    themeToggleButtons.forEach((button) => {
        button.setAttribute('aria-label', label);
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('title', label);
        button.querySelector('[data-theme-label]').textContent = label;
        button.querySelector('[data-theme-icon="moon"]').classList.toggle('hidden', isDark);
        button.querySelector('[data-theme-icon="sun"]').classList.toggle('hidden', !isDark);
    });
}

if (themeToggleButtons.length > 0) {
    const isDark = document.documentElement.classList.contains('dark');
    updateThemeToggleButtons(isDark);

    themeToggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const nextIsDark = !document.documentElement.classList.contains('dark');

            document.documentElement.classList.toggle('dark', nextIsDark);
            updateThemeToggleButtons(nextIsDark);

            try {
                window.localStorage.setItem('porcigest-theme', nextIsDark ? 'dark' : 'light');
            } catch (error) {
                console.warn('La préférence de thème ne peut pas être enregistrée.', error);
            }
        });
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const inputId = button.getAttribute('aria-controls');
    const passwordInput = inputId ? document.getElementById(inputId) : null;

    if (!(passwordInput instanceof HTMLInputElement)) {
        return;
    }

    const label = button.querySelector('[data-password-toggle-label]');
    const visibleIcon = button.querySelector('[data-password-icon="visible"]');
    const hiddenIcon = button.querySelector('[data-password-icon="hidden"]');

    if (!label || !visibleIcon || !hiddenIcon) {
        return;
    }

    button.classList.remove('hidden');
    button.addEventListener('click', () => {
        const showPassword = passwordInput.type === 'password';
        const buttonLabel = showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe';

        passwordInput.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-label', buttonLabel);
        button.setAttribute('title', buttonLabel);
        button.setAttribute('aria-pressed', String(showPassword));
        label.textContent = buttonLabel;
        visibleIcon.classList.toggle('hidden', showPassword);
        hiddenIcon.classList.toggle('hidden', !showPassword);
    });
});

const logoutDialog = document.querySelector('[data-logout-dialog]');

if (logoutDialog instanceof HTMLDialogElement) {
    document.querySelectorAll('[data-logout-trigger]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('details')?.removeAttribute('open');
            logoutDialog.showModal();
        });
    });

    logoutDialog.querySelector('[data-logout-cancel]').addEventListener('click', () => {
        logoutDialog.close();
    });
}
