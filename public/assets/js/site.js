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
