// Draw-to-sign: fills the form's hidden field with a transparent PNG.
const init = (root) => {
    const canvas = root.querySelector('[data-signature-canvas]');
    const data = root.querySelector('input[name="signature_data"]');
    const file = root.querySelector('input[type="file"]');
    const context = canvas.getContext('2d');
    let drawing = false;

    Object.assign(context, { lineWidth: 3, lineCap: 'round', lineJoin: 'round', strokeStyle: '#111827' });

    const clear = () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        data.value = '';
    };

    const point = (event) => {
        const box = canvas.getBoundingClientRect();

        return [(event.clientX - box.left) * (canvas.width / box.width), (event.clientY - box.top) * (canvas.height / box.height)];
    };

    canvas.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) {
            return;
        }

        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        context.beginPath();
        context.moveTo(...point(event));
        context.lineTo(...point(event));
        context.stroke();
    });

    canvas.addEventListener('pointermove', (event) => {
        if (drawing) {
            context.lineTo(...point(event));
            context.stroke();
        }
    });

    const finish = () => {
        if (drawing) {
            drawing = false;
            data.value = canvas.toDataURL('image/png');
            // The newest choice wins.
            file.value = '';
            root.querySelector('[data-signature-preview]').hidden = true;
        }
    };

    canvas.addEventListener('pointerup', finish);
    canvas.addEventListener('pointercancel', finish);
    root.querySelector('[data-signature-clear]').addEventListener('click', clear);
    const zone = root.querySelector('[data-signature-dropzone]');
    const preview = root.querySelector('[data-signature-preview]');
    const thumbnail = preview.querySelector('img');

    const show = () => {
        const chosen = file.files[0];
        URL.revokeObjectURL(thumbnail.src);
        preview.hidden = !chosen;

        if (chosen) {
            thumbnail.src = URL.createObjectURL(chosen);
            preview.querySelector('[data-signature-name]').textContent = chosen.name;
        }
    };

    file.addEventListener('change', () => {
        clear();
        show();
    });

    root.querySelector('[data-signature-remove]').addEventListener('click', () => {
        file.value = '';
        show();
        file.focus();
    });

    for (const type of ['dragenter', 'dragover']) {
        zone.addEventListener(type, (event) => {
            event.preventDefault();
            zone.toggleAttribute('data-dragging', true);
        });
    }

    zone.addEventListener('dragleave', (event) => {
        if (!zone.contains(event.relatedTarget)) {
            zone.removeAttribute('data-dragging');
        }
    });

    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        zone.removeAttribute('data-dragging');

        if (event.dataTransfer.files.length) {
            const transfer = new DataTransfer();
            transfer.items.add(event.dataTransfer.files[0]);
            file.files = transfer.files;
            file.dispatchEvent(new Event('change'));
        }
    });

    const modal = root.querySelector('[data-signature-modal]');

    root.querySelectorAll('[data-signature-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const image = button.querySelector('img');
            const full = modal.querySelector('[data-signature-full]');
            const name = preview.contains(button) ? preview.querySelector('[data-signature-name]').textContent : 'Current signature';

            full.src = image.src;
            full.alt = name;
            modal.querySelector('[data-signature-title]').textContent = name;
            modal.showModal();
        });
    });

    // The dialog itself is only the click target outside its content.
    modal.addEventListener('click', (event) => {
        const box = modal.getBoundingClientRect();
        const outside = event.target === modal
            && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom);

        if (outside || event.target.closest('[data-signature-close]')) {
            modal.close();
        }
    });

    // Keep a drawing that came back with a validation error.
    if (data.value) {
        const image = new Image();
        image.onload = () => context.drawImage(image, 0, 0);
        image.src = data.value;
    }
};

document.querySelectorAll('[data-signature]').forEach(init);
