const themeStorageKey = 'theme';

function readSessionTheme() {
    try {
        const theme = sessionStorage.getItem(themeStorageKey);

        return theme === 'dark' || theme === 'light' ? theme : null;
    } catch {
        return null;
    }
}

function applyTheme(theme) {
    if (theme !== 'dark' && theme !== 'light') {
        return;
    }

    document.documentElement.classList.toggle('dark', theme === 'dark');
    document.documentElement.dataset.theme = theme;

    try {
        sessionStorage.setItem(themeStorageKey, theme);
        localStorage.setItem('flux.appearance', theme);
    } catch {}

    window.dispatchEvent(new CustomEvent('mega-canteen-theme-changed', {
        detail: { theme },
    }));
}

function applyStoredSessionTheme() {
    const theme = readSessionTheme();

    if (theme) {
        applyTheme(theme);
    }
}

window.MegaCanteenTheme = {
    applyTheme,
    applyStoredSessionTheme,
};

applyStoredSessionTheme();

document.addEventListener('livewire:navigated', () => {
    applyStoredSessionTheme();
    window.requestAnimationFrame(applyStoredSessionTheme);
    window.setTimeout(applyStoredSessionTheme, 50);
});

window.addEventListener('pageshow', applyStoredSessionTheme);