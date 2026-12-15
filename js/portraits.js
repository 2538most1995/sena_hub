(() => {
    const clamp = (value, min, max) => Math.max(min, Math.min(max, Math.round(value)));

    // Use the displayed dimensions, including camera orientation, for both preview and public crop.
    document.querySelectorAll('.portrait-frame > img').forEach(image => {
        const updateAspect = () => {
            if (image.naturalWidth && image.naturalHeight) {
                image.parentElement.style.setProperty('--portrait-aspect', image.naturalWidth / image.naturalHeight);
            }
        };
        image.addEventListener('load', updateAspect);
        updateAspect();
    });

    document.querySelectorAll('[data-portrait-editor]').forEach(editor => {
        const preview = editor.querySelector('[data-portrait-preview]');
        const image = preview.querySelector('img');
        const empty = preview.querySelector('[data-portrait-empty]');
        const dimensions = editor.querySelector('[data-portrait-dimensions]');
        const controls = editor.querySelector('[data-portrait-controls]');
        const zoom = editor.querySelector('[data-portrait-zoom]');
        const zoomValue = editor.querySelector('[data-portrait-zoom-value]');
        const zoomButtons = editor.querySelectorAll('[data-portrait-step]');
        const fitButtons = editor.querySelectorAll('[data-portrait-fit-choice]');
        const file = editor.querySelector('[data-admin-media-file]');
        const media = editor.querySelector('[data-cms-image-input]');
        const fields = Object.fromEntries(
            Array.from(editor.querySelectorAll('[data-portrait-value]'), input => [input.dataset.portraitValue, input])
        );
        const defaults = { position_x: 50, position_y: 50, zoom: 100, fit: 'contain' };
        const original = Object.fromEntries(Object.entries(fields).map(([name, input]) => [name, input.value]));
        const originalSource = image.getAttribute('src') || '';
        let blob = '';
        let drag = null;

        function applyFraming(changes = {}) {
            Object.entries(changes).forEach(([name, value]) => { fields[name].value = value; });
            const size = clamp(Number(fields.zoom.value), Number(zoom.min), Number(zoom.max));
            fields.zoom.value = size;
            preview.style.setProperty('--portrait-x', fields.position_x.value + '%');
            preview.style.setProperty('--portrait-y', fields.position_y.value + '%');
            preview.style.setProperty('--portrait-size', size + '%');
            preview.dataset.portraitFit = fields.fit.value;
            zoom.value = size;
            zoom.setAttribute('aria-valuetext', size + ' เปอร์เซ็นต์');
            zoomValue.value = size + '%';
            zoomButtons.forEach(button => {
                button.disabled = Number(button.dataset.portraitStep) < 0 ? size <= Number(zoom.min) : size >= Number(zoom.max);
            });
            fitButtons.forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.portraitFitChoice === fields.fit.value));
            });
        }

        function updateAvailability() {
            const hasSource = image.hasAttribute('src');
            const ready = hasSource && image.complete && image.naturalWidth > 0;
            const failed = hasSource && image.complete && !ready;
            preview.classList.toggle('has-image', ready);
            preview.tabIndex = ready ? 0 : -1;
            controls.disabled = !ready;
            image.hidden = !hasSource || failed;
            empty.hidden = hasSource && !failed;
            empty.querySelector('span').textContent = failed ? 'เปิดรูปไม่ได้' : 'ยังไม่ได้เลือกรูป';
            dimensions.textContent = ready
                ? image.naturalWidth + ' × ' + image.naturalHeight + ' พิกเซล'
                : (hasSource && !failed ? 'กำลังโหลดรูป…' : '');
        }

        function showPhoto(source) {
            if (source === (image.getAttribute('src') || '')) {
                return;
            }
            if (source) {
                image.src = source;
            } else {
                image.removeAttribute('src');
            }
            if (blob && blob !== source) {
                URL.revokeObjectURL(blob);
                blob = '';
            }
            applyFraming(source === originalSource ? original : defaults);
            updateAvailability();
        }

        editor.addEventListener('portrait:source-change', event => {
            file.value = '';
            showPhoto(event.detail);
        });
        file.addEventListener('change', () => {
            const selected = file.files[0];
            if (!selected) {
                showPhoto(resolveAdminAssetUrl(media.value));
                return;
            }
            const source = URL.createObjectURL(selected);
            showPhoto(source);
            blob = source;
        });
        image.addEventListener('load', updateAvailability);
        image.addEventListener('error', updateAvailability);

        zoom.addEventListener('input', () => applyFraming({ zoom: Number(zoom.value) }));
        zoomButtons.forEach(button => button.addEventListener('click', () => {
            applyFraming({ zoom: Number(zoom.value) + Number(button.dataset.portraitStep) });
        }));
        fitButtons.forEach(button => button.addEventListener('click', () => {
            applyFraming({ ...defaults, fit: button.dataset.portraitFitChoice });
        }));
        editor.querySelector('[data-portrait-center]').addEventListener('click', () => {
            applyFraming({ position_x: 50, position_y: 50 });
        });

        function readPosition() {
            const bounds = image.getBoundingClientRect();
            return {
                x: Number(fields.position_x.value),
                y: Number(fields.position_y.value),
                roomX: preview.clientWidth - bounds.width,
                roomY: preview.clientHeight - bounds.height,
            };
        }

        function pan(position, dx, dy) {
            const alignment = (start, movement, room) => Math.abs(room) < 1
                ? start
                : clamp(start + 100 * movement / room, 0, 100);
            applyFraming({
                position_x: alignment(position.x, dx, position.roomX),
                position_y: alignment(position.y, dy, position.roomY),
            });
        }

        preview.addEventListener('pointerdown', event => {
            if (drag || !event.isPrimary || event.button !== 0 || controls.disabled) {
                return;
            }
            drag = {
                id: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                position: readPosition(),
            };
            preview.setPointerCapture(event.pointerId);
            preview.classList.add('is-dragging');
        });
        preview.addEventListener('pointermove', event => {
            if (drag?.id === event.pointerId) {
                pan(drag.position, event.clientX - drag.startX, event.clientY - drag.startY);
            }
        });
        preview.addEventListener('lostpointercapture', () => {
            drag = null;
            preview.classList.remove('is-dragging');
        });
        preview.addEventListener('keydown', event => {
            const arrows = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
            const direction = arrows[event.key];
            if (!direction || controls.disabled) {
                return;
            }
            event.preventDefault();
            const step = event.shiftKey ? 18 : 6;
            pan(readPosition(), direction[0] * step, direction[1] * step);
        });

        applyFraming();
        updateAvailability();
    });
})();
