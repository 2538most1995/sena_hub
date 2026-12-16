(() => {
    'use strict';

    const THAI_MONTHS = [
        'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];
    const THAI_MONTHS_SHORT = [
        'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
    ];
    const THAI_DAYS = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];

    const DEFAULT_CATEGORIES = {
        qualification: {
            key: 'qualification',
            label: 'การเรียนรู้เพื่อคุณวุฒิ',
            short: 'เพื่อคุณวุฒิ',
            color: '#2563eb',
            bg: '#eff6ff',
            border: '#bfdbfe',
            text: '#1d4ed8'
        },
        self_development: {
            key: 'self_development',
            label: 'การเรียนรู้เพื่อการพัฒนาตนเอง',
            short: 'พัฒนาตนเอง',
            color: '#059669',
            bg: '#ecfdf5',
            border: '#a7f3d0',
            text: '#047857'
        },
        lifelong: {
            key: 'lifelong',
            label: 'การเรียนรู้ตลอดชีวิต',
            short: 'ตลอดชีวิต',
            color: '#7c3aed',
            bg: '#f5f3ff',
            border: '#ddd6fe',
            text: '#6d28d9'
        },
        other: {
            key: 'other',
            label: 'อื่นๆ',
            short: 'อื่นๆ',
            color: '#d97706',
            bg: '#fffbeb',
            border: '#fde68a',
            text: '#b45309'
        }
    };

    const pad2 = (n) => String(n).padStart(2, '0');

    const parseIsoDate = (iso) => {
        if (typeof iso !== 'string') return null;
        const m = iso.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) return null;
        return { y: Number(m[1]), m: Number(m[2]), d: Number(m[3]) };
    };

    const normalizeClientDate = (raw) => {
        if (raw === null || raw === undefined) return '';
        const str = String(raw).trim();
        let y = 0, m = 0, d = 0;
        let match = str.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:[T\s].*)?$/);
        if (match) {
            y = Number(match[1]);
            m = Number(match[2]);
            d = Number(match[3]);
        } else {
            match = str.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/);
            if (!match) return '';
            d = Number(match[1]);
            m = Number(match[2]);
            y = Number(match[3]);
        }
        if (y >= 2400 && y <= 2700) y -= 543;
        if (y < 1970 || y > 2150 || m < 1 || m > 12 || d < 1 || d > 31) return '';
        const dt = new Date(Date.UTC(y, m - 1, d));
        if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== m - 1 || dt.getUTCDate() !== d) return '';
        return `${y}-${pad2(m)}-${pad2(d)}`;
    };

    const normalizeClientCategory = (raw) => {
        const clean = String(raw || '').trim().toLowerCase();
        if (!clean) return 'other';
        if (DEFAULT_CATEGORIES[clean]) return clean;
        const map = {
            '1': 'qualification', 'education': 'qualification', 'คุณวุฒิ': 'qualification', 'การเรียนรู้เพื่อคุณวุฒิ': 'qualification', 'เพื่อคุณวุฒิ': 'qualification',
            '2': 'self_development', 'self-development': 'self_development', 'self development': 'self_development', 'พัฒนาตนเอง': 'self_development', 'การเรียนรู้เพื่อการพัฒนาตนเอง': 'self_development',
            '3': 'lifelong', 'life-long': 'lifelong', 'ตลอดชีวิต': 'lifelong', 'การเรียนรู้ตลอดชีวิต': 'lifelong',
            '4': 'other', 'อื่นๆ': 'other', 'อื่น ๆ': 'other', 'ทั่วไป': 'other'
        };
        if (map[clean]) return map[clean];
        if (clean.includes('คุณวุฒิ')) return 'qualification';
        if (clean.includes('พัฒนาตนเอง') || clean.includes('พัฒนาตน') || clean.includes('อาชีพ')) return 'self_development';
        if (clean.includes('ตลอดชีวิต') || clean.includes('อัธยาศัย') || clean.includes('ห้องสมุด')) return 'lifelong';
        return 'other';
    };

    const normalizeClientTime = (raw) => {
        const clean = String(raw || '').trim().replace(/\s*น\.?$/, '');
        const m = clean.match(/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/);
        if (!m) return '';
        const hh = Number(m[1]);
        const mm = Number(m[2]);
        if (hh < 0 || hh > 23 || mm < 0 || mm > 59) return '';
        return `${pad2(hh)}:${pad2(mm)}`;
    };

    const safeUrl = (raw) => {
        const val = String(raw || '').trim();
        if (/^https?:\/\/[^\s<>"']+$/i.test(val)) return val;
        if (val.startsWith('/') && !val.startsWith('//')) return val;
        return '';
    };

    const formatThaiDateRange = (startIso, endIso) => {
        const s = parseIsoDate(startIso);
        const e = parseIsoDate(endIso || startIso);
        if (!s) return startIso || '';
        const sYear = s.y + 543;
        if (!e || startIso === endIso) {
            return `${s.d} ${THAI_MONTHS[s.m - 1]} ${sYear}`;
        }
        const eYear = e.y + 543;
        if (s.y === e.y && s.m === e.m) {
            return `${s.d} – ${e.d} ${THAI_MONTHS[s.m - 1]} ${sYear}`;
        }
        if (s.y === e.y) {
            return `${s.d} ${THAI_MONTHS_SHORT[s.m - 1]} – ${e.d} ${THAI_MONTHS_SHORT[e.m - 1]} ${sYear}`;
        }
        return `${s.d} ${THAI_MONTHS_SHORT[s.m - 1]} ${sYear} – ${e.d} ${THAI_MONTHS_SHORT[e.m - 1]} ${eYear}`;
    };

    const formatThaiDayHeading = (iso) => {
        const p = parseIsoDate(iso);
        if (!p) return iso;
        const dt = new Date(p.y, p.m - 1, p.d);
        return `วัน${THAI_DAYS[dt.getDay()]}ที่ ${p.d} ${THAI_MONTHS[p.m - 1]} ${p.y + 543}`;
    };

    const escapeHtml = (str) => String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const pickField = (obj, keys) => {
        for (const k of keys) {
            if (Object.prototype.hasOwnProperty.call(obj, k) && obj[k] !== null && obj[k] !== undefined) {
                const v = String(obj[k]).trim();
                if (v !== '') return v;
            }
        }
        return '';
    };

    const parseJsonEventsClient = (rawText) => {
        const clean = String(rawText || '').replace(/^\uFEFF/, '').trim();
        if (!clean) throw new Error('กรุณาเลือกไฟล์ .json หรือวางข้อมูล JSON');
        let parsed;
        try {
            parsed = JSON.parse(clean);
        } catch (err) {
            throw new Error('รูปแบบ JSON ไม่ถูกต้อง กรุณาตรวจสอบเครื่องหมายปีกกาและคอมมา');
        }
        const list = Array.isArray(parsed)
            ? parsed
            : (Array.isArray(parsed?.events) ? parsed.events : (Array.isArray(parsed?.items) ? parsed.items : null));
        if (!list) throw new Error('ไม่พบรายการกิจกรรม ("events") ในไฟล์ JSON');

        const result = [];
        list.forEach((item, idx) => {
            if (!item || typeof item !== 'object') return;
            const title = pickField(item, ['title', 'name', 'summary', 'subject', 'ชื่อกิจกรรม', 'กิจกรรม', 'เรื่อง']);
            const startDate = normalizeClientDate(pickField(item, ['start_date', 'date', 'start', 'startDate', 'วันที่', 'วันเริ่มต้น']));
            if (!title || !startDate) return;
            let endDate = normalizeClientDate(pickField(item, ['end_date', 'end', 'endDate', 'วันสิ้นสุด'])) || startDate;
            if (endDate < startDate) endDate = startDate;
            const category = normalizeClientCategory(pickField(item, ['category', 'category_label', 'type', 'group', 'หมวดหมู่', 'หมวด']));
            const catMeta = DEFAULT_CATEGORIES[category] || DEFAULT_CATEGORIES.other;
            result.push({
                id: `preview-${idx + 1}`,
                title,
                category,
                category_label: catMeta.label,
                start_date: startDate,
                end_date: endDate,
                start_time: normalizeClientTime(pickField(item, ['start_time', 'time', 'startTime', 'เวลาเริ่ม', 'เวลา'])),
                end_time: normalizeClientTime(pickField(item, ['end_time', 'endTime', 'เวลาสิ้นสุด'])),
                location: pickField(item, ['location', 'place', 'venue', 'สถานที่']),
                description: pickField(item, ['description', 'detail', 'details', 'note', 'notes', 'รายละเอียด']),
                url: safeUrl(pickField(item, ['url', 'link', 'ลิงก์']))
            });
        });

        if (!result.length) throw new Error('ไม่พบรายการกิจกรรมที่มี title และ start_date ถูกต้อง');
        return result;
    };

    const refreshIcons = (root) => {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons({ root: root || document });
        }
    };

    const initCalendar = (root) => {
        if (root.dataset.calReady === '1') return;
        root.dataset.calReady = '1';

        const seedEl = root.querySelector('[data-sena-cal-seed]');
        let seed = {};
        if (seedEl) {
            try {
                seed = JSON.parse(seedEl.textContent || '{}');
            } catch (_) {
                seed = {};
            }
        }

        const apiUrl = root.dataset.api || 'calendar_api.php';
        const canSave = root.dataset.canSave === '1';
        const csrfToken = root.dataset.csrf || '';
        const categories = Object.assign({}, DEFAULT_CATEGORIES, seed.categories || {});

        const now = new Date();
        const todayIso = seed.today || `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())}`;
        const initMonthParts = (seed.month || todayIso.slice(0, 7)).split('-').map(Number);

        const state = {
            year: initMonthParts[0] || now.getFullYear(),
            month: initMonthParts[1] || (now.getMonth() + 1), // 1-12
            category: 'all',
            view: 'month', // 'month' | 'list'
            selectedDate: null,
            previewEvents: null, // array if previewing local JSON
            cache: new Map()
        };

        const initYm = `${state.year}-${pad2(state.month)}`;
        state.cache.set(initYm, Array.isArray(seed.events) ? seed.events : []);

        // DOM references
        const monthLabelEl = root.querySelector('[data-cal-month-label]');
        const daysEl = root.querySelector('[data-cal-days]');
        const gridWrapEl = root.querySelector('[data-cal-grid-wrap]');
        const agendaEl = root.querySelector('[data-cal-agenda]');
        const agendaTitleEl = root.querySelector('[data-cal-agenda-title]');
        const agendaSubEl = root.querySelector('[data-cal-agenda-sub]');
        const agendaListEl = root.querySelector('[data-cal-agenda-list]');
        const clearDayBtn = root.querySelector('[data-cal-clear-day]');
        const previewBarEl = root.querySelector('[data-cal-preview-bar]');
        const previewTextEl = root.querySelector('[data-cal-preview-text]');

        const detailModal = root.querySelector('[data-cal-detail-modal]');
        const detailBadge = root.querySelector('[data-cal-detail-badge]');
        const detailTitle = root.querySelector('[data-cal-detail-title]');
        const detailMeta = root.querySelector('[data-cal-detail-meta]');
        const detailDesc = root.querySelector('[data-cal-detail-desc]');
        const detailFoot = root.querySelector('[data-cal-detail-foot]');
        const detailLink = root.querySelector('[data-cal-detail-link]');

        const importModal = root.querySelector('[data-cal-import-modal]');
        const fileInput = root.querySelector('[data-cal-file-input]');
        const fileLabel = root.querySelector('[data-cal-file-label]');
        const jsonTextarea = root.querySelector('[data-cal-json-input]');
        const importStatus = root.querySelector('[data-cal-import-status]');

        const currentYm = () => `${state.year}-${pad2(state.month)}`;

        const getMonthEventsRaw = () => {
            const ym = currentYm();
            if (Array.isArray(state.previewEvents)) {
                const firstDay = `${ym}-01`;
                const lastDate = new Date(state.year, state.month, 0).getDate();
                const lastDay = `${ym}-${pad2(lastDate)}`;
                return state.previewEvents
                    .filter((ev) => ev.start_date <= lastDay && (ev.end_date || ev.start_date) >= firstDay)
                    .sort((a, b) => (a.start_date + (a.start_time || '')).localeCompare(b.start_date + (b.start_time || '')));
            }
            return state.cache.get(ym) || [];
        };

        const getFilteredEvents = (events) => {
            if (state.category === 'all') return events;
            return events.filter((ev) => ev.category === state.category);
        };

        const fetchMonth = async (ym, force = false) => {
            if (Array.isArray(state.previewEvents)) return;
            if (!force && state.cache.has(ym)) return;
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}month=${encodeURIComponent(ym)}`, {
                    headers: { Accept: 'application/json' }
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                state.cache.set(ym, Array.isArray(data.events) ? data.events : []);
            } catch (_) {
                if (!state.cache.has(ym)) state.cache.set(ym, []);
            }
        };

        const updateCategoryCounts = (monthEvents) => {
            const counts = { all: monthEvents.length, qualification: 0, self_development: 0, lifelong: 0, other: 0 };
            monthEvents.forEach((ev) => {
                if (Object.prototype.hasOwnProperty.call(counts, ev.category)) {
                    counts[ev.category] += 1;
                } else {
                    counts.other += 1;
                }
            });
            root.querySelectorAll('[data-cal-count]').forEach((el) => {
                const key = el.getAttribute('data-cal-count');
                el.textContent = String(counts[key] ?? 0);
            });
            root.querySelectorAll('[data-cal-cat]').forEach((btn) => {
                const active = btn.getAttribute('data-cal-cat') === state.category;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };

        const openDetailModal = (ev) => {
            if (!detailModal || !ev) return;
            const cat = categories[ev.category] || categories.other;
            detailBadge.textContent = cat.label;
            detailBadge.style.setProperty('--cat-color', cat.color);
            detailBadge.style.setProperty('--cat-bg', cat.bg);
            detailBadge.style.setProperty('--cat-border', cat.border);
            detailBadge.style.setProperty('--cat-text', cat.text);

            detailTitle.textContent = ev.title;

            const metaRows = [];
            metaRows.push(
                `<div class="sena-cal-meta-row"><i data-lucide="calendar" aria-hidden="true"></i><span>${escapeHtml(formatThaiDateRange(ev.start_date, ev.end_date))}</span></div>`
            );
            if (ev.start_time) {
                const timeStr = ev.end_time ? `${ev.start_time} – ${ev.end_time} น.` : `${ev.start_time} น.`;
                metaRows.push(
                    `<div class="sena-cal-meta-row"><i data-lucide="clock" aria-hidden="true"></i><span>${escapeHtml(timeStr)}</span></div>`
                );
            }
            if (ev.location) {
                metaRows.push(
                    `<div class="sena-cal-meta-row"><i data-lucide="map-pin" aria-hidden="true"></i><span>${escapeHtml(ev.location)}</span></div>`
                );
            }
            detailMeta.innerHTML = metaRows.join('');

            if (ev.description) {
                detailDesc.textContent = ev.description;
                detailDesc.hidden = false;
            } else {
                detailDesc.textContent = '';
                detailDesc.hidden = true;
            }

            if (ev.url) {
                detailLink.href = ev.url;
                detailFoot.hidden = false;
            } else {
                detailLink.href = '#';
                detailFoot.hidden = true;
            }

            detailModal.hidden = false;
            detailModal.setAttribute('aria-hidden', 'false');
            refreshIcons(detailModal);
        };

        const closeModals = () => {
            [detailModal, importModal].forEach((m) => {
                if (!m) return;
                m.hidden = true;
                m.setAttribute('aria-hidden', 'true');
            });
        };

        const renderAgenda = (filteredEvents) => {
            if (!agendaListEl) return;
            let items = filteredEvents;
            if (state.selectedDate) {
                items = filteredEvents.filter((ev) => ev.start_date <= state.selectedDate && (ev.end_date || ev.start_date) >= state.selectedDate);
                agendaTitleEl.textContent = formatThaiDayHeading(state.selectedDate);
                agendaSubEl.textContent = items.length ? `${items.length} กิจกรรมในวันนี้` : 'ไม่มีกิจกรรมในวันที่เลือก';
                clearDayBtn.hidden = false;
            } else {
                const catName = state.category === 'all' ? '' : ` · ${(categories[state.category] || categories.other).label}`;
                agendaTitleEl.textContent = `กิจกรรม${THAI_MONTHS[state.month - 1]} ${state.year + 543}`;
                agendaSubEl.textContent = `${items.length} รายการ${catName}`;
                clearDayBtn.hidden = true;
            }

            if (!items.length) {
                agendaListEl.innerHTML = `
                    <div class="sena-cal-empty">
                        <i data-lucide="calendar-off" aria-hidden="true"></i>
                        <p>ยังไม่มีกิจกรรมในช่วงเวลาหรือหมวดหมู่ที่เลือก</p>
                    </div>`;
                refreshIcons(agendaListEl);
                return;
            }

            const frag = document.createDocumentFragment();
            items.forEach((ev) => {
                const cat = categories[ev.category] || categories.other;
                const s = parseIsoDate(ev.start_date);
                const timeStr = ev.start_time ? (ev.end_time ? `${ev.start_time}–${ev.end_time} น.` : `${ev.start_time} น.`) : '';

                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'sena-cal-agenda-item';
                card.style.setProperty('--cat-color', cat.color);
                card.style.setProperty('--cat-bg', cat.bg);
                card.style.setProperty('--cat-border', cat.border);
                card.style.setProperty('--cat-text', cat.text);

                card.innerHTML = `
                    <div class="sena-cal-agenda-date" aria-hidden="true">
                        <strong>${s ? s.d : ''}</strong>
                        <span>${s ? THAI_MONTHS_SHORT[s.m - 1] : ''}</span>
                    </div>
                    <div class="sena-cal-agenda-info">
                        <div class="sena-cal-agenda-top">
                            <span class="sena-cal-badge">${escapeHtml(cat.label)}</span>
                            ${ev.end_date && ev.end_date !== ev.start_date ? `<span class="sena-cal-range-tag">${escapeHtml(formatThaiDateRange(ev.start_date, ev.end_date))}</span>` : ''}
                        </div>
                        <div class="sena-cal-agenda-name">${escapeHtml(ev.title)}</div>
                        ${(timeStr || ev.location) ? `
                            <div class="sena-cal-agenda-meta">
                                ${timeStr ? `<span><i data-lucide="clock" aria-hidden="true"></i>${escapeHtml(timeStr)}</span>` : ''}
                                ${ev.location ? `<span><i data-lucide="map-pin" aria-hidden="true"></i>${escapeHtml(ev.location)}</span>` : ''}
                            </div>
                        ` : ''}
                    </div>
                `;
                card.addEventListener('click', () => openDetailModal(ev));
                frag.appendChild(card);
            });

            agendaListEl.innerHTML = '';
            agendaListEl.appendChild(frag);
            refreshIcons(agendaListEl);
        };

        const renderGrid = (filteredEvents) => {
            if (!daysEl) return;
            const firstOfMonth = new Date(state.year, state.month - 1, 1);
            const startDow = firstOfMonth.getDay(); // 0=Sun
            const daysInMonth = new Date(state.year, state.month, 0).getDate();
            const prevMonthDays = new Date(state.year, state.month - 1, 0).getDate();
            const totalCells = Math.ceil((startDow + daysInMonth) / 7) * 7;

            // Map ISO date -> array of events covering that date
            const dayMap = new Map();
            const monthStartIso = `${state.year}-${pad2(state.month)}-01`;
            const monthEndIso = `${state.year}-${pad2(state.month)}-${pad2(daysInMonth)}`;

            filteredEvents.forEach((ev) => {
                const sIso = ev.start_date < monthStartIso ? monthStartIso : ev.start_date;
                const eIso = (ev.end_date || ev.start_date) > monthEndIso ? monthEndIso : (ev.end_date || ev.start_date);
                const s = parseIsoDate(sIso);
                const e = parseIsoDate(eIso);
                if (!s || !e) return;
                for (let d = s.d; d <= e.d; d += 1) {
                    const key = `${state.year}-${pad2(state.month)}-${pad2(d)}`;
                    if (!dayMap.has(key)) dayMap.set(key, []);
                    dayMap.get(key).push(ev);
                }
            });

            const frag = document.createDocumentFragment();
            for (let idx = 0; idx < totalCells; idx += 1) {
                const cell = document.createElement('div');
                cell.className = 'sena-cal-cell';
                cell.setAttribute('role', 'gridcell');

                const dow = idx % 7;
                if (dow === 0) cell.classList.add('is-sun');
                if (dow === 6) cell.classList.add('is-sat');

                let cellYear = state.year;
                let cellMonth = state.month;
                let dayNum = 0;
                let isOtherMonth = false;

                if (idx < startDow) {
                    dayNum = prevMonthDays - startDow + idx + 1;
                    isOtherMonth = true;
                    cellMonth -= 1;
                    if (cellMonth < 1) { cellMonth = 12; cellYear -= 1; }
                } else if (idx >= startDow + daysInMonth) {
                    dayNum = idx - (startDow + daysInMonth) + 1;
                    isOtherMonth = true;
                    cellMonth += 1;
                    if (cellMonth > 12) { cellMonth = 1; cellYear += 1; }
                } else {
                    dayNum = idx - startDow + 1;
                }

                const iso = `${cellYear}-${pad2(cellMonth)}-${pad2(dayNum)}`;
                if (isOtherMonth) cell.classList.add('is-muted');
                if (iso === todayIso) cell.classList.add('is-today');
                if (state.selectedDate === iso) cell.classList.add('is-selected');

                const dayBtn = document.createElement('button');
                dayBtn.type = 'button';
                dayBtn.className = 'sena-cal-day-num';
                dayBtn.textContent = String(dayNum);
                dayBtn.setAttribute('aria-label', formatThaiDayHeading(iso));

                const eventsForDay = isOtherMonth ? [] : (dayMap.get(iso) || []);
                if (eventsForDay.length > 0) {
                    cell.classList.add('has-events');
                }

                cell.appendChild(dayBtn);

                if (eventsForDay.length > 0) {
                    // Desktop pills (up to 2 + overflow counter)
                    const pillsWrap = document.createElement('div');
                    pillsWrap.className = 'sena-cal-cell-events';
                    eventsForDay.slice(0, 2).forEach((ev) => {
                        const cat = categories[ev.category] || categories.other;
                        const chip = document.createElement('button');
                        chip.type = 'button';
                        chip.className = 'sena-cal-event-chip';
                        chip.textContent = ev.title;
                        chip.title = `${ev.title} (${cat.label})`;
                        chip.style.setProperty('--cat-color', cat.color);
                        chip.style.setProperty('--cat-bg', cat.bg);
                        chip.style.setProperty('--cat-text', cat.text);
                        chip.addEventListener('click', (e) => {
                            e.stopPropagation();
                            openDetailModal(ev);
                        });
                        pillsWrap.appendChild(chip);
                    });
                    if (eventsForDay.length > 2) {
                        const more = document.createElement('span');
                        more.className = 'sena-cal-more';
                        more.textContent = `+${eventsForDay.length - 2} เพิ่มเติม`;
                        pillsWrap.appendChild(more);
                    }
                    cell.appendChild(pillsWrap);

                    // Mobile compact colored dots
                    const dotsWrap = document.createElement('div');
                    dotsWrap.className = 'sena-cal-cell-dots';
                    dotsWrap.setAttribute('aria-hidden', 'true');
                    eventsForDay.slice(0, 4).forEach((ev) => {
                        const cat = categories[ev.category] || categories.other;
                        const dot = document.createElement('span');
                        dot.style.backgroundColor = cat.color;
                        dotsWrap.appendChild(dot);
                    });
                    cell.appendChild(dotsWrap);
                }

                cell.addEventListener('click', () => {
                    if (isOtherMonth) {
                        state.year = cellYear;
                        state.month = cellMonth;
                        state.selectedDate = iso;
                        navigateAndRender();
                        return;
                    }
                    state.selectedDate = (state.selectedDate === iso) ? null : iso;
                    render();
                });

                frag.appendChild(cell);
            }

            daysEl.innerHTML = '';
            daysEl.appendChild(frag);
        };

        const render = () => {
            if (monthLabelEl) {
                monthLabelEl.textContent = `${THAI_MONTHS[state.month - 1]} ${state.year + 543}`;
            }

            const monthEvents = getMonthEventsRaw();
            updateCategoryCounts(monthEvents);
            const filtered = getFilteredEvents(monthEvents);

            const isListView = state.view === 'list';
            root.classList.toggle('is-list-view', isListView);
            if (gridWrapEl) gridWrapEl.hidden = isListView;

            root.querySelectorAll('[data-cal-view]').forEach((btn) => {
                const active = btn.getAttribute('data-cal-view') === state.view;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            if (previewBarEl) {
                previewBarEl.hidden = !Array.isArray(state.previewEvents);
                if (Array.isArray(state.previewEvents) && previewTextEl) {
                    previewTextEl.textContent = `กำลังแสดงตัวอย่างจากไฟล์ JSON (${state.previewEvents.length} กิจกรรม — ยังไม่ได้บันทึกลงระบบ)`;
                }
            }

            if (!isListView) {
                renderGrid(filtered);
            }
            renderAgenda(filtered);
        };

        const navigateAndRender = async (force = false) => {
            await fetchMonth(currentYm(), force);
            render();
        };

        const showImportMessage = (text, tone = 'info') => {
            if (!importStatus) return;
            importStatus.textContent = text;
            importStatus.className = `sena-cal-import-status is-${tone}`;
            importStatus.hidden = false;
        };

        // Bind Toolbar Buttons
        root.querySelector('[data-cal-prev]')?.addEventListener('click', () => {
            state.month -= 1;
            if (state.month < 1) { state.month = 12; state.year -= 1; }
            state.selectedDate = null;
            navigateAndRender();
        });

        root.querySelector('[data-cal-next]')?.addEventListener('click', () => {
            state.month += 1;
            if (state.month > 12) { state.month = 1; state.year += 1; }
            state.selectedDate = null;
            navigateAndRender();
        });

        root.querySelector('[data-cal-today]')?.addEventListener('click', () => {
            const p = parseIsoDate(todayIso);
            if (p) {
                state.year = p.y;
                state.month = p.m;
                state.selectedDate = todayIso;
                navigateAndRender();
            }
        });

        root.querySelectorAll('[data-cal-view]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextView = btn.getAttribute('data-cal-view') === 'list' ? 'list' : 'month';
                state.view = nextView;
                if (nextView === 'list') state.selectedDate = null;
                render();
            });
        });

        root.querySelectorAll('[data-cal-cat]').forEach((btn) => {
            btn.addEventListener('click', () => {
                state.category = btn.getAttribute('data-cal-cat') || 'all';
                render();
            });
        });

        clearDayBtn?.addEventListener('click', () => {
            state.selectedDate = null;
            render();
        });

        // Preview Reset
        root.querySelector('[data-cal-preview-reset]')?.addEventListener('click', () => {
            state.previewEvents = null;
            state.selectedDate = null;
            navigateAndRender();
        });

        // Open/Close Modals
        root.querySelector('[data-cal-open-import]')?.addEventListener('click', () => {
            if (!importModal) return;
            if (importStatus) importStatus.hidden = true;
            importModal.hidden = false;
            importModal.setAttribute('aria-hidden', 'false');
            refreshIcons(importModal);
        });

        root.querySelectorAll('[data-cal-close-modal]').forEach((el) => {
            el.addEventListener('click', closeModals);
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModals();
        });

        // JSON File Input Reading
        fileInput?.addEventListener('change', () => {
            const file = fileInput.files && fileInput.files[0];
            if (!file) return;
            if (fileLabel) fileLabel.textContent = `เลือกไฟล์แล้ว: ${file.name}`;
            const reader = new FileReader();
            reader.onload = () => {
                if (jsonTextarea) jsonTextarea.value = String(reader.result || '');
                showImportMessage(`อ่านไฟล์ ${file.name} เรียบร้อย พร้อมนำเข้าสู่ปฏิทิน`, 'success');
            };
            reader.onerror = () => {
                showImportMessage('ไม่สามารถอ่านไฟล์ JSON ได้ กรุณาลองใหม่', 'error');
            };
            reader.readAsText(file, 'utf-8');
        });

        // Client-Side Preview Button
        root.querySelector('[data-cal-import-preview]')?.addEventListener('click', () => {
            try {
                const raw = jsonTextarea ? jsonTextarea.value : '';
                const parsedEvents = parseJsonEventsClient(raw);
                state.previewEvents = parsedEvents;
                state.selectedDate = null;
                // Jump automatically to the first event's month so user sees imported events right away
                const firstParsed = parseIsoDate(parsedEvents[0].start_date);
                if (firstParsed) {
                    state.year = firstParsed.y;
                    state.month = firstParsed.m;
                }
                closeModals();
                render();
            } catch (err) {
                showImportMessage(err.message || 'ข้อมูล JSON ไม่ถูกต้อง', 'error');
            }
        });

        // Admin Persistent Save Button (when logged in)
        root.querySelector('[data-cal-import-save]')?.addEventListener('click', async () => {
            if (!canSave) return;
            const raw = jsonTextarea ? jsonTextarea.value.trim() : '';
            if (!raw) {
                showImportMessage('กรุณาเลือกไฟล์ .json หรือวางข้อมูล JSON ก่อนบันทึก', 'error');
                return;
            }
            const modeInput = root.querySelector('input[name="sena_cal_import_mode"]:checked');
            const mode = modeInput ? modeInput.value : 'merge';

            showImportMessage('กำลังนำเข้าและบันทึกข้อมูลลงปฏิทิน...', 'info');
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}action=import`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                        Accept: 'application/json'
                    },
                    body: JSON.stringify({ mode, json: raw, csrf_token: csrfToken })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    showImportMessage(data.message || 'นำเข้าไม่สำเร็จ', 'error');
                    return;
                }
                state.previewEvents = null;
                state.cache.clear();
                // Jump to first event's month if parseable
                try {
                    const parsed = parseJsonEventsClient(raw);
                    const first = parseIsoDate(parsed[0].start_date);
                    if (first) { state.year = first.y; state.month = first.m; }
                } catch (_) {}
                closeModals();
                await navigateAndRender(true);
            } catch (_) {
                showImportMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อบันทึกข้อมูลได้', 'error');
            }
        });

        render();
    };

    const boot = () => {
        document.querySelectorAll('[data-sena-calendar]').forEach(initCalendar);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
