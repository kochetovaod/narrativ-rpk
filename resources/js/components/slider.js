// Браузер обрабатывает горизонтальные жесты и привязку к границам слайда.
document.querySelectorAll('[data-bridge]').forEach((bridge) => {
    const track = bridge.querySelector('.bridge__track');
    const steps = [...bridge.querySelectorAll('[data-slide]')];
    if (!steps.length) return;
    const current = () => Math.round(track.scrollLeft / track.clientWidth);
    const show = (index) => {
        const next = (index + steps.length) % steps.length;
        track.scrollTo({ left: next * track.clientWidth });
    };

    steps.forEach((button, index) => button.addEventListener('click', () => show(index)));
    bridge.querySelectorAll('[data-step]').forEach((button) => {
        button.addEventListener('click', () => show(current() + Number(button.dataset.step)));
    });
    bridge.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            show(current() + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
    const sync = () => {
        const active = current();
        steps.forEach((button, index) => button.setAttribute('aria-current', String(index === active)));
    };
    track.addEventListener('scroll', sync, { passive: true });
    new ResizeObserver(sync).observe(track);
});
