(() => {
    'use strict';

    const enhanced = new WeakSet();
    const revealGroup = new WeakMap();
    const revealNav = new WeakMap();
    const revealTab = new WeakMap();
    const revealCompact = new WeakMap();
    const groupSelector = '.smc-home_nav_group';
    const linkSelector = 'a.sidebar-nav-item[href]';
    const sections = [
        {key:'news',label:'ข่าวสารและประชาสัมพันธ์',icon:'megaphone',routes:/^news(?:_detail)?\.php$/},
        {key:'learning',label:'การเรียนรู้และพัฒนา',icon:'graduation-cap',routes:/^(learning_promotion|lifelong_learning|self_development|qualification_learning)\.php$/},
        {key:'information',label:'ข้อมูลและสารสนเทศ',icon:'database',routes:/^(information|population_stats|reports)\.php$/},
        {key:'contact',label:'เกี่ยวกับและติดต่อ',icon:'circle-help',routes:/^(about|contact)\.php$/},
    ];

    function create(doc, tag, className = '', text = '') {
        const element = doc.createElement(tag);
        element.className = className;
        element.textContent = text;
        return element;
    }

    function button(doc, text, className = '') {
        const control = create(doc, 'button', className, text);
        control.type = 'button';
        return control;
    }

    function icon(doc, name) {
        const node = create(doc, 'i');
        node.dataset.lucide = name;
        node.setAttribute('aria-hidden', 'true');
        return node;
    }

    function savedPreferences(root, widget, feature = '') {
        const view = root.ownerDocument.defaultView;
        if (!view || root.closest('[data-smart-canvas-region], [data-sidebar-preview]')) return {};
        const parts = ['sena.sidebar',view.location.pathname + view.location.search,root.id,widget.id,root.dataset.sidebarTemplate];
        if (feature) parts.push(feature);
        const key = parts.join('.');
        return {
            read() {
                try { return JSON.parse(view.localStorage.getItem(key)); }
                catch { return null; }
            },
            write(value) {
                try { view.localStorage.setItem(key, JSON.stringify(value)); }
                catch { /* Storage is optional for public navigation. */ }
            },
        };
    }

    function groupParts(group) {
        return {
            label:group.querySelector(':scope > .sidebar-nav-group-label'),
            panel:group.querySelector(':scope > [data-smart-grid-content]'),
        };
    }

    function findOwned(nav, selector) {
        return Array.from(nav.querySelectorAll(selector)).filter(item=>item.closest('nav') === nav);
    }

    function labelFor(entry) {
        const label = entry.matches(groupSelector) ? (entry.querySelector(':scope > .sidebar-nav-group-label > .smc-left-group-title') ?? groupParts(entry).label)
            : entry.querySelector('.sidebar-nav-text');
        return (label?.textContent ?? '').trim();
    }

    function addControls(nav) {
        const tools = create(nav.ownerDocument, 'div', 'smc-left-tools');
        nav.before(tools);
        return tools;
    }

    function addHomeLink(root, nav) {
        const doc = nav.ownerDocument;
        const home = doc.querySelector('a.navbar-brand[href]');
        if (!home) return;
        const pathFor = url => url.pathname.replace(/(?:\/index\.php|\/)$/, '');
        const brand = new URL(home.href);
        if (findOwned(nav,linkSelector).some(link=> {
            const url = new URL(link.href);
            return url.origin === brand.origin && pathFor(url) === pathFor(brand) && !url.search && !url.hash;
        })) return;
        const link = create(doc,'a','sidebar-nav-item smc-left-home-link');
        const mark = create(doc,'span','sidebar-nav-icon');
        mark.append(icon(doc,'house'));
        const current = new URL(root.dataset.sidebarCurrentUrl || doc.location.href,doc.baseURI);
        link.href = home.href;
        if (current.origin === brand.origin && pathFor(current) === pathFor(brand) && !current.search) {
            link.setAttribute('aria-current','page');
            link.classList.add('active');
        }
        link.append(mark,create(doc,'span','sidebar-nav-text','หน้าแรก'));
        nav.prepend(link);
    }

    function sectionOf(link) {
        const path = new URL(link.href);
        if (path.origin !== new URL(link.ownerDocument.baseURI).origin) return;
        const route = path.pathname.split('/').pop();
        return sections.find(section=>section.routes.test(route ?? ''));
    }

    function compactSections(root, nav) {
        const runs = [];
        let current;
        for (const entry of nav.children) {
            const section = entry.matches(linkSelector) ? sectionOf(entry) : undefined;
            if (!section) {
                current = undefined;
                continue;
            }
            if (current?.section !== section) {
                current = {section,links:[]};
                runs.push(current);
            }
            current.links.push(entry);
        }
        if (['l01','l08'].includes(root.dataset.sidebarTemplate)) {
            for (const {section,links} of runs) {
                if (links.length < 2) continue;
                const heading = create(nav.ownerDocument,'h3','smc-left-directory-divider',section.label);
                links[0].before(heading);
            }
            return [];
        }
        const preferences = savedPreferences(root,nav.parentElement,'compact');
        const stored = preferences.read?.() ?? {};
        return runs.filter(run=>run.links.length > 1).map(({section,links})=>{
            const doc = nav.ownerDocument;
            const id = links[0].id || section.key;
            const label = button(doc,'','smc-left-compact-group');
            label.dataset.leftSection = section.key;
            const ids = links.map(link=>link.id).filter(Boolean);
            if (ids.length) label.setAttribute('aria-controls',ids.join(' '));
            label.append(icon(doc,section.icon),create(doc,'span','',section.label),icon(doc,'chevron-down'));
            links[0].before(label);
            let open = links.some(link=>link.matches('[aria-current=page]')) || stored[id] === true;
            const update = expanded => {
                label.setAttribute('aria-expanded',String(expanded));
                links.forEach(link=>link.toggleAttribute('data-left-folded',!expanded));
            };
            const set = expanded => {
                open = expanded;
                stored[id] = expanded;
                preferences.write?.(stored);
                update(expanded);
            };
            const search = query => {
                label.hidden = query !== '' && links.every(link=>link.hidden);
                update(query !== '' || open);
            };
            label.addEventListener('click',()=>set(label.getAttribute('aria-expanded') !== 'true'));
            for (const link of links) {
                link.dataset.leftSectionEntry = '';
                revealCompact.set(link,()=>update(true));
            }
            update(open);
            const overview = visible => {
                label.hidden = !visible;
                update(!visible || open);
            };
            return {set,search,overview};
        });
    }

    function searchFilter(nav, tools, onChange) {
        const doc = nav.ownerDocument;
        const input = create(doc, 'input', 'smc-left-search');
        input.type = 'search';
        input.placeholder = 'ค้นหาเมนู';
        input.setAttribute('aria-label', 'ค้นหาเมนูในแถบข้าง');
        const empty = create(doc, 'p', 'smc-left-empty', 'ไม่พบเมนูที่ค้นหา');
        empty.setAttribute('role', 'status');
        empty.hidden = true;
        tools.prepend(input);
        nav.after(empty);
        input.addEventListener('input', () => {
            const query = input.value.trim().toLocaleLowerCase('th');
            empty.hidden = onChange(query) || query === '';
        });
    }

    function highlight(node, query) {
        const oldMark = node.querySelector('.smc-left-match');
        if (oldMark) {
            oldMark.replaceWith(node.ownerDocument.createTextNode(oldMark.textContent ?? ''));
            node.normalize();
        }
        if (!query) return;
        const walker = node.ownerDocument.createTreeWalker(node, 4); // NodeFilter.SHOW_TEXT
        let text;
        while ((text = walker.nextNode())) {
            const position = text.data.toLocaleLowerCase('th').indexOf(query);
            if (position < 0) continue;
            const part = text.splitText(position);
            part.splitText(query.length);
            const mark = create(node.ownerDocument, 'mark', 'smc-left-match', part.data);
            part.replaceWith(mark);
            break;
        }
    }

    function accordion(root, nav, groups, {counts = false, summaries = false, controls = false, search = false, openFirst = true, sections = []} = {}) {
        const doc = nav.ownerDocument;
        const preferences = savedPreferences(root,nav.parentElement);
        const stored = preferences.read?.();
        const panels = [];
        for (const [index, group] of groups.entries()) {
            const {label,panel} = groupParts(group);
            if (!label || !panel || !panel.children.length) continue;
            const groupName = labelFor(group);
            if (!panel.id) panel.id = group.id + '-nav-panel';
            const title = create(doc, 'span', 'smc-left-group-title');
            // Keep existing inline editable text and its icon in the original node.
            const mark = label.querySelector('.smc-sidebar-group-mark');
            if (mark) label.removeChild(mark);
            title.append(...label.childNodes);
            if (summaries) {
                const entries = Array.from(panel.children).map(labelFor).filter(Boolean).slice(0,2);
                if (entries.length) title.append(create(doc,'small','smc-left-group-summary',entries.join(' · ')));
            }
            const toggle = button(doc, '', 'smc-left-group-toggle');
            toggle.setAttribute('aria-controls', panel.id);
            toggle.setAttribute('aria-label', 'เปิดหรือปิด ' + groupName);
            toggle.append(icon(doc,'chevron-down'));
            if (mark) label.append(mark);
            label.append(title);
            if (counts) {
                const number = findOwned(nav,linkSelector).filter(link=>panel.contains(link)).length;
                if (number) {
                    const badge = create(doc,'span','smc-left-group-count',String(number));
                    badge.setAttribute('aria-label', number+' เมนูย่อย');
                    label.append(badge);
                }
            }
            label.append(toggle);
            const setOpen = open => {
                toggle.setAttribute('aria-expanded', String(open));
                panel.hidden = !open;
            };
            const open = panel.querySelector('[aria-current="page"]') !== null || (stored?.[group.id] ?? (openFirst && index === 0));
            panels.push({group, panel, title, toggle, setOpen, open});
        }
        const openPanels = new Map(panels.map(item=>[item.group.id,item.open]));
        for (const item of panels) {
            item.setOpen(item.open);
            revealGroup.set(item.panel,()=>item.setOpen(true));
            const flip = () => {
                const open = item.panel.hidden;
                item.setOpen(open);
                openPanels.set(item.group.id,open);
                preferences.write?.(Object.fromEntries(openPanels));
            };
            item.toggle.addEventListener('click',flip);
            if (!root.closest('[data-smart-canvas-region]')) {
                item.toggle.parentElement.addEventListener('click',event=>{
                    if (!event.target.closest('button')) flip();
                });
            }
        }
        const restorePanels = openAll => {
            for (const item of panels) item.setOpen(openAll || (openPanels.get(item.group.id) ?? false));
        };
        if (!controls && !search) return restorePanels;
        const tools = addControls(nav);
        if (controls) {
            const row = create(doc,'div','smc-left-tree-controls');
            for (const [label,open] of [['ขยายทั้งหมด',true],['พับทั้งหมด',false]]) {
                const toggle = button(doc,label,'smc-left-action');
                toggle.addEventListener('click',()=>{
                    for (const item of panels) {
                        item.setOpen(open);
                        openPanels.set(item.group.id,open);
                    }
                    for (const section of sections) section.set(open);
                    preferences.write?.(Object.fromEntries(openPanels));
                });
                row.append(toggle);
            }
            tools.append(row);
        }
        if (search) {
            const links = findOwned(nav,linkSelector);
            const linkLabels = new Map(links.map(link=>[link,link.querySelector('.sidebar-nav-text') ?? link]));
            const guide = Array.from(panels).reverse();
            searchFilter(nav,tools,query=>{
                for (const link of links) {
                    const label = linkLabels.get(link);
                    const ownMatch = label.textContent.toLocaleLowerCase('th').includes(query);
                    const groupMatch = panels.some(item=>item.group.contains(link)
                        && item.title.textContent.toLocaleLowerCase('th').includes(query));
                    link.hidden = Boolean(query) && !ownMatch && !groupMatch;
                    highlight(label,query);
                }
                for (const item of guide) {
                    const matches = item.title.textContent.toLocaleLowerCase('th').includes(query);
                    const visibleLink = links.some(link=>!link.hidden && item.panel.contains(link));
                    item.group.hidden = Boolean(query) && !matches && !visibleLink;
                    highlight(item.title,query);
                    item.setOpen(query !== '' ? true : (openPanels.get(item.group.id) ?? true));
                }
                for (const section of sections) section.search(query);
                return links.some(link=>!link.hidden) || panels.some(item=>!item.group.hidden);
            });
        }
    }

    function groupStrip(root, nav, rail, compact = []) {
        const doc = nav.ownerDocument;
        const entries = Array.from(nav.children).filter(item=>item.matches(groupSelector + ', ' + linkSelector));
        if (!entries.length) return;
        const direct = entries.filter(item=>!item.matches(groupSelector));
        const grouped = entries.filter(item=>item.matches(groupSelector));
        if (rail) {
            const region = create(doc,'div','smc-left-rail');
            region.setAttribute('aria-label','แถบไอคอนทางลัด');
            const toggle = button(doc,'','smc-left-rail-control smc-left-rail-mode');
            if (!nav.id) nav.id = nav.parentElement.id + '-navigation';
            const setCollapsed = collapsed => {
                nav.hidden = collapsed;
                toggle.setAttribute('aria-expanded', String(!collapsed));
                toggle.setAttribute('aria-label', collapsed ? 'แสดงรายการเมนู' : 'ย่อเป็นแถบไอคอน');
                toggle.title = toggle.getAttribute('aria-label');
            };
            toggle.setAttribute('aria-controls',nav.id);
            toggle.append(icon(doc,'panel-left-close'));
            toggle.addEventListener('click',()=>setCollapsed(!nav.hidden));
            revealNav.set(nav,()=>setCollapsed(false));
            setCollapsed(false);
            region.append(toggle);
            for (const entry of entries) {
                const text = labelFor(entry);
                const sourceIcon = entry.querySelector('.sidebar-nav-icon [data-lucide], .smc-sidebar-group-mark [data-lucide]');
                const name = sourceIcon?.dataset.lucide ?? (entry.matches(groupSelector) ? 'folders' : 'link');
                const control = entry.matches(groupSelector) ? button(doc,'','smc-left-rail-control')
                    : duplicateLink(entry,'smc-left-rail-control','');
                control.append(icon(doc,name));
                control.title = text;
                control.setAttribute('aria-label',text);
                if (entry.matches(groupSelector)) {
                    control.addEventListener('click',()=>{
                        setCollapsed(false);
                        const group = groupParts(entry);
                        const show = group.label?.querySelector('button[aria-expanded=false]');
                        if (show) show.click();
                        entry.scrollIntoView({block:'nearest'});
                        group.label?.querySelector('button')?.focus({preventScroll:true});
                    });
                }
                region.append(control);
            }
            nav.classList.add('smc-left-rail-content');
            nav.before(region);
            return;
        }

        const choices = [];
        const choiceByKey = new Map();
        const primaryTabs = {
            news:['ภาพรวม','house'],
            learning:['การเรียนรู้','book-open'],
            information:['สารสนเทศ','chart-column'],
            contact:['เกี่ยวกับ','users'],
        };
        for (const link of direct) {
            const key = sectionOf(link)?.key ?? 'news';
            if (!choiceByKey.has(key)) {
                const [label,iconName] = primaryTabs[key];
                const choice = {label,icon:iconName,entries:[]};
                choiceByKey.set(key,choice);
            }
            choiceByKey.get(key).entries.push(link);
        }
        if (!choiceByKey.has('news')) choiceByKey.set('news',{label:'ภาพรวม',icon:'house',entries:[]});
        for (const key of Object.keys(primaryTabs)) {
            if (choiceByKey.has(key)) choices.push(choiceByKey.get(key));
        }
        for (const group of grouped) {
            const symbol = group.querySelector('.smc-sidebar-group-mark [data-lucide]');
            const label = labelFor(group);
            if (/ข้อมูล|องค์กร|ประวัติ/u.test(label) && choiceByKey.has('information')) {
                choiceByKey.get('information').entries.push(group);
            } else {
                choices.push({label,icon:symbol?.dataset.lucide ?? 'book-open',entries:[group]});
            }
        }
        if (choices.length < 2) return;
        const overview = choiceByKey.get('news');
        const tabBar = create(doc,'div','smc-left-tabs');
        tabBar.setAttribute('role','tablist');
        tabBar.setAttribute('aria-label','หมวดหมู่เมนู');
        const controls = [];
        const select = index => {
            const choice = choices[index];
            const isOverview = choice === overview;
            const visible = new Set(choice.entries);
            for (const entry of entries) entry.hidden = !isOverview && !visible.has(entry);
            for (const section of compact) section.overview(isOverview);
            for (const i of choices.keys()) {
                const active = index === i;
                const tab = controls[i];
                tab.setAttribute('aria-selected',String(active));
                tab.tabIndex = active ? 0 : -1;
            }
        };
        for (const [index,choice] of choices.entries()) {
            const tab = button(doc, choice.label, 'smc-left-tab');
            tab.prepend(icon(doc,choice.icon));
            tab.setAttribute('role','tab');
            tab.id = nav.parentElement.id + '-category-tab-' + index;
            const items = (choice === overview ? entries : choice.entries).map(item=>item.id).filter(Boolean);
            if (items.length) tab.setAttribute('aria-controls',items.join(' '));
            if (choice.entries[0]?.matches(groupSelector)) {
                choice.entries[0].setAttribute('role','tabpanel');
                choice.entries[0].setAttribute('aria-labelledby',tab.id);
            }
            choice.entries.forEach(item=>revealTab.set(item,()=>select(index)));
            tab.addEventListener('click',()=>select(index));
            tab.addEventListener('keydown',event=>{
                const key = event.key;
                const count = choices.length;
                const target = key === 'ArrowLeft' ? (index + count - 1) % count
                    : key === 'ArrowRight' ? (index + 1) % count : key === 'Home' ? 0 : key === 'End' ? count - 1 : -1;
                if (target < 0) return;
                event.preventDefault();
                select(target);
                controls[target].focus();
            });
            controls.push(tab);
            tabBar.append(tab);
        }
        nav.before(tabBar);
        const active = choices.findIndex(choice=>choice.entries.some(item=>item.matches('[aria-current=page]')
            || item.querySelector('[aria-current=page]')));
        select(Math.max(0,active));
    }

    function duplicateLink(link, className, text = labelFor(link)) {
        const copy = create(link.ownerDocument,'a',className,text);
        for (const name of ['href','target','rel','aria-current']) {
            if (link.hasAttribute(name)) copy.setAttribute(name,link.getAttribute(name));
        }
        return copy;
    }

    function launcher(root, nav, restorePanels, sections) {
        const doc = nav.ownerDocument;
        const tools = addControls(nav);
        const links = findOwned(nav, linkSelector);
        const groups = findOwned(nav, groupSelector).reverse();
        const preferences = savedPreferences(root,nav.parentElement);
        const stored = preferences.read?.() ?? {};
        const pinned = new Set(Array.isArray(stored.pinned) ? stored.pinned : []);
        const visits = new Map(Array.isArray(stored.visits) ? stored.visits : []);
        const favorites = create(doc,'section','smc-left-favorites');
        const editor = create(doc,'details','smc-left-pin-editor');
        const rows = create(doc,'div','smc-left-pin-list');
        editor.append(create(doc,'summary','','จัดการเมนูที่ปักหมุด'),rows);
        if (links.length) tools.append(favorites, editor);
        const persist = ()=>preferences.write?.({pinned:Array.from(pinned),visits:Array.from(visits)});
        const refresh = () => {
            favorites.replaceChildren();
            const fixed = links.filter(link=>pinned.has(link.getAttribute('href')));
            const popular = links.filter(link=>!pinned.has(link.getAttribute('href')) && visits.get(link.getAttribute('href')) > 0)
                .sort((a,b)=>visits.get(b.getAttribute('href')) - visits.get(a.getAttribute('href'))).slice(0,3);
            for (const [label,entries] of [['เมนูที่ปักหมุด',fixed],['ที่เปิดบ่อย',popular]]) {
                if (!entries.length) continue;
                favorites.append(create(doc,'strong','',label));
                const list = create(doc,'div','smc-left-shortcuts');
                list.append(...entries.map(link=>duplicateLink(link,'smc-left-shortcut')));
                favorites.append(list);
            }
            favorites.hidden = !favorites.childElementCount;
        };
        for (const link of links) {
            const href = link.getAttribute('href');
            const option = button(doc,labelFor(link),'smc-left-action');
            option.setAttribute('aria-pressed',String(pinned.has(href)));
            option.prepend(icon(doc,'pin'));
            option.addEventListener('click',()=>{
                if (pinned.has(href)) pinned.delete(href); else pinned.add(href);
                rows.querySelectorAll('button').forEach((btn,index)=>{
                    btn.setAttribute('aria-pressed',String(pinned.has(links[index].getAttribute('href'))));
                });
                persist();
                refresh();
            });
            link.addEventListener('click',()=>{
                visits.set(href,(visits.get(href) ?? 0) + 1);
                persist();
                refresh();
            });
            rows.append(option);
        }
        refresh();
        searchFilter(nav,tools,query=>{
            for (const link of links) {
                link.hidden = !labelFor(link).toLocaleLowerCase('th').includes(query);
            }
            for (const group of groups) group.hidden = Boolean(query) && !links.some(link=>!link.hidden && group.contains(link));
            restorePanels(query !== '');
            for (const section of sections) section.search(query);
            return links.some(link=>!link.hidden);
        });
    }

    window.enhanceSmartLeftSidebar = root => {
        if (enhanced.has(root)) return;
        const template = root.dataset.sidebarTemplate;
        if (!/^l(?:0[1-9]|10)$/.test(template ?? '')) return;
        enhanced.add(root);
        for (const nav of root.querySelectorAll('.smc-home_nav > nav.sidebar-nav')) {
            addHomeLink(root,nav);
            const groups = findOwned(nav,groupSelector);
            const compact = ['l01','l02','l05','l06','l07','l08','l09','l10'].includes(template) ? compactSections(root,nav) : [];
            if (template === 'l02') {
                Array.from(nav.children).filter(child=>child.matches(groupSelector)).forEach((group,index)=>{
                    group.dataset.leftTone = String(index % 5);
                });
                accordion(root,nav,groups,{counts:true,summaries:true});
            }
            if (template === 'l03') {
                accordion(root,nav,groups);
                groupStrip(root,nav,true);
            }
            if (template === 'l04') accordion(root,nav,groups,{counts:true,summaries:true});
            if (template === 'l05') launcher(root,nav,accordion(root,nav,groups,{summaries:true,openFirst:false}),compact);
            if (template === 'l06' || template === 'l09') accordion(root,nav,groups);
            if (template === 'l07') {
                accordion(root,nav,groups,{counts:true});
                groupStrip(root,nav,false,compact);
            }
            if (template === 'l10') accordion(root,nav,groups,{controls:true,search:true,sections:compact,openFirst:false});
        }
        if (template === 'l05') {
            const feed = root.querySelector('.smc-sidebar_latest .sena-sidebar-data-list');
            const lead = feed?.querySelector('[data-sidebar-news-item]:has(img)') ?? feed?.firstElementChild;
            lead?.setAttribute('data-left-spotlight','');
        }
        root.dataset.leftEnhanced = '';
    };

    window.revealSmartLeftSidebarNode = (root,node) => {
        if (!enhanced.has(root) || !root.contains(node)) return;
        const nav = node.closest('nav.sidebar-nav');
        if (!nav) return;
        const widget = nav.parentElement;
        const search = widget.querySelector('.smc-left-search');
        if (search?.value) {
            search.value = '';
            search.dispatchEvent(new Event('input'));
        }
        if (nav.hidden) revealNav.get(nav)?.();
        const tabTarget = Array.from(nav.children).find(entry=>entry.contains(node));
        if (tabTarget?.hidden) revealTab.get(tabTarget)?.();
        const link = node.closest(linkSelector);
        if (link) revealCompact.get(link)?.();
        for (let entry=node; entry!==nav && entry; entry=entry.parentElement) {
            if (entry.hidden) revealGroup.get(entry)?.();
        }
    };
})();
