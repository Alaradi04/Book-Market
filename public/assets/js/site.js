const verification = document.querySelector('[data-verification]');
if (verification) {
    const code = document.getElementById('code');
    const resend = document.getElementById('resend');
    const started = Date.now();
    const clock = seconds => [Math.floor(seconds / 60), seconds % 60]
        .map(value => String(value).padStart(2, '0')).join(':');

    if (code) {
        const row = document.createElement('div');
        row.className = 'code-digits';
        row.dir = 'ltr';
        const digits = Array.from({ length: 6 }, (_, index) => {
            const field = document.createElement('input');
            field.type = 'text';
            field.inputMode = 'numeric';
            field.pattern = '[0-9]';
            field.required = true;
            field.autocomplete = index === 0 ? 'one-time-code' : 'off';
            field.setAttribute('aria-label', 'Digit ' + (index + 1) + ' of 6');
            field.addEventListener('focus', () => field.select());
            field.addEventListener('click', () => field.select());
            field.addEventListener('keydown', event => {
                if (event.key === 'Backspace' && !field.value && index) {
                    event.preventDefault();
                    digits[index - 1].value = '';
                    digits[index - 1].focus();
                } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                    event.preventDefault();
                    digits[index + (event.key === 'ArrowLeft' ? -1 : 1)]?.focus();
                }
            });
            function distribute(text) {
                const numbers = text.replace(/\D/g, '');
                const start = numbers.length >= 6 ? 0 : index;
                if (!numbers) field.value = '';
                for (const [offset, digit] of [...numbers.slice(0, 6 - start)].entries()) {
                    digits[start + offset].value = digit;
                }
                digits[Math.min(5, start + numbers.length)].focus();
            }
            field.addEventListener('input', event => distribute(event.data ?? field.value));
            field.addEventListener('paste', event => {
                event.preventDefault();
                distribute(event.clipboardData.getData('text'));
            });
            row.append(field);
            return field;
        });
        code.type = 'hidden';
        code.after(row);
        code.form.addEventListener('submit', () => {
            code.value = digits.map(field => field.value).join('');
        });
    }

    function tick() {
        const elapsed = Math.floor((Date.now() - started) / 1000);
        const wait = Number(verification.dataset.cooldown) - elapsed;
        const left = Number(verification.dataset.expiry) - elapsed;
        resend.disabled = wait > 0;
        resend.textContent = wait > 0 ? 'Resend code in ' + clock(wait) : 'Send another code';
        if (code && left > 0) {
            document.getElementById('expiry').textContent = clock(left);
        } else if (code && !code.form.hidden) {
            const state = document.getElementById('verification-state');
            state.hidden = false;
            state.textContent = 'Your code expired. Request a new code.';
            if (code.form.contains(document.activeElement)) resend.focus();
            code.form.hidden = true;
        }
        if (wait <= 0 && left <= 0) clearInterval(timer);
    }
    const timer = setInterval(tick, 1000);
    tick();
}

const header = document.querySelector('.site-header');
if (header) {
    const trigger = header.querySelector('.nav-trigger');
    const links = header.querySelector('#site-links');
    const account = header.querySelector('.account-menu');
    const desktop = window.matchMedia('(min-width: 64rem)');

    function setNavigation(open) {
        trigger.hidden = desktop.matches;
        links.hidden = !desktop.matches && !open;
        trigger.setAttribute('aria-expanded', String(!links.hidden));
        if (!open && account) account.open = false;
    }

    setNavigation(false);
    desktop.addEventListener('change', () => {
        const focused = document.activeElement;
        setNavigation(false);
        if (desktop.matches && focused === trigger) links.querySelector('a').focus();
        else if (links.hidden && links.contains(focused)) trigger.focus();
    });
    trigger.addEventListener('click', () => setNavigation(links.hidden));
    header.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (account?.open) {
            account.open = false;
            account.querySelector('summary').focus();
        } else if (!desktop.matches && !links.hidden) {
            setNavigation(false);
            trigger.focus();
        }
    });
    function closeOutside(event) {
        if (!header.contains(event.target)) setNavigation(false);
        else if (account && !account.contains(event.target)) account.open = false;
    }
    document.addEventListener('click', closeOutside);
    document.addEventListener('focusin', closeOutside);
}

for (const button of document.querySelectorAll('.toggle')) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const label = input.labels[0].textContent.toLowerCase();
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', button.textContent + ' ' + label);
    });
}

const bookContact = document.querySelector('#book-contact-number');
if (bookContact) {
    const number = bookContact.querySelector('input');
    const options = number.form.elements.whatsapp_mode;
    function updateBookContact() {
        const custom = options.value === 'custom';
        bookContact.hidden = !custom;
        number.disabled = !custom;
        number.required = custom;
    }
    for (const option of options) option.addEventListener('change', updateBookContact);
    window.addEventListener('pageshow', updateBookContact);
    updateBookContact();
}

const mainPhoto = document.getElementById('book-photo');
const thumbnails = document.querySelectorAll('[data-thumbnail]');
for (const link of thumbnails) {
    link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        mainPhoto.src = link.href;
        mainPhoto.alt = link.querySelector('img').alt;
        for (const item of thumbnails) item.setAttribute('aria-current', String(item === link));
    });
}

const photos = document.getElementById('photos');
if (photos) {
    const gallery = document.getElementById('gallery');
    const status = document.getElementById('photo-status');
    const preview = document.getElementById('preview');

    function refresh() {
        for (const box of gallery.querySelectorAll('input[type=checkbox]')) {
            const cover = box.closest('.photo').querySelector('input[type=radio]');
            cover.disabled = box.checked;
            if (box.checked) cover.checked = false;
        }
        const covers = [...gallery.querySelectorAll('input[type=radio]:enabled')];
        if (covers.length && !covers.some(input => input.checked)) covers[0].checked = true;
        const invalid = [...photos.files].some(file =>
            file.size > 5 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type));
        let error = '';
        if (invalid) error = 'Choose JPEG, PNG or WebP files up to 5 MB each.';
        else if (!covers.length || covers.length > 5) error = 'Keep between one and five photos.';
        photos.setCustomValidity(error);
        status.textContent = error || covers.length + ' of 5 photos';
    }

    photos.addEventListener('change', () => {
        for (const card of gallery.querySelectorAll('[data-new]')) {
            URL.revokeObjectURL(card.querySelector('img').src);
            card.remove();
        }
        [...photos.files].slice(0, 6).forEach((file, index) => {
            const card = preview.content.firstElementChild.cloneNode(true);
            card.dataset.new = '';
            const img = card.querySelector('img');
            img.alt = 'New photo ' + (index + 1);
            if (file.size <= 5 * 1024 * 1024 && /^image\/(jpeg|png|webp)$/.test(file.type)) {
                img.src = URL.createObjectURL(file);
            }
            card.querySelector('input').value = 'new-' + index;
            gallery.append(card);
        });
        refresh();
    });
    gallery.addEventListener('change', refresh);
    if (gallery.children.length) refresh();
}
