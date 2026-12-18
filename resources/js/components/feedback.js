import { messages } from './messages';

const modal = document.getElementById('callbackModal');
let previousFocus;

window.openCallbackModal = () => {
    previousFocus = document.activeElement;
    modal.classList.add('active');
    modal.querySelector('[name="phone"]').focus();
};
window.closeCallbackModal = () => {
    modal.classList.remove('active');
    previousFocus?.focus();
};

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal?.classList.contains('active')) window.closeCallbackModal();
});
document.querySelectorAll('a[href="#consult"]').forEach((link) => {
    link.addEventListener('click', (event) => {
        event.preventDefault();
        window.openCallbackModal();
    });
});

for (const form of document.querySelectorAll('[data-feedback]')) {
    const phone = form.elements.phone;
    phone?.addEventListener('input', () => {
        const digits = phone.value.replace(/\D/g, '').replace(/^[78]/, '').slice(0, 10);
        if (!digits) return;
        phone.value = '+7 ' + [digits.slice(0, 3), digits.slice(3, 6), digits.slice(6, 8), digits.slice(8)].filter(Boolean).join(' ');
    });
    const file = form.elements.sketch;
    const label = file?.parentElement.querySelector('span');
    const hint = label?.textContent;
    file?.addEventListener('change', () => { label.textContent = file.files[0]?.name || hint; });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        if (button.disabled) return;
        const output = form.querySelector('.feedback-result');
        button.disabled = true;
        output.textContent = messages.sending;
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' },
            });
            const data = await response.json();
            if (response.status !== 201) {
                output.textContent = response.status === 429 ? messages.retry :
                    Object.values(data.errors || {}).flat()[0] || messages.failure;
            } else {
                form.reset();
                if (data.submission_id && form.elements.submission_id) {
                    form.elements.submission_id.value = data.submission_id;
                }
                if (label) label.textContent = hint;
                output.textContent = data.message;
            }
        } catch {
            output.textContent = messages.offline;
        } finally {
            button.disabled = false;
            output.scrollIntoView({ block: 'nearest' });
        }
    });
}
