(() => {
    const storageKey = 'attendance-magangers-theme';
    const root = document.documentElement;

    const applyTheme = (theme) => {
        const isDark = theme === 'dark';
        root.dataset.theme = isDark ? 'dark' : 'light';

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const icon = button.querySelector('.theme-toggle-icon');
            const label = button.querySelector('.theme-toggle-label');

            if (icon) icon.innerHTML = isDark ? '&#9728;' : '&#9790;';
            if (label) label.textContent = isDark ? 'Terang' : 'Gelap';

            button.setAttribute('aria-label', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
            button.setAttribute('title', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
        });
    };

    let currentTheme = root.dataset.theme || 'light';
    applyTheme(currentTheme);

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-theme-toggle]');
        if (!button) return;

        currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
        applyTheme(currentTheme);

        try {
            localStorage.setItem(storageKey, currentTheme);
        } catch (error) {
            // Keep the selected theme for this page even if storage is unavailable.
        }
    });
})();
