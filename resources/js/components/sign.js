import { messages } from './messages';

const tool = document.querySelector('[data-sign]');
if (tool) initSign(tool);

function initSign(form) {
    const field = name => form.elements['sign[' + name + ']'];
    const output = form.querySelector('output');
    const canvas = form.querySelector('canvas');
    const sample = form.querySelector('[data-lettering]');
    const link = form.querySelector('.sign-switch');
    const inputs = [...form.querySelectorAll('[name^="sign["]')];
    const draw = canvas ? initFacade(form, canvas, field) : () => {
        sample.textContent = field('text').value;
        sample.style.fontFamily = field('font').value;
        sample.style.color = field('color').value;
        sample.dataset.kind = field('kind').value;
        form.querySelector('[data-basis]').textContent = ({
            letters: messages.lettersHint,
            neon: messages.neonHint,
            box: messages.boxHint,
        })[field('kind').value];
    };

    // Передаём только параметры макета, без контактов и фотографии.
    const storageKey = 'narrativ.sign';
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey));
        sessionStorage.removeItem(storageKey);
        for (const input of inputs) {
            if (saved?.[input.name] == null) continue;
            if (input.type === 'checkbox') input.checked = saved[input.name];
            else input.value = saved[input.name];
        }
    } catch { /* Хранилище может быть отключено. */ }
    link?.addEventListener('click', () => {
        const data = Object.fromEntries(inputs.map(input => [input.name, input.type === 'checkbox' ? input.checked : input.value]));
        try { sessionStorage.setItem(storageKey, JSON.stringify(data)); } catch {}
    });

    let timer;
    let pending;
    function update() {
        const neon = field('kind').value === 'neon';
        form.querySelector('[data-length]').hidden = !neon;
        field('length').disabled = !neon;
        field('length').required = neon;
        draw();
        pending?.abort();
        clearTimeout(timer);
        if (!inputs.every(input => input.validity.valid)) {
            output.textContent = messages.check;
            return;
        }
        output.textContent = '…';
        timer = setTimeout(async () => {
            pending = new AbortController();
            const body = new FormData();
            for (const input of [...inputs, form.elements.tool, form.elements._token]) {
                if (!input.disabled && (input.type !== 'checkbox' || input.checked)) body.append(input.name, input.value);
            }
            try {
                const response = await fetch(form.dataset.estimate, {
                    method: 'POST', headers: { Accept: 'application/json' }, body, signal: pending.signal,
                });
                output.textContent = response.ok ? (await response.json()).price : messages.unavailable;
            } catch (error) {
                if (error.name !== 'AbortError') output.textContent = messages.unavailable;
            }
        }, 320);
    }
    inputs.forEach(input => input.addEventListener('input', update));
    form.addEventListener('reset', () => setTimeout(update));
    update();
    document.fonts.ready.then(draw);
}

function initFacade(form, canvas, field) {
    const ctx = canvas.getContext('2d');
    const get = name => form.querySelector('[data-' + name + ']');
    const scale = get('scale');
    let x = .5, y = .32, image, dragging = false, source = 0;

    function facade() {
        const wall = ctx.createLinearGradient(0, 0, 1400, 840);
        wall.addColorStop(0, '#e1c59c');
        wall.addColorStop(1, '#ad8159');
        ctx.fillStyle = wall;
        ctx.fillRect(0, 0, 1440, 900);
        ctx.fillStyle = '#79563b';
        for (let i = 0; i < 900; i += 74) ctx.fillRect(0, i, 1440, 2);
        ctx.fillStyle = '#3a302b';
        ctx.fillRect(0, 135, 1440, 310);
        ctx.fillStyle = '#221f1c';
        ctx.fillRect(0, 445, 1440, 26);
        for (let i = 0; i < 5; i++) {
            const left = 54 + i * 270;
            ctx.fillStyle = '#302822';
            ctx.fillRect(left, 480, 252, 420);
            const glass = ctx.createLinearGradient(left,480,left+220,830);
            glass.addColorStop(0,'#7c9097');
            glass.addColorStop(.45,'#324048');
            glass.addColorStop(1,'#b5865c');
            ctx.fillStyle = glass;
            ctx.fillRect(left+12,492,228,408);
            ctx.fillStyle = '#332b26';
            ctx.fillRect(left,575,252,11);
        }
    }

    function draw() {
        const w = canvas.width, h = canvas.height;
        if (image) ctx.drawImage(image, 0, 0, w, h);
        else facade();
        if (get('night').checked) {
            ctx.fillStyle = '#06112999';
            ctx.fillRect(0, 0, w, h);
        }
        if (get('before').checked) return;
        const text = field('text').value.trim();
        if (!text) return;
        const color = field('color').value;
        const kind = field('kind').value;
        const width = w * Number(scale.value) / 100;
        const height = Math.min(h * .88, width * Number(field('height').value) / Math.max(1,Number(field('width').value)));
        if (!height) return;
        ctx.save();
        ctx.translate(x*w, y*h);
        ctx.font = 'bold 100px "' + field('font').value + '"';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.shadowColor = '#1e120c99';
        ctx.shadowBlur = 12;
        ctx.shadowOffsetY = 7;
        if (kind === 'box') {
            ctx.fillStyle = '#222123';
            ctx.fillRect(-width/2,-height/2,width,height);
            ctx.strokeStyle = color;
            ctx.lineWidth = 3;
            ctx.strokeRect(-width/2,-height/2,width,height);
        }
        const factor = kind === 'box' ? .76 : 1;
        ctx.scale(width * factor / Math.max(ctx.measureText(text).width,1),height * factor / 78);
        if (kind === 'letters') {
            ctx.fillStyle = '#452f24';
            ctx.fillText(text, 2, 5);
        }
        ctx.shadowOffsetY = 0;
        ctx.shadowColor = color;
        ctx.shadowBlur = kind === 'neon' || get('night').checked ? 25 : 2;
        ctx.fillStyle = color;
        if (kind === 'neon') {
            ctx.strokeStyle = color;
            ctx.lineWidth = 2;
            ctx.strokeText(text,0,0);
        } else ctx.fillText(text,0,0);
        ctx.restore();
    }

    function position(event) {
        const box = canvas.getBoundingClientRect();
        x = Math.max(0, Math.min(1, (event.clientX - box.left) / box.width));
        y = Math.max(0, Math.min(1, (event.clientY - box.top) / box.height));
        draw();
    }
    canvas.addEventListener('pointerdown', event => {
        canvas.setPointerCapture(event.pointerId);
        dragging = true;
        position(event);
    });
    canvas.addEventListener('pointermove', event => { if (dragging) position(event); });
    canvas.addEventListener('lostpointercapture', () => { dragging = false; });
    canvas.addEventListener('keydown', event => {
        const delta = {ArrowUp:[0,-.01],ArrowDown:[0,.01],ArrowLeft:[-.01,0],ArrowRight:[.01,0]}[event.key];
        if (!delta) return;
        event.preventDefault();
        x = Math.min(1,Math.max(0,x+delta[0]));
        y = Math.min(1,Math.max(0,y+delta[1]));
        draw();
    });
    for (const key of ['night','before','scale']) get(key).addEventListener('input', draw);

    function load(url, local = false) {
        const id = ++source;
        const photo = new Image();
        if (!local) photo.crossOrigin = 'anonymous';
        photo.onload = () => {
            if (local) URL.revokeObjectURL(url);
            if (source !== id) return;
            image = photo;
            const size = Math.min(1, 2000 / Math.max(photo.width,photo.height));
            canvas.width = Math.max(1,Math.round(photo.width * size));
            canvas.height = Math.max(1,Math.round(photo.height * size));
            draw();
        };
        photo.onerror = () => {
            if (local) URL.revokeObjectURL(url);
            get('hint').textContent = messages.badImage;
        };
        photo.src = url;
    }
    if (canvas.dataset.facade) load(canvas.dataset.facade);
    get('photo').addEventListener('change', event => {
        const file = event.target.files[0];
        if (!file) return;
        if (!['image/jpeg','image/webp','image/png'].includes(file.type) || file.size > 15*1024*1024) {
            get('hint').textContent = messages.largeImage;
            return;
        }
        load(URL.createObjectURL(file), true);
    });
    get('save').addEventListener('click', () => {
        canvas.toBlob(blob => {
            if (!blob) return;
            const link = document.createElement('a');
            link.download = 'narrativ.png';
            link.href = URL.createObjectURL(blob);
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 5000);
        });
    });
    return draw;
}
