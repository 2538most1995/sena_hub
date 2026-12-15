(() => {
    const panel = document.querySelector('[data-news-style-settings]');
    if (!panel) return;
    const options = panel.querySelector('[data-news-style-options]');
    const frame = panel.querySelector('[data-news-style-frame]');
    const stage = panel.querySelector('[data-news-style-stage]');
    const status = panel.querySelector('[data-news-style-status]');
    const device = panel.querySelector('#news-style-device');
    const publish = panel.querySelector('[data-news-publish-button]');
    const displayOptions = options.querySelector('[data-news-display-options]');
    const checked = () => options.querySelector('[name="template"]:checked');
    const optionValues = () => {
        const parameters = new URLSearchParams();
        for (const [key, value] of new FormData(options)) {
            if (key.startsWith('options[')) parameters.set(key.slice(8, -1), value);
        }
        return parameters;
    };
    options.addEventListener('change', () => {
        const choice = checked();
        if (!choice) return;
        const usesOptions = choice.dataset.displayOptions === 'true';
        displayOptions.disabled = !usesOptions;
        displayOptions.hidden = !usesOptions;
        if (!options.reportValidity()) return;
        const url = new URL(panel.dataset.previewUrl, location.href);
        url.searchParams.set('template', choice.value);
        for (const [key, value] of optionValues()) url.searchParams.set('options[' + key + ']', value);
        if (publish) publish.disabled = true;
        stage.setAttribute('aria-busy', 'true');
        status.textContent = 'กำลังโหลดตัวอย่าง “' + choice.dataset.label + '”';
        frame.src = url;
    });
    frame.addEventListener('load', () => {
        const choice = checked();
        const body = frame.contentDocument?.body;
        const rendered = body?.dataset.previewTemplate;
        const renderedOptions = new URLSearchParams(body?.dataset.previewOptions);
        if (rendered !== choice?.value || [...optionValues()].some(([key, value]) => (renderedOptions.get(key) || '').toLowerCase() !== value.toLowerCase())) {
            if (!rendered) {
                stage.removeAttribute('aria-busy');
                if (publish) publish.disabled = true;
                status.textContent = 'เปิดตัวอย่างไม่ได้ กรุณาเลือกอีกครั้งหรือเข้าสู่ระบบใหม่';
            }
            return;
        }
        stage.removeAttribute('aria-busy');
        if (publish) publish.disabled = false;
        status.textContent = 'กำลังดู “' + choice.dataset.label + '”';
    });
    device.addEventListener('change', () => { stage.dataset.device = device.value; });
})();
