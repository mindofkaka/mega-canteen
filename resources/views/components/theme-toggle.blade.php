<div
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !document.documentElement.classList.contains('dark');
            const theme = this.dark ? 'dark' : 'light';

            if (window.MegaCanteenTheme) {
                window.MegaCanteenTheme.applyTheme(theme);
            } else {
                document.documentElement.classList.toggle('dark', this.dark);
                document.documentElement.dataset.theme = theme;
                sessionStorage.setItem('theme', theme);
                try {
                    localStorage.setItem('flux.appearance', theme);
                } catch {}
            }
        },
        syncTheme(event) {
            this.dark = event.detail.theme === 'dark';
        }
    }"
    x-on:mega-canteen-theme-changed.window="syncTheme($event)"
>
    <button
        type="button"
        @click="toggle"
        class="arcade-button arcade-button-outline inline-flex min-h-9 items-center gap-2 px-3 text-xs"
        :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
    >
        <span aria-hidden="true" x-text="dark ? '☀' : '◐'"></span>
        <span x-text="dark ? 'LIGHT' : 'DARK'"></span>
    </button>
</div>