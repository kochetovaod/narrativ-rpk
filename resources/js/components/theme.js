import { messages } from './messages';

const toggle = document.querySelector('.theme-toggle');

if (toggle) {
    const root = document.documentElement;
    const applyTheme = (theme) => {
        const dark = theme === 'dark';
        root.dataset.theme = dark ? 'dark' : 'light';
        toggle.setAttribute('aria-pressed', String(dark));
        toggle.title = dark ? messages.light : messages.dark;
    };

    applyTheme(root.dataset.theme);
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        applyTheme(root.dataset.theme === 'light' ? 'dark' : 'light');
        try {
            localStorage.setItem('narrativ.theme', root.dataset.theme);
        } catch {
            // В приватном режиме переключение доступно и без сохранения.
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === 'narrativ.theme' || event.key === null) {
            applyTheme(event.newValue);
        }
    });
}
