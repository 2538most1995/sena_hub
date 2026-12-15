(() => {
    const rootSelector = '.smc-home_sidebar[data-sidebar-side]';
    const layoutSelector = '.homepage-layout, .smc-managed-layout';
    const mobile = matchMedia('(max-width:640px)');
    const enhanced = new WeakSet();
    const drawerState = new Map();
    const createButton = (label, handler) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', handler);
        return button;
    };
    function wireCarousel(list) {
        const slides = [...list.children];
        if (slides.length < 2 || list.closest('[data-smart-canvas-region]')) return;
        const controls = document.createElement('div');
        controls.className = 'sena-sidebar-carousel-tools';
        const counter = document.createElement('span');
        counter.setAttribute('aria-live', 'polite');
        let current = 0;
        const update = (delta) => {
            current = (current + delta + slides.length) % slides.length;
            slides.forEach((slide, i) => { slide.hidden = i !== current; });
            counter.textContent = (current + 1) + ' / ' + slides.length;
        };
        controls.append(createButton('ก่อนหน้า', () => update(-1)), counter, createButton('ถัดไป', () => update(1)));
        list.after(controls);
        update(0);
    }
    function wireCollapse(root) {
        if (root.dataset.sidebarCollapse !== 'on' || root.closest('[data-smart-canvas-region]')) return;
        const items = [...root.children];
        if (!items.length) return;
        const key = 'sena-sidebar:' + root.dataset.sidebarPage + ':' + root.dataset.sidebarSide + ':collapsed';
        let collapsed = false;
        try { collapsed = localStorage.getItem(key) === 'true'; } catch {}
        const trigger = createButton('', () => {
            collapsed = !collapsed;
            update();
            try { localStorage.setItem(key, String(collapsed)); } catch {}
        });
        trigger.className = 'sena-sidebar-collapse';
        trigger.setAttribute('aria-controls', root.id);
        function update() {
            root.toggleAttribute('data-sidebar-collapsed', collapsed);
            trigger.textContent = collapsed ? 'ขยายแถบข้าง' : 'ยุบแถบข้าง';
            trigger.setAttribute('aria-expanded', String(!collapsed));
        }
        root.prepend(trigger);
        update();
    }
    function mountDrawer(root) {
        const wrap = root.closest('.smc-document');
        const aside = wrap?.closest('aside');
        if (!aside || drawerState.has(root)) return;
        const dialog = document.createElement('dialog');
        dialog.className = 'sena-sidebar-drawer';
        dialog.id = root.id + '-drawer';
        dialog.setAttribute('aria-label','เมนูด้านซ้าย');
        const opener = createButton('เปิดเมนูด้านซ้าย', () => {
            dialog.append(wrap);
            dialog.showModal();
            opener.setAttribute('aria-expanded', 'true');
        });
        opener.className = 'sena-sidebar-drawer-opener';
        opener.setAttribute('aria-expanded', 'false');
        opener.setAttribute('aria-controls', dialog.id);
        opener.setAttribute('aria-haspopup', 'dialog');
        const closer = createButton('ปิดเมนู', () => dialog.close());
        closer.className = 'sena-sidebar-drawer-close';
        closer.autofocus = true;
        dialog.append(closer);
        dialog.addEventListener('close', () => {
            aside.append(wrap);
            opener.setAttribute('aria-expanded','false');
            if (mobile.matches) opener.focus();
        });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        });
        aside.before(opener);
        document.body.append(dialog);
        aside.dataset.sidebarDrawerSource = '';
        drawerState.set(root,{dialog});
    }
    function syncLayouts() {
        for (const layout of document.querySelectorAll(layoutSelector)) {
            const left = layout.querySelector(rootSelector + '[data-sidebar-side="left"]');
            const right = layout.querySelector(rootSelector + '[data-sidebar-side="right"]');
            const modern = left?.classList.contains('sena-sidebar-modern') || right?.classList.contains('sena-sidebar-modern');
            layout.toggleAttribute('data-sidebar-studio-layout', Boolean(modern || left?.dataset.sidebarWidth || right?.dataset.sidebarWidth));
            for (const [side, root] of [['left',left],['right',right]]) {
                const width = Number(root?.dataset.sidebarWidth);
                if (width >= 160 && width <= 480) layout.style.setProperty('--sena-'+side+'-width',width+'px');
                else layout.style.removeProperty('--sena-'+side+'-width');
            }
        }
    }
    function wireSmartSidebars(scope = document) {
        const roots = scope.matches?.(rootSelector) ? [scope] : scope.querySelectorAll(rootSelector);
        for (const root of roots) {
            if (enhanced.has(root)) continue;
            enhanced.add(root);
            if (root.dataset.sidebarTemplate.startsWith('l')) window.enhanceSmartLeftSidebar?.(root);
            if (root.dataset.sidebarTemplate.startsWith('r') && /^r\d{2}$/.test(root.dataset.sidebarTemplate)) window.enhanceSmartRightSidebar?.(root);
            root.querySelectorAll('[data-sidebar-carousel]').forEach(wireCarousel);
            wireCollapse(root);
            if (root.dataset.sidebarSide === 'left' && root.classList.contains('sena-sidebar-modern') &&
                !root.closest('[data-smart-canvas-region]')) mountDrawer(root);
        }
        syncLayouts();
    }
    window.wireSmartSidebars = wireSmartSidebars;
    function init() {
        wireSmartSidebars();
        if (document.querySelector('[data-smart-canvas-region]')) {
            const observe = new MutationObserver(records => {
                if (records.some(record=>[...record.addedNodes,...record.removedNodes].some(node=>node.nodeType===1 &&
                    (node.matches(rootSelector) || node.querySelector(rootSelector))))) wireSmartSidebars();
            });
            for (const region of document.querySelectorAll('[data-smart-canvas-region]')) {
                observe.observe(region,{childList:true,subtree:true});
            }
        }
    }
    mobile.addEventListener('change', () => {
        if (!mobile.matches) for (const {dialog} of drawerState.values()) if (dialog.open) dialog.close();
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
    else init();
})();
