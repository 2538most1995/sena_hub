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

    const HOLIDAY_STYLE = {
        key: 'holiday',
        label: 'วันหยุดราชการ',
        short: 'วันหยุด',
        color: '#dc2626',
        bg: '#fef2f2',
        border: '#fecaca',
        text: '#b91c1c'
    };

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

    const toIso = (y, m, d) => `${y}-${pad2(m)}-${pad2(d)}`;

    const parseIsoDate = (iso) => {
        if (typeof iso !== 'string') return null;
        const m = iso.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) return null;
        return { y: Number(m[1]), m: Number(m[2]), d: Number(m[3]) };
    };

    const dateDiffDays = (isoA, isoB) => {
        const a = parseIsoDate(isoA);
        const b = parseIsoDate(isoB);
        if (!a || !b) return 0;
        const ua = Date.UTC(a.y, a.m - 1, a.d);
        const ub = Date.UTC(b.y, b.m - 1, b.d);
        return Math.round((ub - ua) / 86400000);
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
        const csrfToken = root.dataset.csrf || '';
        const isFullPage = root.classList.contains('is-fullpage');
        const categories = Object.assign({}, DEFAULT_CATEGORIES, seed.categories || {});

        const now = new Date();
        const todayIso = seed.today || toIso(now.getFullYear(), now.getMonth() + 1, now.getDate());
        const initMonthParts = (seed.month || todayIso.slice(0, 7)).split('-').map(Number);

        const state = {
            year: initMonthParts[0] || now.getFullYear(),
            month: initMonthParts[1] || (now.getMonth() + 1),
            category: 'all',
            view: 'month',
            selectedDate: null,
            teacherUnlocked: root.dataset.teacherUnlocked === '1' || Boolean(seed.teacher_unlocked),
            isAdmin: root.dataset.isAdmin === '1' || Boolean(seed.is_admin),
            activeDetailEvent: null,
            pendingEditAfterAuth: null,
            cache: new Map()
        };

        const initYm = `${state.year}-${pad2(state.month)}`;
        state.cache.set(initYm, {
            events: Array.isArray(seed.events) ? seed.events : [],
            holidays: Array.isArray(seed.holidays) ? seed.holidays : []
        });

        // DOM references
        const monthLabelEl = root.querySelector('[data-cal-month-label]');
        const weeksEl = root.querySelector('[data-cal-weeks]');
        const gridWrapEl = root.querySelector('[data-cal-grid-wrap]');
        const agendaTitleEl = root.querySelector('[data-cal-agenda-title]');
        const agendaSubEl = root.querySelector('[data-cal-agenda-sub]');
        const agendaListEl = root.querySelector('[data-cal-agenda-list]');
        const clearDayBtn = root.querySelector('[data-cal-clear-day]');

        const teacherActionBtn = root.querySelector('[data-cal-teacher-action]');
        const teacherLabelEl = root.querySelector('[data-cal-teacher-label]');
        const lockTeacherBtn = root.querySelector('[data-cal-lock-teacher]');
        const teacherBarEl = root.querySelector('[data-cal-teacher-bar]');

        // Detail Popover (Top Layer / Anchored near clicked trigger)
        const detailPopover = root.querySelector('[data-cal-detail-popover]');
        const detailBadge = root.querySelector('[data-cal-detail-badge]');
        const detailTitle = root.querySelector('[data-cal-detail-title]');
        const detailMeta = root.querySelector('[data-cal-detail-meta]');
        const detailDesc = root.querySelector('[data-cal-detail-desc]');
        const detailFoot = root.querySelector('[data-cal-detail-foot]');
        const detailLink = root.querySelector('[data-cal-detail-link]');
        const detailManage = root.querySelector('[data-cal-detail-manage]');
        const detailEditBtn = root.querySelector('[data-cal-detail-edit]');
        const detailDeleteBtn = root.querySelector('[data-cal-detail-delete]');

        // School-code auth modal
        const authModal = root.querySelector('[data-cal-auth-modal]');
        const authForm = root.querySelector('[data-cal-auth-form]');
        const codeInput = root.querySelector('[data-cal-code-input]');
        const authStatus = root.querySelector('[data-cal-auth-status]');

        // Teacher event editor modal
        const editorModal = root.querySelector('[data-cal-editor-modal]');
        const editorHeading = root.querySelector('[data-cal-editor-heading]');
        const editorForm = root.querySelector('[data-cal-editor-form]');
        const editorStatus = root.querySelector('[data-cal-editor-status]');

        // Portal overlays to document.body so parent CSS transforms (e.g. .fade-in) never trap fixed positioning
        const hasNativePopover = Boolean(
            detailPopover
            && Object.hasOwn(HTMLElement.prototype, 'popover')
            && typeof detailPopover.showPopover === 'function'
        );
        if (detailPopover) {
            if (!hasNativePopover) {
                detailPopover.removeAttribute('popover');
                detailPopover.hidden = true;
            }
            document.body.appendChild(detailPopover);
        }
        [authModal, editorModal].forEach((m) => {
            if (m) document.body.appendChild(m);
        });

        let activeAnchorEl = null;
        let lastPointerPoint = null;
        let lastDismissed = { anchor: null, at: 0, wasPinned: false };
        let popoverPinned = false;
        let hoverOpenTimer = 0;
        let hoverCloseTimer = 0;
        let repositionRaf = 0;

        const cancelHoverTimers = () => {
            if (hoverOpenTimer) {
                window.clearTimeout(hoverOpenTimer);
                hoverOpenTimer = 0;
            }
            if (hoverCloseTimer) {
                window.clearTimeout(hoverCloseTimer);
                hoverCloseTimer = 0;
            }
        };

        const currentYm = () => `${state.year}-${pad2(state.month)}`;

        const getMonthRange = () => {
            const daysInMonth = new Date(state.year, state.month, 0).getDate();
            return {
                firstIso: toIso(state.year, state.month, 1),
                lastIso: toIso(state.year, state.month, daysInMonth),
                daysInMonth
            };
        };

        const getCategoryStyle = (item) => {
            if (item && (item.is_holiday || item.category === 'holiday')) {
                return HOLIDAY_STYLE;
            }
            return categories[item?.category] || categories.other;
        };

        const getCachedMonth = () => {
            return state.cache.get(currentYm()) || { events: [], holidays: [] };
        };

        const fetchMonth = async (ym, force = false) => {
            if (!force && state.cache.has(ym)) return;
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}month=${encodeURIComponent(ym)}`, {
                    headers: { Accept: 'application/json' }
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                state.cache.set(ym, {
                    events: Array.isArray(data.events) ? data.events : [],
                    holidays: Array.isArray(data.holidays) ? data.holidays : []
                });
                if (typeof data.teacher_unlocked === 'boolean') {
                    state.teacherUnlocked = data.teacher_unlocked;
                }
            } catch (_) {
                if (!state.cache.has(ym)) {
                    state.cache.set(ym, { events: [], holidays: [] });
                }
            }
        };

        const syncTeacherUi = () => {
            if (teacherActionBtn && teacherLabelEl) {
                teacherLabelEl.textContent = state.teacherUnlocked ? 'เพิ่มกิจกรรม' : 'เพิ่ม/แก้ไข (ครู)';
                const icon = teacherActionBtn.querySelector('svg, i');
                if (icon) {
                    const replacement = document.createElement('i');
                    replacement.setAttribute('data-lucide', state.teacherUnlocked ? 'plus' : 'key-round');
                    replacement.setAttribute('aria-hidden', 'true');
                    icon.replaceWith(replacement);
                    refreshIcons(teacherActionBtn);
                }
            }
            if (lockTeacherBtn) {
                lockTeacherBtn.hidden = !(state.teacherUnlocked && !state.isAdmin);
            }
            if (teacherBarEl) {
                teacherBarEl.hidden = !state.teacherUnlocked;
            }
        };

        const isPopoverOpen = () => {
            if (!detailPopover) return false;
            if (hasNativePopover) {
                return detailPopover.matches(':popover-open');
            }
            return !detailPopover.hidden && detailPopover.classList.contains('is-fallback-open');
        };

        const clearActiveAnchor = () => {
            cancelHoverTimers();
            popoverPinned = false;
            if (activeAnchorEl) {
                activeAnchorEl.classList.remove('is-popover-active');
                activeAnchorEl = null;
            }
            lastPointerPoint = null;
        };

        const closePopover = () => {
            cancelHoverTimers();
            if (!detailPopover) return;
            if (hasNativePopover) {
                if (detailPopover.matches(':popover-open')) {
                    try { detailPopover.hidePopover(); } catch (_) {}
                }
            } else {
                detailPopover.classList.remove('is-fallback-open');
                detailPopover.hidden = true;
            }
            clearActiveAnchor();
        };

        const scheduleHoverClose = () => {
            if (popoverPinned) return;
            cancelHoverTimers();
            hoverCloseTimer = window.setTimeout(() => {
                hoverCloseTimer = 0;
                if (!popoverPinned) closePopover();
            }, 220);
        };

        const bindHoverPreview = (el, ev) => {
            el.addEventListener('pointerenter', (e) => {
                if (e.pointerType && e.pointerType !== 'mouse') return;
                if (popoverPinned && isPopoverOpen()) return;
                cancelHoverTimers();
                if (isPopoverOpen() && activeAnchorEl === el && state.activeDetailEvent?.id === ev.id) {
                    return;
                }
                const delay = isPopoverOpen() ? 0 : 150;
                hoverOpenTimer = window.setTimeout(() => {
                    hoverOpenTimer = 0;
                    if (popoverPinned && isPopoverOpen()) return;
                    openDetailPopover(ev, el, e, { pinned: false });
                }, delay);
            });
            el.addEventListener('pointerleave', (e) => {
                if (e.pointerType && e.pointerType !== 'mouse') return;
                if (hoverOpenTimer) {
                    window.clearTimeout(hoverOpenTimer);
                    hoverOpenTimer = 0;
                }
                if (!popoverPinned && isPopoverOpen()) {
                    scheduleHoverClose();
                }
            });
        };

        const closeModals = () => {
            closePopover();
            [authModal, editorModal].forEach((m) => {
                if (!m) return;
                m.hidden = true;
                m.setAttribute('aria-hidden', 'true');
            });
        };

        const clamp = (val, min, max) => Math.max(min, Math.min(max, val));

        const positionPopover = () => {
            if (!detailPopover || !activeAnchorEl || !isPopoverOpen()) return;
            if (!document.body.contains(activeAnchorEl)) {
                closePopover();
                return;
            }

            const rect = activeAnchorEl.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const pad = 12;
            const gap = 10;

            // If anchor scrolled completely off viewport, close popover smoothly
            if (rect.bottom < 0 || rect.top > vh || rect.right < 0 || rect.left > vw) {
                closePopover();
                return;
            }

            const popRect = detailPopover.getBoundingClientRect();
            const popW = popRect.width || Math.min(336, vw - pad * 2);
            const popH = popRect.height || 220;

            const isAgendaCard = activeAnchorEl.classList.contains('sena-cal-agenda-item');
            const isMobile = vw <= 640;

            const focusX = (lastPointerPoint && lastPointerPoint.x >= rect.left && lastPointerPoint.x <= rect.right)
                ? lastPointerPoint.x
                : (rect.left + rect.width / 2);
            const focusY = rect.top + rect.height / 2;

            let placement = 'bottom';
            let left = pad;
            let top = pad;
            let arrowOffset = 24;

            const spaceRight = vw - rect.right - pad;
            const spaceLeft = rect.left - pad;
            const spaceBelow = vh - rect.bottom - pad;
            const spaceAbove = rect.top - pad;

            if (!isMobile && !isAgendaCard) {
                if (spaceRight >= popW + gap) {
                    placement = 'right';
                    left = rect.right + gap;
                    top = clamp(focusY - Math.min(44, popH / 2), pad, Math.max(pad, vh - popH - pad));
                    arrowOffset = clamp(focusY - top, 18, Math.max(18, popH - 18));
                } else if (spaceLeft >= popW + gap) {
                    placement = 'left';
                    left = rect.left - popW - gap;
                    top = clamp(focusY - Math.min(44, popH / 2), pad, Math.max(pad, vh - popH - pad));
                    arrowOffset = clamp(focusY - top, 18, Math.max(18, popH - 18));
                } else if (spaceBelow >= popH + gap || spaceBelow >= spaceAbove) {
                    placement = 'bottom';
                    top = Math.min(rect.bottom + gap, Math.max(pad, vh - popH - pad));
                    left = clamp(focusX - popW / 2, pad, Math.max(pad, vw - popW - pad));
                    arrowOffset = clamp(focusX - left, 18, Math.max(18, popW - 18));
                } else {
                    placement = 'top';
                    top = Math.max(pad, rect.top - popH - gap);
                    left = clamp(focusX - popW / 2, pad, Math.max(pad, vw - popW - pad));
                    arrowOffset = clamp(focusX - left, 18, Math.max(18, popW - 18));
                }
            } else {
                if (spaceBelow >= popH + gap || spaceBelow >= spaceAbove) {
                    placement = 'bottom';
                    top = Math.min(rect.bottom + gap, Math.max(pad, vh - popH - pad));
                } else {
                    placement = 'top';
                    top = Math.max(pad, rect.top - popH - gap);
                }
                left = clamp(focusX - popW / 2, pad, Math.max(pad, vw - popW - pad));
                arrowOffset = clamp(focusX - left, 18, Math.max(18, popW - 18));
            }

            detailPopover.dataset.placement = placement;
            detailPopover.style.left = `${Math.round(left)}px`;
            detailPopover.style.top = `${Math.round(top)}px`;
            detailPopover.style.setProperty('--pop-arrow', `${Math.round(arrowOffset)}px`);
        };

        const scheduleReposition = () => {
            if (!isPopoverOpen() || repositionRaf) return;
            repositionRaf = window.requestAnimationFrame(() => {
                repositionRaf = 0;
                positionPopover();
            });
        };

        const setStatus = (el, text, tone = 'info') => {
            if (!el) return;
            if (!text) {
                el.hidden = true;
                el.textContent = '';
                return;
            }
            el.textContent = text;
            el.className = `sena-cal-import-status is-${tone}`;
            el.hidden = false;
        };

        const openAuthModal = (pendingEvent = null) => {
            if (!authModal) return;
            closeModals();
            state.pendingEditAfterAuth = pendingEvent;
            if (codeInput) codeInput.value = '';
            setStatus(authStatus, '');
            authModal.hidden = false;
            authModal.setAttribute('aria-hidden', 'false');
            refreshIcons(authModal);
            setTimeout(() => codeInput?.focus(), 40);
        };

        const openEditorModal = (ev = null) => {
            if (!editorModal || !editorForm) return;
            closeModals();
            setStatus(editorStatus, '');

            const isEdit = Boolean(ev && ev.id && !ev.is_holiday);
            if (editorHeading) {
                editorHeading.textContent = isEdit ? 'แก้ไขกิจกรรมในปฏิทิน' : 'เพิ่มกิจกรรมในปฏิทิน';
            }

            const defaultDate = state.selectedDate
                || (currentYm() === todayIso.slice(0, 7) ? todayIso : `${currentYm()}-01`);

            const setField = (name, val) => {
                const input = editorForm.querySelector(`[data-cal-field="${name}"]`);
                if (input) input.value = val ?? '';
            };

            setField('id', isEdit ? String(ev.id) : '0');
            setField('title', isEdit ? ev.title : '');
            setField('category', isEdit ? ev.category : 'qualification');
            setField('start_date', isEdit ? ev.start_date : defaultDate);
            setField('end_date', isEdit ? (ev.end_date || ev.start_date) : defaultDate);
            setField('start_time', isEdit ? ev.start_time : '');
            setField('end_time', isEdit ? ev.end_time : '');
            setField('location', isEdit ? ev.location : '');
            setField('description', isEdit ? ev.description : '');
            setField('url', isEdit ? ev.url : '');

            editorModal.hidden = false;
            editorModal.setAttribute('aria-hidden', 'false');
            refreshIcons(editorModal);
            setTimeout(() => editorForm.querySelector('[data-cal-field="title"]')?.focus(), 40);
        };

        const openDetailPopover = (ev, anchorEl = null, triggerEvent = null, opts = {}) => {
            if (!detailPopover || !ev) return;
            const pinned = opts.pinned !== false;
            cancelHoverTimers();

            // Prevent immediate re-open ONLY when native light-dismiss just closed a pinned click on this exact trigger
            if (pinned && anchorEl && lastDismissed.anchor === anchorEl && lastDismissed.wasPinned && (performance.now() - lastDismissed.at) < 280) {
                lastDismissed = { anchor: null, at: 0, wasPinned: false };
                return;
            }
            lastDismissed = { anchor: null, at: 0, wasPinned: false };

            // Same trigger already open: click pins a hover preview, or toggles closed if already pinned
            if (isPopoverOpen() && anchorEl && activeAnchorEl === anchorEl && state.activeDetailEvent?.id === ev.id) {
                if (pinned && !popoverPinned) {
                    popoverPinned = true;
                    return;
                }
                if (pinned) {
                    closePopover();
                }
                return;
            }

            // Close any open auth/editor modal first (only when user explicitly clicks, never hijack open modals on hover)
            if (!pinned && ((authModal && !authModal.hidden) || (editorModal && !editorModal.hidden))) {
                return;
            }
            [authModal, editorModal].forEach((m) => {
                if (!m) return;
                m.hidden = true;
                m.setAttribute('aria-hidden', 'true');
            });

            clearActiveAnchor();
            popoverPinned = pinned;
            state.activeDetailEvent = ev;
            activeAnchorEl = anchorEl || root;
            if (anchorEl) anchorEl.classList.add('is-popover-active');
            lastPointerPoint = (triggerEvent && typeof triggerEvent.clientX === 'number' && triggerEvent.clientX > 0)
                ? { x: triggerEvent.clientX, y: triggerEvent.clientY }
                : null;

            const cat = getCategoryStyle(ev);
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

            if (ev.description && ev.description !== ev.title) {
                detailDesc.textContent = ev.description;
                detailDesc.hidden = false;
            } else {
                detailDesc.textContent = '';
                detailDesc.hidden = true;
            }

            const hasUrl = Boolean(ev.url);
            const canManageThis = Boolean(!ev.is_holiday && ev.id && state.teacherUnlocked);

            if (detailLink) {
                detailLink.href = hasUrl ? ev.url : '#';
                detailLink.hidden = !hasUrl;
            }
            if (detailManage) {
                detailManage.hidden = !canManageThis;
            }
            if (detailFoot) {
                detailFoot.hidden = !(hasUrl || canManageThis);
            }

            refreshIcons(detailPopover);

            if (hasNativePopover) {
                if (!detailPopover.matches(':popover-open')) {
                    try { detailPopover.showPopover(); } catch (_) {}
                }
            } else {
                detailPopover.hidden = false;
                detailPopover.classList.add('is-fallback-open');
            }

            positionPopover();
        };

        const MAX_SPAN_BAR_DAYS = 5;

        const getEventTotalDays = (ev) => Math.max(1, dateDiffDays(ev.start_date, ev.end_date || ev.start_date) + 1);

        const isLongMilestoneEvent = (ev) => Boolean(ev && !ev.is_holiday && getEventTotalDays(ev) > MAX_SPAN_BAR_DAYS);

        const overlapsRange = (item, startIso, endIso) => {
            const s = item.start_date;
            const e = item.end_date || item.start_date;
            return s <= endIso && e >= startIso;
        };

        const updateCategoryCounts = (eventsInMonth, holidaysInMonth) => {
            const counts = {
                all: eventsInMonth.length + holidaysInMonth.length,
                qualification: 0,
                self_development: 0,
                lifelong: 0,
                other: 0,
                holiday: holidaysInMonth.length
            };
            eventsInMonth.forEach((ev) => {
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

        const buildVisibleItems = (allEvents, allHolidays) => {
            if (state.category === 'holiday') {
                return allHolidays.slice();
            }
            if (state.category === 'all') {
                return [...allHolidays, ...allEvents];
            }
            return allEvents.filter((ev) => ev.category === state.category);
        };

        const renderAgenda = (visibleInMonth) => {
            if (!agendaListEl) return;
            const sorted = visibleInMonth.slice().sort((a, b) => {
                const cmpDate = a.start_date.localeCompare(b.start_date);
                if (cmpDate !== 0) return cmpDate;
                if (Boolean(a.is_holiday) !== Boolean(b.is_holiday)) {
                    return a.is_holiday ? -1 : 1;
                }
                return (a.start_time || '').localeCompare(b.start_time || '');
            });

            let items = sorted;
            if (state.selectedDate) {
                items = sorted.filter((ev) => {
                    if (isLongMilestoneEvent(ev)) {
                        const endIso = ev.end_date || ev.start_date;
                        return ev.start_date === state.selectedDate || endIso === state.selectedDate;
                    }
                    return overlapsRange(ev, state.selectedDate, state.selectedDate);
                });
                agendaTitleEl.textContent = formatThaiDayHeading(state.selectedDate);
                agendaSubEl.textContent = items.length ? `${items.length} รายการในวันนี้` : 'ไม่มีกิจกรรมหรือวันหยุดในวันที่เลือก';
                clearDayBtn.hidden = false;
            } else {
                const catName = state.category === 'all'
                    ? ''
                    : (state.category === 'holiday' ? ' · วันหยุดราชการ' : ` · ${(categories[state.category] || categories.other).label}`);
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
                const cat = getCategoryStyle(ev);
                const s = parseIsoDate(ev.start_date);
                const timeStr = ev.start_time ? (ev.end_time ? `${ev.start_time}–${ev.end_time} น.` : `${ev.start_time} น.`) : '';

                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'sena-cal-agenda-item' + (ev.is_holiday ? ' is-holiday-card' : '');
                card.style.setProperty('--cat-color', cat.color);
                card.style.setProperty('--cat-bg', cat.bg);
                card.style.setProperty('--cat-border', cat.border);
                card.style.setProperty('--cat-text', cat.text);

                const isMilestone = isLongMilestoneEvent(ev);
                const endIso = ev.end_date || ev.start_date;
                const milestoneBadge = isMilestone
                    ? (state.selectedDate === ev.start_date
                        ? '<span class="sena-cal-ms-pill is-start">วันเริ่มต้น</span>'
                        : (state.selectedDate === endIso
                            ? '<span class="sena-cal-ms-pill is-end">วันสิ้นสุด</span>'
                            : '<span class="sena-cal-ms-pill is-long">กิจกรรมระยะยาว</span>'))
                    : '';

                card.innerHTML = `
                    <div class="sena-cal-agenda-date" aria-hidden="true">
                        <strong>${s ? s.d : ''}</strong>
                        <span>${s ? THAI_MONTHS_SHORT[s.m - 1] : ''}</span>
                    </div>
                    <div class="sena-cal-agenda-info">
                        <div class="sena-cal-agenda-top">
                            <span class="sena-cal-badge">${escapeHtml(cat.label)}</span>
                            ${milestoneBadge}
                            ${ev.end_date && ev.end_date !== ev.start_date ? `<span class="sena-cal-range-tag">${escapeHtml(formatThaiDateRange(ev.start_date, ev.end_date))}</span>` : ''}
                        </div>
                        <div class="sena-cal-agenda-name">${escapeHtml(ev.title)}</div>
                        ${(timeStr || (!ev.is_holiday && ev.location)) ? `
                            <div class="sena-cal-agenda-meta">
                                ${timeStr ? `<span><i data-lucide="clock" aria-hidden="true"></i>${escapeHtml(timeStr)}</span>` : ''}
                                ${(!ev.is_holiday && ev.location) ? `<span><i data-lucide="map-pin" aria-hidden="true"></i>${escapeHtml(ev.location)}</span>` : ''}
                            </div>
                        ` : ''}
                    </div>
                `;
                card.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openDetailPopover(ev, card, e, { pinned: true });
                });
                bindHoverPreview(card, ev);
                frag.appendChild(card);
            });

            agendaListEl.innerHTML = '';
            agendaListEl.appendChild(frag);
            refreshIcons(agendaListEl);
        };

        const renderWeeks = (visibleItems, allHolidays) => {
            if (!weeksEl) return;

            // Map every Thai holiday date in visible grid so day numbers turn red even when viewing a filtered category
            const holidayDateMap = new Map();
            allHolidays.forEach((h) => {
                if (Array.isArray(h.dates) && h.dates.length) {
                    h.dates.forEach((dt) => holidayDateMap.set(dt, h.title));
                } else {
                    const spanDays = Math.max(0, dateDiffDays(h.start_date, h.end_date || h.start_date));
                    const p = parseIsoDate(h.start_date);
                    if (p) {
                        for (let i = 0; i <= spanDays; i += 1) {
                            const d = new Date(p.y, p.m - 1, p.d + i);
                            holidayDateMap.set(toIso(d.getFullYear(), d.getMonth() + 1, d.getDate()), h.title);
                        }
                    }
                }
            });

            const firstOfMonth = new Date(state.year, state.month - 1, 1);
            const startDow = firstOfMonth.getDay(); // 0=Sun
            const daysInMonth = new Date(state.year, state.month, 0).getDate();
            const totalWeeks = Math.ceil((startDow + daysInMonth) / 7);
            const maxVisibleLanes = isFullPage ? 4 : 3;

            const selectDay = (cellInfo) => {
                if (cellInfo.isOtherMonth) {
                    state.year = cellInfo.y;
                    state.month = cellInfo.m;
                    state.selectedDate = cellInfo.iso;
                    navigateAndRender();
                    return;
                }
                state.selectedDate = (state.selectedDate === cellInfo.iso) ? null : cellInfo.iso;
                render();
            };

            const frag = document.createDocumentFragment();

            for (let w = 0; w < totalWeeks; w += 1) {
                const weekDays = [];
                for (let col = 0; col < 7; col += 1) {
                    const dayOffset = (w * 7 + col) - startDow;
                    const dt = new Date(state.year, state.month - 1, 1 + dayOffset);
                    const y = dt.getFullYear();
                    const m = dt.getMonth() + 1;
                    const d = dt.getDate();
                    const iso = toIso(y, m, d);
                    weekDays.push({
                        col,
                        y,
                        m,
                        d,
                        iso,
                        isOtherMonth: (y !== state.year || m !== state.month),
                        isSun: col === 0,
                        isSat: col === 6,
                        isToday: iso === todayIso,
                        isSelected: state.selectedDate === iso,
                        holidayName: holidayDateMap.get(iso) || ''
                    });
                }

                const weekStartIso = weekDays[0].iso;
                const weekEndIso = weekDays[6].iso;

                // Collect & clip all visible events/holidays intersecting this week
                const segments = [];
                visibleItems.forEach((ev) => {
                    const evStart = ev.start_date;
                    const evEnd = ev.end_date || ev.start_date;
                    if (evStart > weekEndIso || evEnd < weekStartIso) return;

                    // Events longer than 5 days: mark ONLY start date ("เริ่ม") and end date ("สิ้นสุด")
                    if (isLongMilestoneEvent(ev)) {
                        if (evStart >= weekStartIso && evStart <= weekEndIso) {
                            const col = Math.max(0, Math.min(6, dateDiffDays(weekStartIso, evStart)));
                            segments.push({
                                ev,
                                startCol: col,
                                endCol: col,
                                span: 1,
                                contLeft: false,
                                contRight: false,
                                milestone: 'start'
                            });
                        }
                        if (evEnd !== evStart && evEnd >= weekStartIso && evEnd <= weekEndIso) {
                            const col = Math.max(0, Math.min(6, dateDiffDays(weekStartIso, evEnd)));
                            segments.push({
                                ev,
                                startCol: col,
                                endCol: col,
                                span: 1,
                                contLeft: false,
                                contRight: false,
                                milestone: 'end'
                            });
                        }
                        return;
                    }

                    const clippedStart = evStart < weekStartIso ? weekStartIso : evStart;
                    const clippedEnd = evEnd > weekEndIso ? weekEndIso : evEnd;
                    const startCol = Math.max(0, Math.min(6, dateDiffDays(weekStartIso, clippedStart)));
                    const endCol = Math.max(startCol, Math.min(6, dateDiffDays(weekStartIso, clippedEnd)));
                    const span = endCol - startCol + 1;

                    segments.push({
                        ev,
                        startCol,
                        endCol,
                        span,
                        contLeft: evStart < weekStartIso,
                        contRight: evEnd > weekEndIso,
                        milestone: null
                    });
                });

                // Pack segments cleanly: holidays/earlier start first, then longer multi-day bars first!
                segments.sort((a, b) => {
                    if (a.startCol !== b.startCol) return a.startCol - b.startCol;
                    if (a.span !== b.span) return b.span - a.span;
                    if (Boolean(a.ev.is_holiday) !== Boolean(b.ev.is_holiday)) {
                        return a.ev.is_holiday ? -1 : 1;
                    }
                    return (a.ev.title || '').localeCompare(b.ev.title || '', 'th');
                });

                const laneOccupancy = []; // array of 7-bool arrays
                const placedSegments = [];
                const overflowByCol = [0, 0, 0, 0, 0, 0, 0];
                const dotsByCol = [[], [], [], [], [], [], []];

                segments.forEach((seg) => {
                    for (let c = seg.startCol; c <= seg.endCol; c += 1) {
                        dotsByCol[c].push(seg.ev);
                    }

                    let assignedLane = -1;
                    for (let l = 0; l < laneOccupancy.length; l += 1) {
                        let free = true;
                        for (let c = seg.startCol; c <= seg.endCol; c += 1) {
                            if (laneOccupancy[l][c]) {
                                free = false;
                                break;
                            }
                        }
                        if (free) {
                            assignedLane = l;
                            break;
                        }
                    }
                    if (assignedLane === -1) {
                        assignedLane = laneOccupancy.length;
                        laneOccupancy.push([false, false, false, false, false, false, false]);
                    }
                    for (let c = seg.startCol; c <= seg.endCol; c += 1) {
                        laneOccupancy[assignedLane][c] = true;
                    }

                    if (assignedLane < maxVisibleLanes) {
                        placedSegments.push({ ...seg, lane: assignedLane });
                    } else {
                        for (let c = seg.startCol; c <= seg.endCol; c += 1) {
                            overflowByCol[c] += 1;
                        }
                    }
                });

                const weekEl = document.createElement('div');
                weekEl.className = 'sena-cal-week';
                weekEl.setAttribute('role', 'row');

                // Layer 1: Background 7-column day grid (handles borders, shading, and cell clicks)
                const bgEl = document.createElement('div');
                bgEl.className = 'sena-cal-week-bg';
                weekDays.forEach((day) => {
                    const colEl = document.createElement('div');
                    colEl.className = 'sena-cal-day-col';
                    colEl.setAttribute('role', 'gridcell');
                    if (day.isOtherMonth) colEl.classList.add('is-muted');
                    if (day.isSun) colEl.classList.add('is-sun');
                    if (day.isSat) colEl.classList.add('is-sat');
                    if (day.holidayName && !day.isOtherMonth) colEl.classList.add('is-holiday');
                    if (day.isToday) colEl.classList.add('is-today');
                    if (day.isSelected) colEl.classList.add('is-selected');
                    colEl.addEventListener('click', () => selectDay(day));
                    bgEl.appendChild(colEl);
                });
                weekEl.appendChild(bgEl);

                // Layer 2: Foreground normal-flow rows (Headers + Continuous Spanning Event Lanes + Mobile Dots)
                const fgEl = document.createElement('div');
                fgEl.className = 'sena-cal-week-fg';

                // 2A: Day Numbers Header Row
                const headersEl = document.createElement('div');
                headersEl.className = 'sena-cal-week-headers';
                weekDays.forEach((day) => {
                    const headCell = document.createElement('div');
                    headCell.className = 'sena-cal-day-head';
                    if (day.isOtherMonth) headCell.classList.add('is-muted');
                    if (day.isSun) headCell.classList.add('is-sun');
                    if (day.isSat) headCell.classList.add('is-sat');
                    if (day.holidayName && !day.isOtherMonth) headCell.classList.add('is-holiday');
                    if (day.isToday) headCell.classList.add('is-today');

                    const numBtn = document.createElement('button');
                    numBtn.type = 'button';
                    numBtn.className = 'sena-cal-day-num';
                    numBtn.textContent = String(day.d);
                    numBtn.setAttribute('aria-label', formatThaiDayHeading(day.iso) + (day.holidayName ? ` (${day.holidayName})` : ''));
                    if (day.holidayName) numBtn.title = day.holidayName;
                    numBtn.addEventListener('click', () => selectDay(day));
                    headCell.appendChild(numBtn);

                    if (day.holidayName && !day.isOtherMonth) {
                        const hTag = document.createElement('span');
                        hTag.className = 'sena-cal-holiday-dot-label';
                        hTag.textContent = 'หยุด';
                        hTag.title = day.holidayName;
                        headCell.appendChild(hTag);
                    }

                    headersEl.appendChild(headCell);
                });
                fgEl.appendChild(headersEl);

                // 2B: Desktop Continuous Multi-Day Spanning Event Lanes
                const lanesEl = document.createElement('div');
                lanesEl.className = 'sena-cal-week-lanes';
                placedSegments.forEach((seg) => {
                    const cat = getCategoryStyle(seg.ev);
                    const bar = document.createElement('button');
                    bar.type = 'button';
                    bar.className = 'sena-cal-span-bar';
                    if (seg.ev.is_holiday) bar.classList.add('is-holiday-bar');
                    if (seg.span > 1) bar.classList.add('is-multiday');
                    if (seg.contLeft) bar.classList.add('is-cont-left');
                    if (seg.contRight) bar.classList.add('is-cont-right');
                    if (seg.milestone === 'start') bar.classList.add('is-milestone-start');
                    if (seg.milestone === 'end') bar.classList.add('is-milestone-end');

                    bar.style.gridColumn = `${seg.startCol + 1} / span ${seg.span}`;
                    bar.style.gridRow = String(seg.lane + 1);
                    bar.style.setProperty('--cat-color', cat.color);
                    bar.style.setProperty('--cat-bg', cat.bg);
                    bar.style.setProperty('--cat-border', cat.border);
                    bar.style.setProperty('--cat-text', cat.text);

                    if (seg.milestone === 'start') {
                        bar.innerHTML = `<span class="sena-cal-ms-tag is-start">เริ่ม</span><span class="sena-cal-bar-text">${escapeHtml(seg.ev.title)}</span>`;
                        bar.setAttribute('aria-label', `เริ่ม ${seg.ev.title} (${cat.label}) ${formatThaiDateRange(seg.ev.start_date, seg.ev.end_date)}`);
                    } else if (seg.milestone === 'end') {
                        bar.innerHTML = `<span class="sena-cal-ms-tag is-end">สิ้นสุด</span><span class="sena-cal-bar-text">${escapeHtml(seg.ev.title)}</span>`;
                        bar.setAttribute('aria-label', `สิ้นสุด ${seg.ev.title} (${cat.label}) ${formatThaiDateRange(seg.ev.start_date, seg.ev.end_date)}`);
                    } else {
                        bar.textContent = seg.ev.title;
                        bar.setAttribute('aria-label', `${seg.ev.title} (${cat.label}) ${formatThaiDateRange(seg.ev.start_date, seg.ev.end_date)}`);
                    }
                    bar.addEventListener('click', (e) => {
                        e.stopPropagation();
                        openDetailPopover(seg.ev, bar, e, { pinned: true });
                    });
                    bindHoverPreview(bar, seg.ev);
                    lanesEl.appendChild(bar);
                });

                // Render "+N เพิ่มเติม" indicators if any day exceeded maxVisibleLanes
                const overflowRow = Math.min(laneOccupancy.length, maxVisibleLanes) + 1;
                for (let c = 0; c < 7; c += 1) {
                    if (overflowByCol[c] > 0) {
                        const moreBtn = document.createElement('button');
                        moreBtn.type = 'button';
                        moreBtn.className = 'sena-cal-more-bar';
                        moreBtn.style.gridColumn = `${c + 1} / span 1`;
                        moreBtn.style.gridRow = String(overflowRow);
                        moreBtn.textContent = `+${overflowByCol[c]} เพิ่มเติม`;
                        moreBtn.addEventListener('click', (e) => {
                            e.stopPropagation();
                            selectDay(weekDays[c]);
                        });
                        lanesEl.appendChild(moreBtn);
                    }
                }
                fgEl.appendChild(lanesEl);

                // 2C: Mobile Compact Colored Dots Row (<= 640px)
                const dotsRow = document.createElement('div');
                dotsRow.className = 'sena-cal-week-dots';
                dotsRow.setAttribute('aria-hidden', 'true');
                for (let c = 0; c < 7; c += 1) {
                    const dotCell = document.createElement('div');
                    dotCell.className = 'sena-cal-dot-cell';
                    const colEvents = weekDays[c].isOtherMonth ? [] : dotsByCol[c];
                    colEvents.slice(0, 4).forEach((ev) => {
                        const cat = getCategoryStyle(ev);
                        const dot = document.createElement('span');
                        dot.style.backgroundColor = cat.color;
                        dotCell.appendChild(dot);
                    });
                    dotsRow.appendChild(dotCell);
                }
                fgEl.appendChild(dotsRow);

                weekEl.appendChild(fgEl);
                frag.appendChild(weekEl);
            }

            weeksEl.innerHTML = '';
            weeksEl.appendChild(frag);
        };

        const render = () => {
            if (monthLabelEl) {
                monthLabelEl.textContent = `${THAI_MONTHS[state.month - 1]} ${state.year + 543}`;
            }

            syncTeacherUi();

            const { events, holidays } = getCachedMonth();
            const { firstIso, lastIso } = getMonthRange();

            const eventsInMonth = events.filter((ev) => overlapsRange(ev, firstIso, lastIso));
            const holidaysInMonth = holidays.filter((h) => overlapsRange(h, firstIso, lastIso));

            updateCategoryCounts(eventsInMonth, holidaysInMonth);

            const visibleForGrid = buildVisibleItems(events, holidays);
            const visibleForAgenda = buildVisibleItems(eventsInMonth, holidaysInMonth);

            const isListView = state.view === 'list';
            root.classList.toggle('is-list-view', isListView);
            if (gridWrapEl) gridWrapEl.hidden = isListView;

            root.querySelectorAll('[data-cal-view]').forEach((btn) => {
                const active = btn.getAttribute('data-cal-view') === state.view;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            if (!isListView) {
                renderWeeks(visibleForGrid, holidays);
            }
            renderAgenda(visibleForAgenda);
        };

        const navigateAndRender = async (force = false) => {
            await fetchMonth(currentYm(), force);
            render();
        };

        // Toolbar bindings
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

        // Teacher Unlock / Add Button
        teacherActionBtn?.addEventListener('click', () => {
            if (state.teacherUnlocked) {
                openEditorModal(null);
            } else {
                openAuthModal(null);
            }
        });

        // Teacher Lock Button
        lockTeacherBtn?.addEventListener('click', async () => {
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}action=lock_teacher`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                        Accept: 'application/json'
                    },
                    body: JSON.stringify({ csrf_token: csrfToken })
                });
                const data = await res.json();
                state.teacherUnlocked = Boolean(data.unlocked);
                render();
            } catch (_) {
                state.teacherUnlocked = false;
                render();
            }
        });

        // Submit School Code Auth
        authForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const code = codeInput ? codeInput.value.trim() : '';
            if (!code) {
                setStatus(authStatus, 'กรุณากรอกรหัสสถานศึกษา', 'error');
                return;
            }
            setStatus(authStatus, 'กำลังตรวจสอบรหัสสถานศึกษา...', 'info');
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}action=verify_code`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                        Accept: 'application/json'
                    },
                    body: JSON.stringify({ school_code: code, csrf_token: csrfToken })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    setStatus(authStatus, data.message || 'รหัสสถานศึกษาไม่ถูกต้อง', 'error');
                    return;
                }
                state.teacherUnlocked = true;
                syncTeacherUi();
                const pendingEv = state.pendingEditAfterAuth;
                state.pendingEditAfterAuth = null;
                openEditorModal(pendingEv);
            } catch (_) {
                setStatus(authStatus, 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อตรวจสอบรหัสได้', 'error');
            }
        });

        // Submit Add / Edit Event
        editorForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(editorForm);
            const payload = {
                csrf_token: csrfToken,
                id: Number(fd.get('id') || 0),
                title: String(fd.get('title') || '').trim(),
                category: String(fd.get('category') || 'other'),
                start_date: String(fd.get('start_date') || '').trim(),
                end_date: String(fd.get('end_date') || '').trim(),
                start_time: String(fd.get('start_time') || '').trim(),
                end_time: String(fd.get('end_time') || '').trim(),
                location: String(fd.get('location') || '').trim(),
                description: String(fd.get('description') || '').trim(),
                url: String(fd.get('url') || '').trim()
            };

            if (!payload.title || !payload.start_date) {
                setStatus(editorStatus, 'กรุณากรอกชื่อกิจกรรมและวันที่เริ่มต้น', 'error');
                return;
            }
            if (payload.end_date && payload.end_date < payload.start_date) {
                payload.end_date = payload.start_date;
            }

            setStatus(editorStatus, 'กำลังบันทึกกิจกรรม...', 'info');
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}action=save_event`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                        Accept: 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.need_code) {
                    state.teacherUnlocked = false;
                    syncTeacherUi();
                    openAuthModal(payload.id > 0 ? payload : null);
                    return;
                }
                if (!res.ok || !data.ok) {
                    setStatus(editorStatus, data.message || 'บันทึกกิจกรรมไม่สำเร็จ', 'error');
                    return;
                }

                state.cache.clear();
                const savedStart = parseIsoDate(data.event?.start_date || payload.start_date);
                if (savedStart) {
                    state.year = savedStart.y;
                    state.month = savedStart.m;
                }
                state.selectedDate = null;
                closeModals();
                await navigateAndRender(true);
            } catch (_) {
                setStatus(editorStatus, 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อบันทึกได้', 'error');
            }
        });

        // Edit & Delete from Detail Modal
        detailEditBtn?.addEventListener('click', () => {
            const ev = state.activeDetailEvent;
            if (!ev || ev.is_holiday) return;
            if (!state.teacherUnlocked) {
                openAuthModal(ev);
                return;
            }
            openEditorModal(ev);
        });

        detailDeleteBtn?.addEventListener('click', async () => {
            const ev = state.activeDetailEvent;
            if (!ev || ev.is_holiday || !ev.id) return;
            if (!state.teacherUnlocked) {
                openAuthModal(ev);
                return;
            }
            if (!window.confirm(`ยืนยันลบกิจกรรม "${ev.title}" ออกจากปฏิทิน?`)) {
                return;
            }
            try {
                const sep = apiUrl.includes('?') ? '&' : '?';
                const res = await fetch(`${apiUrl}${sep}action=delete_event`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                        Accept: 'application/json'
                    },
                    body: JSON.stringify({ id: ev.id, csrf_token: csrfToken })
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    window.alert(data.message || 'ไม่สามารถลบกิจกรรมได้');
                    return;
                }
                state.cache.clear();
                closeModals();
                await navigateAndRender(true);
            } catch (_) {
                window.alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อลบกิจกรรมได้');
            }
        });

        // Close Popover, Hover Bridge, & Portaled Modals
        detailPopover?.querySelector('[data-cal-close-popover]')?.addEventListener('click', closePopover);
        detailPopover?.addEventListener('pointerenter', () => {
            cancelHoverTimers();
        });
        detailPopover?.addEventListener('pointerleave', (e) => {
            if (e.pointerType && e.pointerType !== 'mouse') return;
            if (!popoverPinned && isPopoverOpen()) {
                scheduleHoverClose();
            }
        });
        if (hasNativePopover && detailPopover) {
            detailPopover.addEventListener('toggle', (e) => {
                if (e.newState === 'closed') {
                    lastDismissed = { anchor: activeAnchorEl, at: performance.now(), wasPinned: popoverPinned };
                    clearActiveAnchor();
                }
            });
        } else if (detailPopover) {
            document.addEventListener('click', (e) => {
                if (!isPopoverOpen()) return;
                if (detailPopover.contains(e.target) || activeAnchorEl?.contains(e.target)) return;
                closePopover();
            });
        }

        window.addEventListener('scroll', scheduleReposition, { passive: true, capture: true });
        window.addEventListener('resize', scheduleReposition, { passive: true });

        [authModal, editorModal].forEach((m) => {
            m?.querySelectorAll('[data-cal-close-modal]').forEach((el) => {
                el.addEventListener('click', closeModals);
            });
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModals();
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
