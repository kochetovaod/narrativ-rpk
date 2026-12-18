const button = document.getElementById('burger');
const menu = document.getElementById('mobileMenu');

if (button && menu) {
    const setOpen = (open) => {
        button.setAttribute('aria-expanded', String(open));
        menu.classList.toggle('active', open);
        document.documentElement.classList.toggle('menu-open', open);
    };

    button.addEventListener('click', () => setOpen(!menu.classList.contains('active')));
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a, button')) setOpen(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.classList.contains('active')) {
            setOpen(false);
            button.focus();
        }
    });
    window.matchMedia('(max-width: 1280px)').addEventListener('change', () => setOpen(false));
}
