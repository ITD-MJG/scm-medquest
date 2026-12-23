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
        }
    };

    canvas.addEventListener('pointerup', finish);
    canvas.addEventListener('pointercancel', finish);
    root.querySelector('[data-signature-clear]').addEventListener('click', clear);
    file.addEventListener('change', clear);

    // Keep a drawing that came back with a validation error.
    if (data.value) {
        const image = new Image();
        image.onload = () => context.drawImage(image, 0, 0);
        image.src = data.value;
    }
};

document.querySelectorAll('[data-signature]').forEach(init);
