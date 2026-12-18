const catalog = document.querySelector('[data-catalog]');
if (catalog) {
    let pending;
    async function update(url, push, scroll = false) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        catalog.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'text/html' } });
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.querySelector('[data-catalog]');
            if (controller.signal.aborted) return;
            if (!response.ok || !next) throw new Error('catalog');
            const focus = document.activeElement;
            const focused = catalog.contains(focus) && focus.name;
            catalog.replaceChildren(...next.childNodes);
            if (push) history.pushState(null, '', url);
            if (scroll) catalog.scrollIntoView({ block: 'start' });
            else if (focused) {
                [...catalog.querySelectorAll('[name]')].find(el => el.name === focused && el.value === focus.value)
                    ?.focus({ preventScroll: true });
            }
        } catch (error) {
            if (error.name !== 'AbortError') location.assign(url);
        } finally {
            if (controller === pending) catalog.removeAttribute('aria-busy');
        }
    }

    catalog.addEventListener('submit', event => {
        if (event.target.id !== 'filter-form') return;
        event.preventDefault();
        const url = new URL(event.target.action);
        const params = new URLSearchParams(new FormData(event.target));
        for (const key of ['min_price', 'max_price']) if (!params.get(key)) params.delete(key);
        if (params.get('sort') === 'sort') params.delete('sort');
        url.search = params.toString();
        update(url, true);
    });
    catalog.addEventListener('change', event => {
        if (event.target.matches('input[type=checkbox], select[name=sort]')) event.target.form.requestSubmit();
    });
    catalog.addEventListener('click', event => {
        const link = event.target.closest('a[data-catalog-link]');
        if (!link || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        update(link.href, true, true);
    });
    window.addEventListener('popstate', () => update(location.href, false));
}