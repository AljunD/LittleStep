// Child photo fields (components/photo-field.blade.php). Phone photos are usually over the 2 MB limit, so a chosen photo
// is made smaller right away. A file that isn't a picture is refused at once, not after the whole form is sent.
const LONGEST_SIDE = 1200;

async function shrink(file) {
    const image = new Image();
    image.src = URL.createObjectURL(file);

    try {
        await image.decode();

        const scale = Math.min(1, LONGEST_SIDE / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));

        const context = canvas.getContext('2d');
        context.fillStyle = '#fff'; // Behind a see-through PNG.
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));
        if (!blob) throw new Error('The photo could not be saved as a JPG.');

        return new File([blob], `${file.name.replace(/\.[^.]*$/, '') || 'photo'}.jpg`, { type: 'image/jpeg' });
    } finally {
        URL.revokeObjectURL(image.src);
    }
}

// What each photo box held when the page opened: the current photo, the initials or "No photo selected".
const original = new WeakMap();

function showPhoto(field, photo) {
    const box = field.querySelector('[data-photo-box]');
    if (!original.has(box)) original.set(box, [...box.childNodes]);

    const image = photo && Object.assign(new Image(), {
        src: URL.createObjectURL(photo), alt: 'Chosen photo', className: 'h-full w-full object-cover',
    });
    box.replaceChildren(...(image ? [image] : original.get(box)));

    // Add Guardian shows it again on its review step.
    document.querySelectorAll('[data-photo-review]').forEach((review) => {
        review.src = image ? image.src : '';
        review.classList.toggle('hidden', !image);
    });
}

document.addEventListener('change', async (event) => {
    const input = event.target;
    const field = input.closest?.('[data-photo-field]');
    if (!field) return;

    const error = field.querySelector('[data-photo-error]');
    error.classList.add('hidden');

    const file = input.files[0];
    if (!file) return showPhoto(field, null);

    try {
        const photo = await shrink(file);
        showPhoto(field, photo);

        const chosen = new DataTransfer();
        chosen.items.add(photo);
        input.files = chosen.files;
    } catch {
        input.value = '';
        showPhoto(field, null);
        error.textContent = "This file can't be opened as a photo. Choose a JPG or PNG instead.";
        error.classList.remove('hidden');
    }
});
