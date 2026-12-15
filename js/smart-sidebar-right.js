(() => {
    'use strict';

    const initialized = new WeakMap();
    const responsive = new Map();
    const mobile = window.matchMedia('(max-width:640px)');
    const tablet = window.matchMedia('(max-width:1023px)');

    function refreshLayouts() {
        for (const [root, callbacks] of responsive) {
            if (!root.isConnected) responsive.delete(root);
            else callbacks.forEach(callback => callback());
        }
    }
    mobile.addEventListener('change', refreshLayouts);
    tablet.addEventListener('change', refreshLayouts);

    function onBreakpoint(root, update) {
        if (!responsive.has(root)) responsive.set(root, []);
        responsive.get(root).push(update);
    }
    function visibleInViewport(node) {
        const suffix = mobile.matches ? 'm' : tablet.matches ? 't' : 'd';
        return !node.classList.contains('smc-hide-' + suffix);
    }
    const labels = {
        learner: 'ผู้เรียน',
        staff: 'บุคลากร',
        public: 'ประชาชน',
        general: 'บริการทั่วไป',
    };

    function directWidgets(root) {
        return Array.from(root.children).filter(node => node.hasAttribute('data-smart-node'));
    }

    function editorMode(root) {
        return Boolean(root.closest('[data-smart-canvas-region]'));
    }

    function element(host, tag, className, text) {
        const node = host.ownerDocument.createElement(tag);
        node.className = className || '';
        if (text) node.textContent = text;
        return node;
    }

    function action(host, text, label, handler) {
        const button = element(host, 'button', 'smc-r-control', text);
        button.type = 'button';
        if (label) {
            button.setAttribute('aria-label', label);
            button.title = label;
        }
        button.addEventListener('click', handler);
        return button;
    }

    function icon(host, name) {
        const glyph = element(host, 'i', 'smc-r-icon');
        glyph.dataset.lucide = name;
        glyph.setAttribute('aria-hidden', 'true');
        return glyph;
    }

    function renderIcon(control, name) {
        control.replaceChildren(icon(control,name));
        if (control.isConnected) window.lucide?.createIcons();
    }

    function titleOf(widget) {
        const heading = widget.querySelector(':scope > :is(h1,h2,h3,h4,.sidebar-card-header)');
        const label = [...(heading?.childNodes ?? [])]
            .filter(node=>!node.matches?.('.smc-r-header-link,.smc-r-widget-controls'))
            .map(node=>node.textContent).join('').trim();
        return label || widget.dataset.sidebarWidgetLabel || 'วิดเจ็ต';
    }

    function addMoreLink(heading, href, label = 'ดูทั้งหมด') {
        if (!href) return;
        const link = element(heading, 'a', 'smc-r-header-link', label);
        link.href = href;
        link.append(icon(heading, 'arrow-right'));
        heading.append(link);
    }

    function directoryLinks(root) {
        const doc = root.ownerDocument;
        const person = doc.querySelector('a[href*="basic_page.php?slug=personnel"],a[href$="/about.php"]');
        const news = doc.querySelector('a[href$="/news.php"],a[href*="/news.php?"]');
        const allNews = news && new URL(news.href);
        if (allNews) allNews.search = '';
        const headings = [
            ['.smc-home_executives', 'users-round', person?.href],
            ['.smc-home_categories', 'folder', allNews?.href],
            ['.smc-home_quick_links', 'layout-grid'],
            ['.smc-sidebar_latest,.smc-sidebar_popular,.smc-sidebar_announcements', 'megaphone', allNews?.href],
            ['.smc-sidebar_calendar', 'calendar-days'],
            ['.smc-sidebar_visits,.smc-sidebar_learners', 'chart-no-axes-column-increasing'],
        ];
        for (const [selector, name, href] of headings) {
            for (const widget of root.querySelectorAll(selector)) {
                const heading = widget.querySelector(':scope > .sidebar-card-header');
                if (!heading) continue;
                if (!heading.querySelector(':scope > :is(i,svg)')) heading.prepend(icon(heading,name));
                const template = root.dataset.sidebarTemplate;
                const feature = widget.matches('.smc-home_executives') && ['r03','r06','r07','r08','r09'].includes(template);
                if (template !== 'r10' && !feature && href) addMoreLink(heading,href);
            }
        }
        return person?.href;
    }

    function categoryDetails(root) {
        const template = root.dataset.sidebarTemplate;
        if (!['r03','r04','r06','r09','r10'].includes(template)) return;
        for (const groups of root.querySelectorAll('.sidebar-cat-list')) {
            const topics = [...groups.querySelectorAll(':scope > .smc-sidebar-category')];
            const numeric = topics.filter(topic => /^\d+$/.test(topic.dataset.sidebarNewsCount ?? ''));
            const total = numeric.reduce((sum,topic)=>sum + Number(topic.dataset.sidebarNewsCount),0);
            topics.forEach(topic => {
                const count = topic.dataset.sidebarNewsCount;
                if (!numeric.includes(topic) || ['r09','r10'].includes(template)) {
                    if (['r09','r10'].includes(template)) topic.append(icon(topic,'chevron-right'));
                    return;
                }
                const existingTitle = topic.querySelector(':scope > [data-smart-edit]');
                const title = existingTitle || element(topic,'span','smc-r-category-title');
                title.classList.add('smc-r-category-title');
                if (!existingTitle) {
                    const text = [...topic.childNodes].filter(child => child.nodeType === 3 && child.textContent.trim());
                    title.append(...text);
                    topic.append(title);
                }
                const badge = element(topic,'span','smc-r-topic-count',Number(count).toLocaleString('th-TH'));
                badge.setAttribute('title',count + ' ข่าว');
                topic.append(badge);
                if (template === 'r06' && total) {
                    const progress = element(topic,'progress');
                    progress.max = total;
                    progress.value = Number(count);
                    progress.setAttribute('aria-label','สัดส่วนข่าวในหมวด ' + title.textContent.trim());
                    const label = element(topic,'span','',Math.round(progress.value*100/total) + '%');
                    label.setAttribute('aria-hidden','true');
                    const meter = element(topic,'span','smc-r-topic-progress');
                    meter.append(progress,label);
                    topic.append(meter);
                }
            });
        }
    }

    function storage(root, name, value) {
        const key = ['sena-sidebar', root.dataset.sidebarPage || location.pathname + location.search, root.id, name].join(':');
        if (editorMode(root)) return null;
        try {
            if (value !== undefined) localStorage.setItem(key, JSON.stringify(value));
            else return JSON.parse(localStorage.getItem(key));
        } catch {
            return null;
        }
        return null;
    }

    function profiles(root, personnelHref) {
        const showProfile = [];
        root.querySelectorAll('.smc-home_executives').forEach(widget => {
            const list = widget.querySelector(':scope > .sidebar-executives-list');
            if (!list) return;
            const people = Array.from(list.querySelectorAll(':scope > .smc-home_executive'));
            for (const person of people) {
                const body = person.querySelector('.smc-profile-message');
                if (!body || !body.textContent.trim()) {
                    if (personnelHref) {
                        const link = element(root, 'a', 'smc-r-profile-message', 'ดูข้อมูลผู้บริหาร');
                        link.href = personnelHref;
                        link.append(icon(link, 'arrow-right'));
                        person.querySelector('.executive-info-center')?.append(link);
                    }
                    continue;
                }
                const details = element(root, 'details', 'smc-r-profile-message');
                details.append(element(root, 'summary', '', 'สารจากผู้บริหาร'));
                body.before(details);
                details.append(body);
            }
            if (people.length < 2) return;
            list.id ||= widget.id + '-profiles';
            list.setAttribute('role', 'region');
            list.setAttribute('aria-label', titleOf(widget));
            const bar = element(root, 'div', 'smc-r-profile-controls');
            const count = element(root, 'span', 'smc-r-profile-count');
            count.setAttribute('aria-live', 'polite');
            const pips = element(root, 'span', 'smc-r-profile-pips');
            pips.setAttribute('aria-hidden', 'true');
            pips.append(...people.map(()=>element(root,'span')));
            let selected;
            const update = (step = 0, requested = selected) => {
                const visible = people.filter(visibleInViewport);
                const current = Math.max(visible.indexOf(requested), 0);
                const index = visible.length ? (current + step + visible.length) % visible.length : 0;
                selected = visible[index];
                people.forEach(person => person.toggleAttribute('data-r-inactive', person !== selected));
                people.forEach((person,position) => {
                    const pip = pips.children[position];
                    pip.hidden = !visible.includes(person);
                    pip.toggleAttribute('data-r-current', person === selected);
                });
                count.textContent = 'ผู้บริหาร ' + (index + 1) + ' จาก ' + visible.length;
                bar.hidden = visible.length < 2;
            };
            const prev = action(root, '', 'ผู้บริหารคนก่อน', () => update(-1));
            const next = action(root, '', 'ผู้บริหารคนถัดไป', () => update(1));
            prev.append(icon(prev,'chevron-left'));
            next.append(icon(next,'chevron-right'));
            prev.setAttribute('aria-controls', list.id);
            next.setAttribute('aria-controls', list.id);
            bar.append(count, prev, pips, next);
            list.after(bar);
            bar.addEventListener('keydown', event => {
                if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
                event.preventDefault();
                update(event.key === 'ArrowRight' ? 1 : -1);
            });
            update();
            onBreakpoint(root,update);
            showProfile.push(target => {
                const person = people.find(person => person.contains(target));
                if (person) update(0,person);
            });
        });
        return target => showProfile.forEach(reveal => reveal(target));
    }

    function services(root) {
        // App tiles remain direct grid children in the editing canvas.
        if (editorMode(root)) return;
        root.querySelectorAll('.smc-home_quick_links').forEach(widget => {
            const original = widget.querySelector(':scope > .sidebar-links');
            if (!original) return;
            const links = Array.from(original.querySelectorAll(':scope > a[href].sidebar-link-btn'));
            if (!links.length) return;
            const records = links.map(link => {
                const audience = link.dataset.serviceAudience;
                const group = Object.hasOwn(labels, audience) ? audience : 'general';
                return {link, group, title: link.textContent.trim()};
            });
            const toolbar = element(root, 'div', 'smc-r-service-tools');
            const search = element(root, 'input', 'smc-r-service-search');
            search.type = 'search';
            search.placeholder = 'ค้นหาบริการ';
            search.setAttribute('aria-label', search.placeholder);
            const audience = element(root, 'select', 'smc-r-service-audience');
            audience.setAttribute('aria-label', 'กลุ่มผู้ใช้บริการ');
            const all = element(root, 'option', '', 'ทุกกลุ่ม');
            all.value = '';
            audience.append(all);
            const groups = new Map();
            for (const [key, label] of Object.entries(labels)) {
                if (!records.some(record => record.group === key)) continue;
                const option = element(root, 'option', '', label);
                option.value = key;
                audience.append(option);
                const section = element(root, 'section', 'smc-r-service-group');
                const heading = element(root, 'h3', '', label);
                const grid = element(root, 'div', 'smc-r-service-grid');
                heading.hidden = records.every(record=>record.group===key);
                section.append(heading, grid);
                groups.set(key, {section, grid});
            }
            toolbar.append(search);
            if (groups.size > 1) toolbar.append(audience);
            const empty = element(root, 'p', 'smc-r-status', 'ไม่พบบริการที่ตรงกับคำค้น');
            empty.setAttribute('role', 'status');
            const listing = element(root, 'div', 'smc-r-service-groups');
            widget.insertBefore(toolbar, original);
            widget.insertBefore(listing, original);
            widget.insertBefore(empty, original);
            const saved = storage(root, widget.id + ':services');
            const pinned = new Set(Array.isArray(saved) ? saved : []);
            for (const record of records) {
                const card = element(root, 'div', 'smc-r-service-tile');
                const id = record.link.id;
                const pin = action(root, '', 'ปักหมุด ' + record.title, () => {
                    if (pinned.has(id)) pinned.delete(id); else pinned.add(id);
                    storage(root, widget.id + ':services', [...pinned]);
                    setPin();
                });
                const setPin = () => {
                    const active = pinned.has(id);
                    renderIcon(pin,active ? 'pin-off' : 'pin');
                    pin.setAttribute('aria-pressed', String(active));
                    card.toggleAttribute('data-r-pinned', active);
                };
                setPin();
                card.append(record.link, pin);
                groups.get(record.group).grid.append(card);
                record.card = card;
            }
            for (const group of groups.values()) listing.append(group.section);
            original.hidden = !original.children.length;
            const filter = () => {
                const query = search.value.trim().normalize().toLocaleLowerCase('th');
                for (const record of records) {
                    const matches = !audience.value || record.group === audience.value;
                    record.card.hidden = !matches || !visibleInViewport(record.link) || !record.title.normalize().toLocaleLowerCase('th').includes(query);
                }
                let any = false;
                for (const {section,grid} of groups.values()) {
                    const visible = Array.from(grid.children).some(card => !card.hidden);
                    section.hidden = !visible;
                    any ||= visible;
                }
                empty.hidden = any;
            };
            search.addEventListener('input', filter);
            audience.addEventListener('change', filter);
            filter();
            onBreakpoint(root,filter);
        });
    }

    function tabs(root) {
        const widgets = directWidgets(root);
        if (widgets.length < 2) return;
        const definitions = [
            ['executives', 'ผู้บริหาร', '.smc-home_executives,.smc-executives,.smc-personnel'],
            ['news', 'ข่าวและหมวดหมู่', '.smc-home_categories,.smc-sidebar_latest,.smc-sidebar_popular,.smc-sidebar_announcements,.smc-news,.smc-facebook_news'],
            ['services', 'ระบบบริการ', '.smc-home_quick_links,.smc-services,.smc-service_guide,.smc-downloads'],
            ['calendar', 'ปฏิทิน', '.smc-calendar,.smc-sidebar_calendar'],
            ['statistics', 'สถิติ', '.smc-sidebar_visits,.smc-sidebar_learners,.smc-statistic'],
        ];
        const tabIcons = {executives:'user-round',news:'folder',services:'link-2',calendar:'calendar-days',statistics:'chart-column'};
        const groups = new Map();
        const persistent = new Set(widgets.filter(widget=>widget.matches('.smc-home_quick_links,.smc-sidebar_latest')));
        for (const widget of widgets) {
            const definition = definitions.find(([, , selector]) => widget.matches(selector));
            const [key,label] = definition || [widget.id,titleOf(widget)];
            if (!groups.has(key)) groups.set(key, {label, widgets: []});
            groups.get(key).widgets.push(widget);
        }
        if (groups.size < 2) return;
        const bar = element(root, 'div', 'smc-r-tabs');
        bar.setAttribute('role', 'tablist');
        bar.setAttribute('aria-label', 'หมวดข้อมูลแถบข้าง');
        const entries = [...groups.entries()];
        const remembered = storage(root,'tabs');
        let active = Math.max(0, entries.findIndex(([key]) => key === remembered));
        const visibleEntries = () => entries.map(([,group],index) => group.widgets.some(visibleInViewport) ? index : -1).filter(index => index >= 0);
        function select(index, focus = false, persist = false) {
            const available = visibleEntries();
            active = available.includes(index) ? index : (available[0] ?? -1);
            bar.hidden = available.length < 2;
            entries.forEach(([,group], position) => {
                const isActive = active === position;
                group.tab.setAttribute('aria-selected', String(isActive));
                group.tab.tabIndex = isActive ? 0 : -1;
                group.tab.hidden = !available.includes(position);
                for (const widget of group.widgets) {
                    const companion = !isActive && persistent.has(widget);
                    widget.toggleAttribute('data-r-inactive', !isActive && !companion);
                    if (companion) {
                        widget.removeAttribute('role');
                        widget.removeAttribute('aria-labelledby');
                    } else {
                        widget.setAttribute('role','tabpanel');
                        widget.setAttribute('aria-labelledby',group.tab.id);
                    }
                }
                if (focus && isActive) group.tab.focus();
            });
            if (persist && active >= 0) storage(root, 'tabs', entries[active][0]);
        }
        entries.forEach(([key,group], index) => {
            const tab = action(root, group.label, null, () => select(index,false,true));
            if (tabIcons[key]) tab.prepend(icon(tab,tabIcons[key]));
            tab.id = root.id + '-tab-' + key;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', group.widgets.map(widget => widget.id).join(' '));
            group.tab = tab;
            bar.append(tab);
        });
        bar.addEventListener('keydown', event => {
            const available = visibleEntries();
            let index = available.indexOf(active);
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') index = (index + 1) % available.length;
            else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') index = (index + available.length - 1) % available.length;
            else if (event.key === 'Home') index = 0;
            else if (event.key === 'End') index = available.length - 1;
            else return;
            event.preventDefault();
            select(available[index], true,true);
        });
        root.prepend(bar);
        select(active);
        onBreakpoint(root,() => select(active));
        return target => {
            const index = entries.findIndex(([,group]) => group.widgets.some(widget => widget.contains(target)));
            if (index >= 0 && index !== active && ![...persistent].some(widget=>widget.contains(target))) select(index);
        };
    }

    function compactCalendar(root) {
        for (const calendar of root.querySelectorAll('.smc-sidebar_calendar .sena-sidebar-calendar')) {
            const month = calendar.previousElementSibling;
            const today = calendar.querySelector('time[aria-current="date"]');
            if (today && month?.classList.contains('sena-sidebar-calendar-month')) {
                const date = new Date(today.dateTime + 'T00:00:00+07:00');
                if (Number.isFinite(date.getTime())) {
                    const display = new Intl.DateTimeFormat('th-TH',{weekday:'short',timeZone:'Asia/Bangkok'}).format(date);
                    const chip = element(root,'span','smc-r-calendar-date');
                    chip.append(element(root,'small','',display),element(root,'b','',today.textContent.trim()));
                    month.before(chip);
                }
            }
            const expandable = element(root,'details','smc-r-calendar-expand');
            expandable.append(element(root,'summary','','ดูปฏิทินรายเดือน'));
            calendar.before(expandable);
            expandable.append(calendar);
        }
    }

    function timeline(root) {
        const formatter = new Intl.DateTimeFormat('th-TH', {month:'long',year:'numeric',timeZone:'Asia/Bangkok'});
        for (const feed of root.querySelectorAll('.smc-sidebar_latest,.smc-sidebar_popular,.smc-sidebar_announcements,.smc-sidebar_calendar')) {
            let previous = '';
            for (const item of feed.querySelectorAll('[data-sidebar-news-item],[data-sidebar-event]')) {
                const time = item.querySelector('time[datetime]');
                if (!time) continue;
                const date = new Date(time.dateTime);
                if (!Number.isFinite(date.getTime())) continue;
                const period = formatter.format(date);
                if (period === previous) continue;
                previous = period;
                const label = element(root, 'span', 'smc-r-timeline-period', period);
                item.prepend(label);
            }
        }
    }

    function analytics(root) {
        for (const chart of root.querySelectorAll('[data-sidebar-series]')) {
            let values;
            try {
                values = JSON.parse(chart.dataset.sidebarSeries);
            } catch {
                continue;
            }
            if (!Array.isArray(values) || values.length < 2 || values.some(value => !Number.isFinite(value) || value < 0)) continue;
            const maximum = Math.max(...values, 1);
            const canvas = element(root, 'canvas', 'smc-r-sparkline');
            canvas.width = 280;
            canvas.height = 78;
            const trendLabel = 'จำนวนการเข้าชมรายวัน ' + values.map(number => number.toLocaleString('th-TH')).join(', ');
            canvas.setAttribute('role', 'img');
            canvas.setAttribute('aria-label', trendLabel);
            canvas.textContent = trendLabel;
            const ctx = canvas.getContext('2d');
            if (!ctx) continue;
            const padding = 8;
            const x = index => padding + index * (canvas.width - 2 * padding) / (values.length - 1);
            const y = value => canvas.height - padding - (value / maximum * (canvas.height - 2 * padding));
            const accent = getComputedStyle(root).getPropertyValue('--smc-side-accent').trim() || '#224fa0';
            ctx.strokeStyle = accent;
            ctx.lineWidth = 4;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.beginPath();
            values.forEach((value, i) => i === 0 ? ctx.moveTo(x(i),y(value)) : ctx.lineTo(x(i),y(value)));
            ctx.stroke();
            const scale = element(root, 'label', 'smc-r-kpi-progress', 'วันล่าสุดเทียบกับวันที่เข้าชมสูงสุดในช่วงนี้');
            const progress = element(root, 'progress', '', '');
            progress.max = maximum;
            progress.value = values.at(-1);
            scale.append(progress);
            chart.append(canvas, scale);
        }
    }

    function smartWidgets(root) {
        const widgets = directWidgets(root);
        if (!widgets.length) return;
        const toolbar = element(root, 'div', 'smc-r-widget-summary');
        const state = storage(root, 'widgets');
        const remembered = state && typeof state === 'object' ? state : {};
        const collapsed = new Set(Array.isArray(remembered.collapsed) ? remembered.collapsed : []);
        const pinned = new Set(Array.isArray(remembered.pinned) ? remembered.pinned : []);
        const editing = editorMode(root);
        const byId = new Map(widgets.map(widget => [widget.id,widget]));
        let moving;
        let target;
        const save = () => storage(root, 'widgets', {
            collapsed:[...collapsed], pinned:[...pinned], compact: root.hasAttribute('data-r-compact'),
            order: directWidgets(root).map(widget => widget.id),
        });
        if (!editing && Array.isArray(remembered.order)) {
            const rest = widgets.filter(widget => !remembered.order.includes(widget.id));
            root.append(...remembered.order.map(id => byId.get(id)).filter(Boolean), ...rest);
        }
        const setCompact = active => {
            root.toggleAttribute('data-r-compact', active);
            compact.setAttribute('aria-pressed', String(active));
        };
        const compact = action(root, 'โหมดกระชับ', null, () => {
            setCompact(!root.hasAttribute('data-r-compact'));
            save();
        });
        compact.prepend(icon(compact,'list-collapse'));
        setCompact(Boolean(remembered.compact));
        toolbar.append(compact);
        root.prepend(toolbar);

        function markDrop(widget) {
            target?.removeAttribute('data-r-drop');
            target = widget;
            target?.setAttribute('data-r-drop', '');
        }
        const refreshers = [];
        const sortControls = () => refreshers.forEach(update => update());
        const hasPin = widget => pinned.has(widget.id) || widget.hasAttribute('data-sidebar-pinned');
        const neighbors = widget => directWidgets(root).filter(item => getComputedStyle(item).display !== 'none' && hasPin(item) === hasPin(widget));
        const place = (widget, neighbor, after) => {
            if (!neighbor) return;
            if (after) neighbor.after(widget); else neighbor.before(widget);
            sortControls();
            save();
        };

        const reopen = [];
        for (const widget of widgets) {
            const title = titleOf(widget);
            const heading = widget.querySelector(':scope > .sidebar-card-header');
            const controls = element(root, 'span', 'smc-r-widget-controls');
            const fold = action(root, '', 'ยุบ ' + title, () => {
                if (collapsed.has(widget.id)) collapsed.delete(widget.id); else collapsed.add(widget.id);
                setFold();
                save();
            });
            const pin = action(root, '', 'ปักหมุด ' + title, () => {
                if (pinned.has(widget.id)) pinned.delete(widget.id); else pinned.add(widget.id);
                setPin();
                sortControls();
                save();
            });
            const setFold = () => {
                const closed = collapsed.has(widget.id);
                widget.toggleAttribute('data-r-collapsed', closed);
                fold.setAttribute('aria-expanded', String(!closed));
                fold.title = (closed ? 'ขยาย ' : 'ยุบ ') + title;
                fold.setAttribute('aria-label',fold.title);
                if (heading) renderIcon(fold,closed ? 'chevron-down' : 'chevron-up');
                else fold.textContent = closed ? '+ ' + title : '− ' + title;
            };
            const setPin = () => {
                const active = hasPin(widget);
                widget.toggleAttribute('data-r-pinned',active);
                pin.setAttribute('aria-pressed',String(active));
                renderIcon(pin,active ? 'pin-off' : 'pin');
                pin.disabled = widget.hasAttribute('data-sidebar-pinned');
            };
            controls.append(fold, pin);
            setFold();
            setPin();
            if (!editing) {
                const adjacent = direction => {
                    const items = neighbors(widget);
                    return items[items.indexOf(widget) + direction];
                };
                const up = action(root, '', 'เลื่อน ' + title + ' ขึ้น', () => place(widget, adjacent(-1), false));
                const down = action(root, '', 'เลื่อน ' + title + ' ลง', () => place(widget, adjacent(1), true));
                up.append(icon(up,'arrow-up'));
                down.append(icon(down,'arrow-down'));
                refreshers.push(() => {
                    up.disabled = !adjacent(-1);
                    down.disabled = !adjacent(1);
                });
                const grip = element(root, 'span', 'smc-r-widget-grip');
                grip.append(icon(grip,'grip-vertical'));
                grip.draggable = true;
                grip.setAttribute('aria-hidden','true');
                grip.title = 'ลากเพื่อจัดลำดับ ' + title;
                grip.addEventListener('dragstart', event => {
                    moving = widget;
                    event.dataTransfer?.setData('text/plain', widget.id);
                    if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move';
                });
                grip.addEventListener('dragend', () => {
                    moving = undefined;
                    markDrop(undefined);
                });
                widget.addEventListener('dragover', event => {
                    if (!moving || moving === widget || hasPin(moving) !== hasPin(widget)) return;
                    event.preventDefault();
                    markDrop(widget);
                });
                widget.addEventListener('drop', event => {
                    if (!moving || target !== widget) return;
                    event.preventDefault();
                    const box = widget.getBoundingClientRect();
                    place(moving,widget,event.clientY > box.top + box.height / 2);
                    markDrop(undefined);
                });
                controls.append(up, down, grip);
            }
            if (heading) {
                heading.classList.add('smc-r-widget-heading');
                heading.append(controls);
            } else widget.prepend(controls);
            reopen.push(target => {
                if (widget.contains(target) && collapsed.delete(widget.id)) setFold();
            });
        }
        sortControls();
        onBreakpoint(root,sortControls);
        return target => reopen.forEach(show => show(target));
    }

    window.enhanceSmartRightSidebar = root => {
        if (!root || initialized.has(root)) return;
        for (const existing of responsive.keys()) {
            if (!existing.isConnected) responsive.delete(existing);
        }
        const personnelHref = directoryLinks(root);
        categoryDetails(root);
        let reveal;
        switch (root.dataset.sidebarTemplate) {
            case 'r03': reveal = profiles(root,personnelHref); break;
            case 'r04': services(root); break;
            case 'r05': {
                const profile = profiles(root,personnelHref);
                const tab = tabs(root);
                reveal = target => {tab?.(target); profile(target);};
                break;
            }
            case 'r06': reveal = profiles(root); timeline(root); compactCalendar(root); break;
            case 'r07': reveal = profiles(root,personnelHref); analytics(root); break;
            case 'r08': reveal = profiles(root); break;
            case 'r10': reveal = smartWidgets(root); break;
        }
        initialized.set(root, reveal);
    };
    window.revealSmartRightSidebarNode = (root,node) => initialized.get(root)?.(node);
})();
