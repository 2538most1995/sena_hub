// =====================================================
// Main JavaScript - เว็บประชาสัมพันธ์ สกร.อำเภอเสนา
// =====================================================

document.addEventListener('DOMContentLoaded', function() {
    window.lucide?.createIcons();
    initNavbar();
    initHeroSlider();
    document.querySelectorAll('[data-facebook-image]').forEach(image => {
        const markFallback = () => {
            image.hidden = true;
            image.closest('.card-image, .home-news-image, .hn-image')?.classList.add('is-fallback');
        };
        image.addEventListener('error', markFallback);
        if (image.complete && !image.naturalWidth) markFallback();
    });
    initScrollAnimations();
    initCounters();
    initBackToTop();
    initSiteTools();
    initNavbarSearch();
    initAccessibleTicker();
    initSupportWidget();
    initMobileMenu();
    initDropdownMenus();
    initPopulationFilters();
    initImageLightbox();
    initFirstVisitPopup();
    initShareActions();
    initHomepageMediaEmbeds();
    initCookieBanner();
    initSatisfactionWidget();
    initHomeAgencyBlocks();
    initSidebarSubdistrictWidgets();
    initDocCoverFallbacks();
    initSidebarQuickLinksFold();

    const refreshUrl = document.body.dataset.facebookRefresh;
    if (refreshUrl) {
        fetch(refreshUrl, {
            method: 'POST',
            credentials: 'omit',
            keepalive: true,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).catch(() => {});
    }
});

// ─── Navbar scroll effect ───
function initNavbar() {
    const navbar = document.querySelector('.navbar');
    if (!navbar) return;
    
    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
}

// ─── Site Tools / Accessibility Settings ───
function initSiteTools() {
    const settingsToggle = document.getElementById('siteSettingsToggle');
    const settingsPanel = document.getElementById('siteSettingsPanel');
    const settingsWrap = settingsToggle ? settingsToggle.closest('.site-settings-wrap') : null;
    const root = document.documentElement;
    const storagePrefix = 'sena-navbar-settings:';
    const fontScaleKey = 'readingScale';
    const minScale = 0.9;
    const maxScale = 1.25;
    const step = 0.1;

    if (!settingsToggle || !settingsPanel || !settingsWrap) return;

    const setPanelOpen = (open) => {
        if (!settingsToggle || !settingsPanel) return;
        settingsPanel.classList.toggle('open', open);
        settingsPanel.setAttribute('aria-hidden', open ? 'false' : 'true');
        settingsToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        settingsPanel.inert = !open;
    };

    const getSaved = (key, fallback) => {
        try {
            return localStorage.getItem(storagePrefix + key) || fallback;
        } catch (error) {
            return fallback;
        }
    };

    const saveValue = (key, value) => {
        try {
            localStorage.setItem(storagePrefix + key, String(value));
        } catch (error) {}
    };

    const applyFontScale = (scale) => {
        const normalized = Math.max(minScale, Math.min(maxScale, Number(scale) || 1));
        root.style.setProperty('--site-font-scale', normalized.toFixed(2));
        saveValue(fontScaleKey, normalized.toFixed(2));
    };

    const applyTheme = (mode) => {
        const normalized = ['normal', 'bw', 'yellow'].includes(mode) ? mode : 'normal';
        root.classList.remove('site-theme-bw', 'site-theme-yellow');
        document.body.classList.remove('site-theme-bw', 'site-theme-yellow');
        if (normalized !== 'normal') {
            root.classList.add(`site-theme-${normalized}`);
            document.body.classList.add(`site-theme-${normalized}`);
        }

        document.querySelectorAll('[data-theme-mode]').forEach((button) => {
            const active = button.dataset.themeMode === normalized;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        saveValue('theme', normalized);
    };

    applyFontScale(getSaved(fontScaleKey, '1'));
    applyTheme(getSaved('theme', 'normal'));
    setPanelOpen(false);

    settingsToggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setPanelOpen(!settingsPanel.classList.contains('open'));
    });

    settingsPanel.addEventListener('click', (event) => {
        event.stopPropagation();
    });

    document.querySelectorAll('[data-font-action]').forEach((button) => {
        button.addEventListener('click', () => {
            const current = parseFloat(getComputedStyle(root).getPropertyValue('--site-font-scale')) || 1;
            if (button.dataset.fontAction === 'decrease') {
                applyFontScale(current - step);
            } else if (button.dataset.fontAction === 'increase') {
                applyFontScale(current + step);
            } else {
                applyFontScale(1);
            }
        });
    });

    document.querySelectorAll('[data-theme-mode]').forEach((button) => {
        button.addEventListener('click', () => applyTheme(button.dataset.themeMode));
    });

    document.addEventListener('click', (event) => {
        if (!settingsWrap.contains(event.target)) {
            setPanelOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && settingsPanel.classList.contains('open')) {
            setPanelOpen(false);
            settingsToggle.focus();
        }
    });
}

// ─── Hero Slider ───
function initHeroSlider() {
    const banner = document.querySelector('.home-banner');
    if (!banner) return;

    const slider = banner.querySelector('.hero-slider');
    const slides = Array.from(slider.querySelectorAll('.hero-slide'));
    if (slides.length < 2) return;

    const playback = banner.querySelector('.hero-playback');
    const count = banner.querySelector('[data-slide-count]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const isSmartCanvas = Boolean(document.querySelector('[data-smart-canvas-region]') || (window.frameElement && window.frameElement.id === 'sb-preview'));
    const duration = Number(slider.dataset.slideDuration) * 1000 || 5000;
    let current = 0;
    let timer;
    let hovering = false;
    let playing = Boolean(playback) && !reducedMotion.matches && !isSmartCanvas;

    const move = step => {
        current = (current + step + slides.length) % slides.length;
        slides.forEach((slide, index) => {
            const active = index === current;
            slide.classList.toggle('active', active);
            slide.setAttribute('aria-hidden', String(!active));
            slide.inert = !active;
        });
        count.textContent = `${current + 1} / ${slides.length}`;
    };

    const updatePlayback = () => {
        playback?.setAttribute('aria-pressed', String(playing));
        clearInterval(timer);
        if (playing && !hovering && !document.hidden) {
            timer = setInterval(() => move(1), duration);
        }
    };

    const manualMove = step => {
        move(step);
        updatePlayback();
    };
    banner.querySelector('.hero-arrow-prev').addEventListener('click', () => manualMove(-1));
    banner.querySelector('.hero-arrow-next').addEventListener('click', () => manualMove(1));
    playback?.addEventListener('click', () => {
        playing = !playing;
        updatePlayback();
    });
    banner.addEventListener('mouseenter', () => { hovering = true; updatePlayback(); });
    banner.addEventListener('mouseleave', () => { hovering = false; updatePlayback(); });
    slider.addEventListener('focusin', () => { playing = false; updatePlayback(); });
    document.addEventListener('visibilitychange', updatePlayback);
    reducedMotion.addEventListener('change', event => {
        if (event.matches) { playing = false; updatePlayback(); }
    });
    updatePlayback();
}

// ─── Responsive media embeds ───
function initHomepageMediaEmbeds() {
    const cards = document.querySelectorAll('.homepage-embed-card, .cms-video-item');
    if (!cards.length) return;

    cards.forEach((card) => {
        const frame = card.querySelector('.homepage-embed-box, .cms-video-frame');
        const iframe = card.querySelector('iframe');
        if (!frame || !iframe) return;

        const src = String(iframe.getAttribute('src') || '').toLowerCase();
        const title = String(iframe.getAttribute('title') || card.textContent || '').toLowerCase();
        const width = parseFloat(iframe.getAttribute('width') || '0');
        const height = parseFloat(iframe.getAttribute('height') || '0');
        const styles = window.getComputedStyle(card);
        const layoutHeight = parseFloat(styles.getPropertyValue('--item-height') || styles.getPropertyValue('--cms-video-height') || '0');
        const renderedWidth = card.getBoundingClientRect().width || 0;
        const looksTall = (width > 0 && height > width * 1.18)
            || (layoutHeight > 0 && renderedWidth > 0 && layoutHeight > renderedWidth * 1.12);
        const isDrive = src.includes('drive.google.com');
        const isVertical = !isDrive && (src.includes('/shorts/')
            || src.includes('youtube.com/shorts')
            || src.includes('tiktok.com')
            || title.includes('short')
            || looksTall);

        card.classList.toggle('is-vertical-video', isVertical);
        frame.classList.toggle('is-vertical-video', isVertical);
        card.classList.toggle('is-drive-preview', isDrive);
        frame.classList.toggle('is-drive-preview', isDrive);
        frame.classList.add('is-responsive-media');
    });
}

// ─── Scroll Animations (Progressive Enhancement, Reduced-Motion Safe) ───
function initScrollAnimations() {
    const elements = Array.from(document.querySelectorAll('.fade-in, .fade-in-left, .fade-in-right'));
    if (elements.length === 0) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || typeof IntersectionObserver !== 'function') {
        elements.forEach((el) => el.classList.add('visible'));
        return;
    }

    const vh = window.innerHeight || document.documentElement.clientHeight || 800;
    const candidates = [];

    elements.forEach((el) => {
        const rect = el.getBoundingClientRect();
        // Never hide above-the-fold content or tall blocks (>1.25x viewport) that fail threshold checks.
        const inOrAboveViewport = rect.top < vh * 0.96;
        const tooTall = rect.height > vh * 1.25;
        if (inOrAboveViewport || tooTall) {
            el.classList.add('visible');
        } else {
            el.classList.add('is-scroll-reveal');
            candidates.push(el);
        }
    });

    if (candidates.length === 0) return;
    document.documentElement.classList.add('js-reveal-ready');

    const observer = new IntersectionObserver((entries) => {
        let batchIndex = 0;
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                const delay = Math.min(batchIndex, 4) * 45;
                batchIndex += 1;
                window.setTimeout(() => {
                    entry.target.classList.add('visible');
                }, delay);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.01, rootMargin: '0px 0px 80px 0px' });

    candidates.forEach((el) => observer.observe(el));
}

// ─── Animated Counters ───
function initCounters() {
    const counters = document.querySelectorAll('.stat-number[data-count]');
    if (counters.length === 0) return;
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });
    
    counters.forEach(counter => observer.observe(counter));
}

function animateCounter(element) {
    const rawTarget = String(element.getAttribute('data-count') || '').replace(/,/g, '').trim();
    const target = Number(rawTarget);
    if (!Number.isFinite(target)) return;

    const normalizedTarget = Math.max(0, Math.round(target));
    if (normalizedTarget === 0) {
        element.textContent = '0';
        return;
    }

    const duration = 1400;
    const step = Math.max(1, Math.ceil(normalizedTarget / (duration / 16)));
    let current = 0;
    
    function update() {
        current += step;
        if (current >= normalizedTarget) {
            element.textContent = normalizedTarget.toLocaleString();
            return;
        }
        element.textContent = current.toLocaleString();
        requestAnimationFrame(update);
    }
    
    update();
}

// ─── Back to Top ───
function initBackToTop() {
    const btn = document.querySelector('.back-to-top');
    if (!btn) return;
    
    window.addEventListener('scroll', () => {
        if (window.scrollY > 400) {
            btn.classList.add('visible');
        } else {
            btn.classList.remove('visible');
        }
    });
    
    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ─── Floating Support Widget ───
function initSupportWidget() {
    const widget = document.getElementById('supportWidget');
    const trigger = document.getElementById('supportWidgetTrigger');
    const mobileFab = document.getElementById('supportWidgetMobileFab');
    const panel = document.getElementById('supportWidgetPanel');
    const closeButton = document.getElementById('supportWidgetClose');
    const form = document.getElementById('supportWidgetForm');
    const feedback = document.getElementById('supportWidgetFeedback');
    const submitButton = document.getElementById('supportWidgetSubmit');

    if (!widget || !trigger || !panel || !form || !submitButton) return;

    const endpoint = String(widget.dataset.endpoint || '').trim();
    const pageUrlInput = form.querySelector('input[name="page_url"]');
    const triggerText = trigger.querySelector('.support-widget-trigger-text');
    const triggerIcon = trigger.querySelector('.support-widget-trigger-icon');
    const triggerRing = trigger.querySelector('.support-widget-trigger-ring');

    if (pageUrlInput && !pageUrlInput.value) {
        pageUrlInput.value = window.location.href;
    }

    const setFeedback = (message, type) => {
        if (!feedback) return;
        feedback.hidden = !message;
        feedback.textContent = message || '';
        feedback.className = 'support-widget-feedback';
        if (type) {
            feedback.classList.add(type);
        }
    };

    const getViewportMetrics = () => {
        const viewport = window.visualViewport;
        const fallbackWidth = document.documentElement?.clientWidth || window.innerWidth || 0;
        const fallbackHeight = window.innerHeight || document.documentElement?.clientHeight || 0;

        if (viewport && viewport.width && viewport.height) {
            return {
                width: Math.max(0, Math.round(viewport.width)),
                height: Math.max(0, Math.round(viewport.height)),
                left: Math.max(0, Math.round(viewport.offsetLeft || 0)),
                top: Math.max(0, Math.round(viewport.offsetTop || 0)),
            };
        }

        return {
            width: Math.max(0, Math.round(fallbackWidth)),
            height: Math.max(0, Math.round(fallbackHeight)),
            left: 0,
            top: 0,
        };
    };

    const syncSupportWidgetLayout = () => {
        if (widget.parentElement !== document.body) {
            document.body.appendChild(widget);
        }

        if (mobileFab && mobileFab.parentElement !== document.body) {
            document.body.appendChild(mobileFab);
        }

        const viewport = getViewportMetrics();
        const isMobileViewport = viewport.width > 0 && viewport.width <= 768;
        const mobileFabSize = 46;
        const mobileFabGap = 14;
        const mobileFabLeft = Math.max(mobileFabGap, viewport.left + viewport.width - mobileFabSize - mobileFabGap);
        const mobileFabTop = Math.max(mobileFabGap, viewport.top + viewport.height - mobileFabSize - mobileFabGap);

        [
            ['position', 'fixed'],
            ['left', 'auto'],
            ['top', 'auto'],
            ['right', isMobileViewport ? 'max(14px, calc(env(safe-area-inset-right) + 14px))' : '16px'],
            ['bottom', isMobileViewport ? 'max(14px, calc(env(safe-area-inset-bottom) + 14px))' : '72px'],
            ['display', 'block'],
            ['width', 'auto'],
            ['height', 'auto'],
            ['overflow', 'visible'],
            ['opacity', '1'],
            ['pointer-events', 'none'],
            ['z-index', '2147483000'],
        ].forEach(([property, value]) => {
            widget.style.setProperty(property, value, 'important');
        });

        [
            ['display', 'inline-flex'],
            ['position', 'relative'],
            ['align-items', 'center'],
            ['justify-content', 'center'],
            ['gap', isMobileViewport ? '0' : '8px'],
            ['min-height', isMobileViewport ? '46px' : '46px'],
            ['width', isMobileViewport ? '46px' : 'auto'],
            ['height', isMobileViewport ? '46px' : 'auto'],
            ['min-width', isMobileViewport ? '46px' : '0'],
            ['padding', isMobileViewport ? '0' : '7px 14px 7px 8px'],
            ['border', '0'],
            ['border-radius', '999px'],
            ['background', 'linear-gradient(135deg, #0b3d2e 0%, #14532d 48%, #1f6b45 100%)'],
            ['color', '#ffffff'],
            ['box-shadow', isMobileViewport ? '0 8px 20px rgba(11, 61, 46, 0.28)' : '0 8px 22px rgba(11, 61, 46, 0.24)'],
            ['cursor', 'pointer'],
            ['opacity', '1'],
            ['pointer-events', 'auto'],
            ['touch-action', 'manipulation'],
            ['z-index', '2147483001'],
        ].forEach(([property, value]) => {
            trigger.style.setProperty(property, isMobileViewport ? (property === 'display' ? 'none' : value) : value, 'important');
        });

        trigger.hidden = false;

        if (triggerText) {
            triggerText.style.setProperty('display', isMobileViewport ? 'none' : 'flex', 'important');
        }

        if (triggerRing) {
            triggerRing.style.setProperty('display', 'none', 'important');
        }

        if (triggerIcon) {
            [
                ['width', isMobileViewport ? '46px' : '32px'],
                ['height', isMobileViewport ? '46px' : '32px'],
                ['border-radius', '50%'],
                ['display', 'inline-flex'],
                ['align-items', 'center'],
                ['justify-content', 'center'],
                ['background', isMobileViewport ? 'transparent' : 'rgba(255,255,255,0.16)'],
                ['backdrop-filter', isMobileViewport ? 'none' : 'blur(8px)'],
                ['flex-shrink', '0'],
            ].forEach(([property, value]) => {
                triggerIcon.style.setProperty(property, value, 'important');
            });
        }

        if (mobileFab) {
            [
                ['display', isMobileViewport ? 'inline-flex' : 'none'],
                ['position', 'fixed'],
                ['left', `${mobileFabLeft}px`],
                ['top', `${mobileFabTop}px`],
                ['right', 'auto'],
                ['bottom', 'auto'],
                ['width', '46px'],
                ['height', '46px'],
                ['min-width', '46px'],
                ['min-height', '46px'],
                ['border', '0'],
                ['border-radius', '999px'],
                ['padding', '0'],
                ['background', 'linear-gradient(135deg, #0b6b3a 0%, #0f7a42 55%, #167f49 100%)'],
                ['color', '#ffffff'],
                ['box-shadow', '0 8px 20px rgba(11, 107, 58, 0.28)'],
                ['align-items', 'center'],
                ['justify-content', 'center'],
                ['opacity', isMobileViewport ? '1' : '0'],
                ['pointer-events', isMobileViewport ? 'auto' : 'none'],
                ['cursor', 'pointer'],
                ['transform', 'translate3d(0,0,0)'],
                ['z-index', '2147483646'],
            ].forEach(([property, value]) => {
                mobileFab.style.setProperty(property, value, 'important');
            });
        }

        widget.style.zIndex = '2147483000';
        if (isMobileViewport) {
            panel.style.setProperty('inset', 'auto', 'important');
            panel.style.setProperty('left', `${viewport.left}px`, 'important');
            panel.style.setProperty('top', `${viewport.top}px`, 'important');
            panel.style.setProperty('width', `${viewport.width}px`, 'important');
            panel.style.setProperty('height', `${viewport.height}px`, 'important');
        } else {
            panel.style.setProperty('inset', '0', 'important');
            panel.style.setProperty('left', 'auto', 'important');
            panel.style.setProperty('top', 'auto', 'important');
            panel.style.setProperty('width', 'auto', 'important');
            panel.style.setProperty('height', 'auto', 'important');
        }
        panel.style.zIndex = '2147483647';
    };

    const openPanel = () => {
        panel.classList.add('open');
        panel.setAttribute('aria-hidden', 'false');
        document.body.classList.add('support-widget-open');
        trigger.setAttribute('aria-expanded', 'true');
        if (mobileFab) {
            mobileFab.setAttribute('aria-expanded', 'true');
        }
        window.setTimeout(() => {
            const firstInput = form.querySelector('input[name="name"]');
            if (firstInput) {
                firstInput.focus();
            }
        }, 120);
    };

    const closePanel = () => {
        panel.classList.remove('open');
        panel.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('support-widget-open');
        trigger.setAttribute('aria-expanded', 'false');
        if (mobileFab) {
            mobileFab.setAttribute('aria-expanded', 'false');
        }
    };

    const handleTriggerActivate = (event) => {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        openPanel();
    };

    trigger.addEventListener('click', handleTriggerActivate);
    trigger.addEventListener('touchend', handleTriggerActivate, { passive: false });
    if (mobileFab && !mobileFab.dataset.mainBound) {
        mobileFab.addEventListener('click', handleTriggerActivate);
        mobileFab.addEventListener('touchend', handleTriggerActivate, { passive: false });
        mobileFab.dataset.mainBound = '1';
    }

    syncSupportWidgetLayout();
    window.requestAnimationFrame(syncSupportWidgetLayout);
    window.setTimeout(syncSupportWidgetLayout, 150);
    window.setTimeout(syncSupportWidgetLayout, 500);
    window.addEventListener('resize', syncSupportWidgetLayout);
    window.addEventListener('orientationchange', syncSupportWidgetLayout);
    window.addEventListener('pageshow', syncSupportWidgetLayout);
    window.addEventListener('load', syncSupportWidgetLayout);
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncSupportWidgetLayout);
    }

    if (closeButton) {
        closeButton.addEventListener('click', closePanel);
    }

    panel.addEventListener('click', (event) => {
        if (event.target.matches('[data-support-close="true"]')) {
            closePanel();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.classList.contains('open')) {
            closePanel();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        setFeedback('', '');

        const formData = new FormData(form);
        const name = String(formData.get('name') || '').trim();
        const subject = String(formData.get('subject') || '').trim();
        const message = String(formData.get('message') || '').trim();

        if (!name || !subject || !message) {
            setFeedback('กรุณากรอกชื่อ หัวข้อ และรายละเอียดให้ครบก่อนส่ง', 'error');
            return;
        }

        if (!endpoint) {
            setFeedback('ไม่พบปลายทางสำหรับส่งข้อมูล กรุณาติดต่อผู้ดูแลระบบ', 'error');
            return;
        }

        submitButton.disabled = true;
        submitButton.classList.add('is-loading');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'ไม่สามารถส่งข้อความได้ในขณะนี้');
            }

            form.reset();
            const defaultType = form.querySelector('input[name="contact_type"][value="admin"]');
            if (defaultType) {
                defaultType.checked = true;
            }
            if (pageUrlInput) {
                pageUrlInput.value = window.location.href;
            }
            setFeedback(data.message || 'ส่งข้อความเรียบร้อยแล้ว', 'success');
            if (data.tracking_code && feedback) {
                const code = document.createElement('p');
                code.textContent = 'เก็บรหัสติดตามคำร้อง ' + data.tracking_code;
                const link = document.createElement('a');
                link.href = widget.dataset.trackingUrl;
                link.textContent = 'ติดตามสถานะ';
                feedback.append(code, link);
            }
        } catch (error) {
            setFeedback(error.message || 'เกิดข้อผิดพลาดในการส่งข้อมูล', 'error');
        } finally {
            submitButton.disabled = false;
            submitButton.classList.remove('is-loading');
        }
    });
}

// ─── Mobile Menu ───
function initMobileMenu() {
    const toggle = document.querySelector('.nav-toggle');
    const menu = document.getElementById('navMobileMenu');
    const closeBtn = document.getElementById('navMobileClose');
    if (!toggle || !menu) return;

    const setOpen = open => {
        menu.classList.toggle('open', open);
        toggle.classList.toggle('active', open);
        document.body.classList.toggle('mobile-nav-open', open);
        menu.setAttribute('aria-hidden', String(!open));
        toggle.setAttribute('aria-expanded', String(open));
        menu.inert = !open;
        if (open) {
            menu.scrollTop = 0;
        }
    };
    setOpen(false);
    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(!menu.classList.contains('open'));
    });
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            setOpen(false);
            toggle.focus();
        });
    }
    menu.addEventListener('click', event => {
        if (event.target.closest('a')) setOpen(false);
    });
    document.getElementById('siteSettingsToggle')?.addEventListener('click', () => setOpen(false));
    window.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.classList.contains('open')) {
            event.preventDefault();
            setOpen(false);
            toggle.focus();
        }
    });
}

// ─── Navbar Site-Wide Search Popover ───
function initNavbarSearch() {
    const toggle = document.getElementById('navSearchToggle');
    const panel = document.getElementById('navSearchPanel');
    const input = document.getElementById('navSearchInput');
    const wrap = toggle ? toggle.closest('.nav-search-wrap') : null;
    if (!toggle || !panel || !wrap) return;

    const setOpen = (open) => {
        panel.classList.toggle('open', open);
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        panel.inert = !open;
        if (open && input) {
            window.requestAnimationFrame(() => input.focus());
        }
    };

    setOpen(false);
    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(!panel.classList.contains('open'));
    });
    panel.addEventListener('click', (event) => event.stopPropagation());
    document.addEventListener('click', (event) => {
        if (!wrap.contains(event.target)) setOpen(false);
    });
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.classList.contains('open')) {
            setOpen(false);
            toggle.focus();
        }
    });
}

// ─── Accessible Smooth News Ticker (rAF + Pause/Play + Hover pause) ───
function initAccessibleTicker() {
    const isSmartCanvas = Boolean(document.querySelector('[data-smart-canvas-region]') || (window.frameElement && window.frameElement.id === 'sb-preview'));
    if (isSmartCanvas) return;
    document.querySelectorAll('[data-sena-ticker]').forEach((ticker) => {
        const track = ticker.querySelector('.sena-ticker-track');
        const firstGroup = ticker.querySelector('.sena-ticker-group');
        const btn = ticker.querySelector('[data-ticker-toggle]');
        if (!track || !firstGroup) return;

        const reducedMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
        let pos = 0;
        let lastTime = 0;
        let manualPaused = Boolean(reducedMotion.matches);
        let hovering = false;
        let focused = false;
        const speedPxPerSec = 52;

        const syncPauseUi = () => {
            ticker.classList.toggle('is-paused', manualPaused);
            if (btn) {
                btn.setAttribute('aria-pressed', manualPaused ? 'true' : 'false');
                btn.setAttribute('aria-label', manualPaused ? 'เล่นข่าวแถบเลื่อน' : 'หยุดการเลื่อนข่าว');
            }
        };
        syncPauseUi();

        if (typeof reducedMotion.addEventListener === 'function') {
            reducedMotion.addEventListener('change', (ev) => {
                manualPaused = Boolean(ev.matches);
                syncPauseUi();
            });
        }

        const step = (ts) => {
            if (!lastTime) lastTime = ts;
            const dt = Math.min(60, ts - lastTime);
            lastTime = ts;

            const loopWidth = firstGroup.offsetWidth + 28;
            if (!manualPaused && !hovering && !focused && !document.hidden && loopWidth > 40) {
                pos += (dt / 1000) * speedPxPerSec;
                if (pos >= loopWidth) {
                    pos -= loopWidth;
                }
                track.style.transform = `translate3d(${-pos.toFixed(2)}px, 0, 0)`;
            }
            window.requestAnimationFrame(step);
        };

        ticker.addEventListener('mouseenter', () => { hovering = true; });
        ticker.addEventListener('mouseleave', () => { hovering = false; });
        ticker.addEventListener('focusin', () => { focused = true; });
        ticker.addEventListener('focusout', (event) => {
            if (!ticker.contains(event.relatedTarget)) {
                focused = false;
            }
        });

        if (btn) {
            btn.addEventListener('click', () => {
                manualPaused = !manualPaused;
                syncPauseUi();
            });
        }

        window.requestAnimationFrame(step);
    });
}

// ─── PDPA Cookie Consent Banner ───
function initCookieBanner() {
    const banner = document.getElementById('senaCookieBanner');
    if (!banner) return;
    const key = 'sena-cookie-consent-v1';
    try {
        if (localStorage.getItem(key)) {
            banner.hidden = true;
            return;
        }
    } catch (e) {}

    const revealBanner = () => {
        try {
            if (localStorage.getItem(key)) return;
        } catch (e) {}
        banner.hidden = false;
    };

    const popup = document.getElementById('firstVisitPopup');
    if (window.__senaPopupPending || (popup && popup.classList.contains('open'))) {
        banner.hidden = true;
        window.addEventListener('sena:popup-closed', revealBanner, { once: true });
    } else {
        revealBanner();
    }

    banner.querySelectorAll('[data-cookie-choice]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const choice = btn.dataset.cookieChoice || 'necessary';
            try {
                localStorage.setItem(key, JSON.stringify({ choice, at: Date.now() }));
            } catch (e) {}
            banner.hidden = true;
        });
    });
}

// ─── E-Satisfaction Widget ───
function initSatisfactionWidget() {
    const widget = document.getElementById('senaSatisfaction');
    if (!widget) return;
    const endpoint = widget.dataset.endpoint || '';
    const csrf = widget.dataset.csrf || '';
    const feedback = widget.querySelector('[data-sat-feedback]');
    const summary = widget.querySelector('[data-sat-summary]');
    const buttons = widget.querySelectorAll('[data-sat-rating]');
    if (!endpoint || !buttons.length) return;

    const votedKey = 'sena-satisfaction-voted-day';
    const todayKey = new Date().toISOString().slice(0, 10);
    const markVoted = (rating) => {
        buttons.forEach((b) => {
            const match = Number(b.dataset.satRating) === Number(rating);
            b.classList.toggle('is-selected', match);
            b.disabled = true;
        });
    };

    try {
        const saved = JSON.parse(localStorage.getItem(votedKey) || 'null');
        if (saved && saved.day === todayKey && saved.rating) {
            markVoted(saved.rating);
            if (feedback) {
                feedback.hidden = false;
                feedback.textContent = 'ขอบคุณสำหรับการประเมินความพึงพอใจในวันนี้ครับ';
            }
            return;
        }
    } catch (e) {}

    buttons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const rating = Number(btn.dataset.satRating || 0);
            if (rating < 1 || rating > 5) return;
            buttons.forEach((b) => { b.disabled = true; });
            if (feedback) {
                feedback.hidden = false;
                feedback.textContent = 'กำลังบันทึกผลการประเมิน...';
            }
            try {
                const body = new FormData();
                body.set('csrf_token', csrf);
                body.set('rating', String(rating));
                const res = await fetch(endpoint, {
                    method: 'POST',
                    body,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'ไม่สามารถบันทึกผลได้');
                }
                markVoted(rating);
                try {
                    localStorage.setItem(votedKey, JSON.stringify({ day: todayKey, rating }));
                } catch (e) {}
                if (feedback) {
                    feedback.hidden = false;
                    feedback.textContent = data.message || 'ขอบคุณสำหรับการประเมินความพึงพอใจครับ';
                }
                if (summary && data.total) {
                    summary.textContent = `คะแนนเฉลี่ย ${Number(data.average).toFixed(2)} / 5.00 (${Number(data.total).toLocaleString()} ผู้ประเมิน)`;
                }
            } catch (err) {
                buttons.forEach((b) => { b.disabled = false; });
                if (feedback) {
                    feedback.hidden = false;
                    feedback.textContent = err.message || 'เกิดข้อผิดพลาด กรุณาลองอีกครั้ง';
                }
            }
        });
    });
}

// ─── Monthly Reports Filter & Responsive Media Preview Modal ───
function initHomeAgencyBlocks() {
    // 1. Monthly Report Media Type Filter Pills
    document.querySelectorAll('[data-mrep-filters]').forEach((bar) => {
        const section = bar.closest('.home-monthly-reports') || document;
        const grid = section.querySelector('[data-mrep-grid]');
        if (!grid) return;
        const cards = Array.from(grid.querySelectorAll('[data-mrep-type]'));
        const pills = Array.from(bar.querySelectorAll('[data-mrep-filter]'));

        pills.forEach((pill) => {
            pill.addEventListener('click', () => {
                const target = pill.dataset.mrepFilter || 'all';
                pills.forEach((p) => {
                    const active = p === pill;
                    p.classList.toggle('is-active', active);
                    p.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                cards.forEach((card) => {
                    const show = target === 'all' || card.dataset.mrepType === target;
                    card.hidden = !show;
                });
            });
        });
    });

    // 1b. Unified Procurement / Manuals / Policy / Laws / HR / Orders Search + Tabs + Pagination
    document.querySelectorAll('[data-proc-tabs]').forEach((bar) => {
        const section = bar.closest('.home-procurement') || document;
        const list = section.querySelector('[data-proc-list]');
        const emptyBox = section.querySelector('[data-proc-empty]');
        const emptyTitle = section.querySelector('[data-proc-empty-title]');
        const searchInput = section.querySelector('[data-proc-search]');
        const clearBtn = section.querySelector('[data-proc-clear]');
        const statusEl = section.querySelector('[data-proc-status]');
        const moreBar = section.querySelector('[data-proc-more-bar]');
        const moreBtn = section.querySelector('[data-proc-more]');
        const moreLabel = section.querySelector('[data-proc-more-label]');
        if (!list) return;

        const rows = Array.from(list.querySelectorAll('[data-proc-bucket]'));
        const catalogScript = section.querySelector('script[data-proc-catalog]');
        let catalogItems = null;
        if (catalogScript) {
            try {
                const parsed = JSON.parse(catalogScript.textContent || '[]');
                if (Array.isArray(parsed)) {
                    catalogItems = parsed;
                }
            } catch (e) {
                catalogItems = null;
            }
        }
        const tabs = Array.from(bar.querySelectorAll('[data-proc-tab]'));
        const basePageSize = Math.max(4, parseInt(bar.dataset.procPageSize || '8', 10) || 8);
        let activeTab = (tabs.find((t) => t.classList.contains('is-active'))?.dataset.procTab) || 'all';
        let visibleLimit = basePageSize;

        const svgNS = 'http://www.w3.org/2000/svg';
        const makeSvg = (size, shapes) => {
            const svg = document.createElementNS(svgNS, 'svg');
            svg.setAttribute('width', String(size));
            svg.setAttribute('height', String(size));
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            svg.setAttribute('aria-hidden', 'true');
            shapes.forEach(([tag, attrs]) => {
                const node = document.createElementNS(svgNS, tag);
                Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
                svg.appendChild(node);
            });
            return svg;
        };

        const buildProcCard = (item) => {
            const article = document.createElement('article');
            article.className = 'proc-item';
            article.dataset.procBucket = item.bk || '';

            const body = document.createElement('div');
            body.className = 'proc-item-body';

            const ext = item.ex || 'PDF';
            if (item.ct) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'doc-cover-thumb';
                btn.dataset.mediaPreview = '';
                btn.dataset.mediaMode = 'image';
                btn.dataset.mediaTitle = item.t || '';
                btn.dataset.mediaEmbed = item.cl || item.ct;
                btn.dataset.mediaDocEmbed = item.p || '';
                btn.dataset.mediaOpen = item.u || '';
                btn.dataset.mediaLabel = `ภาพปกเอกสาร · ${item.bl || ''}`;
                btn.title = 'คลิกดูภาพปกขนาดใหญ่';
                btn.setAttribute('aria-label', `ดูภาพปก: ${item.t || ''}`);

                const img = document.createElement('img');
                img.src = item.ct;
                img.width = 56;
                img.height = 74;
                img.alt = '';
                img.loading = 'lazy';
                img.decoding = 'async';
                img.referrerPolicy = 'no-referrer';
                img.dataset.docCoverImg = '';
                btn.appendChild(img);

                const fb = document.createElement('span');
                fb.className = 'doc-cover-fallback';
                fb.setAttribute('aria-hidden', 'true');
                fb.textContent = ext;
                btn.appendChild(fb);

                const badge = document.createElement('span');
                badge.className = 'doc-cover-badge';
                badge.setAttribute('aria-hidden', 'true');
                badge.textContent = ext;
                btn.appendChild(badge);

                const zoom = document.createElement('span');
                zoom.className = 'doc-cover-zoom';
                zoom.setAttribute('aria-hidden', 'true');
                zoom.appendChild(makeSvg(13, [
                    ['circle', { cx: '11', cy: '11', r: '8' }],
                    ['line', { x1: '21', y1: '21', x2: '16.65', y2: '16.65' }],
                    ['line', { x1: '11', y1: '8', x2: '11', y2: '14' }],
                    ['line', { x1: '8', y1: '11', x2: '14', y2: '11' }],
                ]));
                btn.appendChild(zoom);
                body.appendChild(btn);
            } else if (item.p) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'doc-cover-thumb is-fallback';
                btn.dataset.mediaPreview = '';
                btn.dataset.mediaMode = 'doc';
                btn.dataset.mediaTitle = item.t || '';
                btn.dataset.mediaEmbed = item.p;
                btn.dataset.mediaOpen = item.u || '';
                btn.dataset.mediaLabel = `${item.bl || ''} (${ext})`;
                btn.title = 'คลิกเปิดอ่านเอกสาร';
                btn.setAttribute('aria-label', `เปิดอ่าน: ${item.t || ''}`);
                const fb = document.createElement('span');
                fb.className = 'doc-cover-fallback';
                fb.setAttribute('aria-hidden', 'true');
                fb.textContent = ext;
                btn.appendChild(fb);
                body.appendChild(btn);
            } else {
                const box = document.createElement('span');
                box.className = 'doc-cover-thumb is-fallback is-static';
                box.setAttribute('aria-hidden', 'true');
                const fb = document.createElement('span');
                fb.className = 'doc-cover-fallback';
                fb.textContent = ext;
                box.appendChild(fb);
                body.appendChild(box);
            }

            const main = document.createElement('div');
            main.className = 'proc-item-main';
            const meta = document.createElement('div');
            meta.className = 'proc-item-meta';

            const badgeEl = document.createElement('span');
            badgeEl.className = `proc-badge tone-${item.bt || 'slate'}`;
            badgeEl.textContent = item.bl || '';
            meta.appendChild(badgeEl);

            if (item.pd) {
                const time = document.createElement('time');
                time.dateTime = item.pd;
                time.appendChild(makeSvg(13, [
                    ['rect', { width: '18', height: '18', x: '3', y: '4', rx: '2' }],
                    ['path', { d: 'M16 2v4M8 2v4M3 10h18' }],
                ]));
                time.appendChild(document.createTextNode(` ${item.pl || item.pd}`));
                meta.appendChild(time);
            }
            if (item.fm) {
                const sp = document.createElement('span');
                sp.className = 'proc-ref';
                sp.textContent = item.fm;
                meta.appendChild(sp);
            }
            if (item.rf) {
                const sp = document.createElement('span');
                sp.className = 'proc-ref';
                sp.textContent = `เลขที่ ${item.rf}`;
                meta.appendChild(sp);
            }
            if (item.fy) {
                const sp = document.createElement('span');
                sp.className = 'proc-ref';
                sp.textContent = `ปีงบฯ ${item.fy}`;
                meta.appendChild(sp);
            }
            if (item.bg) {
                const sp = document.createElement('span');
                sp.className = 'proc-budget';
                sp.textContent = `วงเงิน ${item.bg} บาท`;
                meta.appendChild(sp);
            }
            main.appendChild(meta);

            const h3 = document.createElement('h3');
            if (item.u) {
                const a = document.createElement('a');
                a.href = item.u;
                if (item.ext) {
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                }
                a.textContent = item.t || '';
                h3.appendChild(a);
            } else {
                h3.textContent = item.t || '';
            }
            main.appendChild(h3);
            body.appendChild(main);
            article.appendChild(body);

            if (item.u) {
                const actions = document.createElement('div');
                actions.className = 'proc-item-action';
                if (item.p) {
                    const pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'proc-doc-btn';
                    pBtn.dataset.mediaPreview = '';
                    pBtn.dataset.mediaTitle = item.t || '';
                    pBtn.dataset.mediaEmbed = item.p;
                    pBtn.dataset.mediaOpen = item.u;
                    pBtn.dataset.mediaMode = 'doc';
                    pBtn.dataset.mediaLabel = `${item.bl || ''} (PDF)`;
                    pBtn.appendChild(makeSvg(14, [
                        ['path', { d: 'M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0' }],
                        ['circle', { cx: '12', cy: '12', r: '3' }],
                    ]));
                    const sp = document.createElement('span');
                    sp.textContent = 'เปิดอ่าน';
                    pBtn.appendChild(sp);
                    actions.appendChild(pBtn);
                }
                const link = document.createElement('a');
                link.href = item.u;
                link.className = item.p ? 'proc-doc-btn is-secondary' : 'proc-doc-btn';
                if (item.ext) {
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.appendChild(makeSvg(14, [['path', { d: 'M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6' }]]));
                } else {
                    link.appendChild(makeSvg(14, [['path', { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3' }]]));
                }
                const lsp = document.createElement('span');
                lsp.textContent = item.ext ? 'เปิดเอกสาร' : 'ดาวน์โหลด';
                link.appendChild(lsp);
                actions.appendChild(link);
                article.appendChild(actions);
            }
            return article;
        };

        const emptyLabels = {
            procurement: 'ยังไม่มีประกาศจัดซื้อจัดจ้างที่เผยแพร่ในระบบขณะนี้',
            manual: 'ไม่พบคู่มือหรือแนวทางปฏิบัติ สกร. ที่ตรงเงื่อนไข',
            policy: 'ไม่พบนโยบายหรือแผนการศึกษาที่ตรงเงื่อนไข',
            law: 'ไม่พบ พ.ร.บ. หรือกฎหมายการศึกษาที่ตรงเงื่อนไข',
            teacher_reg: 'ไม่พบเอกสารข้าราชการครู / วPA ที่ตรงเงื่อนไข',
            emp_reg: 'ไม่พบเอกสารพนักงานราชการที่ตรงเงื่อนไข',
            order: 'ไม่พบคำสั่งหรือหนังสือราชการที่ตรงเงื่อนไข',
            royal: 'ไม่พบเรื่องน่ารู้พระราชประวัติที่ตรงเงื่อนไข',
            all: 'ไม่พบเอกสารที่ตรงกับคำค้นหา',
        };

        const renderFiltered = () => {
            const rawQuery = searchInput ? searchInput.value.trim() : '';
            const query = rawQuery.toLowerCase();
            const terms = query ? query.split(/\s+/).filter(Boolean) : [];
            if (clearBtn) clearBtn.hidden = rawQuery === '';

            const bucketCounts = { all: 0 };
            const matched = [];
            if (catalogItems) {
                catalogItems.forEach((item) => {
                    const bucket = item.bk || '';
                    let termOk = true;
                    if (terms.length > 0) {
                        const hay = item.h || '';
                        termOk = terms.every((term) => hay.includes(term));
                    }
                    if (termOk) {
                        bucketCounts.all += 1;
                        if (bucket) bucketCounts[bucket] = (bucketCounts[bucket] || 0) + 1;
                    }
                    const bucketOk = activeTab === 'all' || bucket === activeTab;
                    if (termOk && bucketOk) {
                        matched.push(item);
                    }
                });
            } else {
                rows.forEach((row) => {
                    const bucket = row.dataset.procBucket || '';
                    let termOk = true;
                    if (terms.length > 0) {
                        const hay = (row.dataset.procHaystack || row.textContent || '').toLowerCase();
                        termOk = terms.every((term) => hay.includes(term));
                    }
                    if (termOk) {
                        bucketCounts.all += 1;
                        if (bucket) bucketCounts[bucket] = (bucketCounts[bucket] || 0) + 1;
                    }

                    const bucketOk = activeTab === 'all' || bucket === activeTab;
                    if (!termOk || !bucketOk) {
                        row.hidden = true;
                        return;
                    }
                    matched.push(row);
                });
            }

            tabs.forEach((tab) => {
                const key = tab.dataset.procTab || 'all';
                const countEl = tab.querySelector('.proc-tab-count');
                if (countEl) {
                    countEl.textContent = `(${(bucketCounts[key] || 0).toLocaleString('th-TH')})`;
                }
            });

            const effectiveLimit = terms.length > 0 ? Math.max(visibleLimit, 20) : visibleLimit;
            if (catalogItems) {
                const frag = document.createDocumentFragment();
                matched.slice(0, effectiveLimit).forEach((item) => {
                    frag.appendChild(buildProcCard(item));
                });
                list.replaceChildren(frag);
            } else {
                matched.forEach((row, index) => {
                    row.hidden = index >= effectiveLimit;
                });
            }

            const shown = Math.min(matched.length, effectiveLimit);
            const remaining = Math.max(0, matched.length - shown);

            if (statusEl) {
                if (rawQuery !== '') {
                    statusEl.textContent = matched.length > 0
                        ? `พบ ${matched.length.toLocaleString('th-TH')} รายการสำหรับ “${rawQuery}”`
                        : `ไม่พบรายการสำหรับ “${rawQuery}”`;
                } else {
                    statusEl.textContent = matched.length > 0
                        ? `แสดง ${shown.toLocaleString('th-TH')} จาก ${matched.length.toLocaleString('th-TH')} รายการ`
                        : '0 รายการ';
                }
            }

            if (moreBar) {
                moreBar.hidden = remaining === 0;
            }
            if (moreLabel && remaining > 0) {
                const nextBatch = Math.min(12, remaining);
                moreLabel.textContent = `แสดงเพิ่มอีก ${nextBatch} รายการ (เหลืออีก ${remaining.toLocaleString('th-TH')} รายการ)`;
            }

            if (emptyBox) {
                emptyBox.hidden = matched.length > 0;
            }
            if (emptyTitle) {
                if (rawQuery !== '' && activeTab !== 'all' && bucketCounts.all > 0) {
                    emptyTitle.textContent = `ไม่พบ “${rawQuery}” ในหมวดนี้ (พบ ${bucketCounts.all.toLocaleString('th-TH')} รายการในหมวดทั้งหมด)`;
                } else {
                    emptyTitle.textContent = rawQuery !== ''
                        ? `ไม่พบเอกสารที่ตรงกับ “${rawQuery}”`
                        : (emptyLabels[activeTab] || emptyLabels.all);
                }
            }
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                activeTab = tab.dataset.procTab || 'all';
                visibleLimit = basePageSize;
                tabs.forEach((t) => {
                    const active = t === tab;
                    t.classList.toggle('is-active', active);
                    t.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                renderFiltered();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                visibleLimit = basePageSize;
                renderFiltered();
            });
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', () => {
                searchInput.value = '';
                visibleLimit = basePageSize;
                renderFiltered();
                searchInput.focus();
            });
        }

        if (moreBtn) {
            moreBtn.addEventListener('click', () => {
                const isSearching = Boolean(searchInput && searchInput.value.trim() !== '');
                if (isSearching && visibleLimit < 20) {
                    visibleLimit = 20;
                }
                visibleLimit += 12;
                renderFiltered();
            });
        }
    });

    // 2. Responsive Media Preview Modal (Video / E-Book / PDF / Procurement PDF)
    const modal = document.getElementById('senaMediaModal');
    const frame = document.getElementById('senaMediaFrame');
    const titleEl = document.getElementById('senaMediaTitle');
    const labelEl = document.getElementById('senaMediaLabel');
    const openLink = document.getElementById('senaMediaOpenLink');
    const closeBtn = document.getElementById('senaMediaClose');
    const stage = document.getElementById('senaMediaStage');
    if (!modal || !frame) return;

    let lastTrigger = null;
    const coverWrap = document.getElementById('senaMediaCoverWrap');
    const coverImg = document.getElementById('senaMediaCoverImg');
    const readDocBtn = document.getElementById('senaMediaReadDocBtn');
    let pendingDocEmbed = '';

    const closeModal = () => {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        modal.hidden = true;
        frame.src = 'about:blank';
        frame.hidden = false;
        if (coverWrap) coverWrap.hidden = true;
        if (coverImg) coverImg.removeAttribute('src');
        if (readDocBtn) readDocBtn.hidden = true;
        pendingDocEmbed = '';
        document.body.classList.remove('lightbox-open');
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
        lastTrigger = null;
    };

    const openModal = (trigger) => {
        const embed = trigger.dataset.mediaEmbed || '';
        const openUrl = trigger.dataset.mediaOpen || embed;
        const title = trigger.dataset.mediaTitle || 'ตัวอย่างสื่อ';
        const label = trigger.dataset.mediaLabel || 'รายงานผลประจำเดือน';
        const rawMode = trigger.dataset.mediaMode || 'doc';
        const mode = rawMode === 'video' ? 'video' : (rawMode === 'image' ? 'image' : 'doc');
        const docEmbed = trigger.dataset.mediaDocEmbed || '';
        if (!embed) return;

        lastTrigger = trigger;
        if (titleEl) titleEl.textContent = title;
        if (labelEl) labelEl.textContent = label;
        if (openLink) {
            openLink.href = openUrl;
            openLink.hidden = !openUrl;
        }
        if (stage) {
            stage.classList.toggle('is-video', mode === 'video');
            stage.classList.toggle('is-image', mode === 'image');
            stage.classList.toggle('is-doc', mode === 'doc');
        }
        if (mode === 'image' && coverWrap && coverImg) {
            frame.src = 'about:blank';
            frame.hidden = true;
            coverImg.src = embed;
            coverImg.alt = title;
            coverWrap.hidden = false;
            pendingDocEmbed = docEmbed;
            if (readDocBtn) readDocBtn.hidden = !docEmbed;
        } else {
            if (coverWrap) coverWrap.hidden = true;
            if (coverImg) coverImg.removeAttribute('src');
            if (readDocBtn) readDocBtn.hidden = true;
            pendingDocEmbed = '';
            frame.hidden = false;
            frame.src = embed;
        }
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lightbox-open');
        window.requestAnimationFrame(() => modal.classList.add('open'));
        if (closeBtn) closeBtn.focus();
    };

    if (readDocBtn) {
        readDocBtn.addEventListener('click', () => {
            if (!pendingDocEmbed) return;
            if (coverWrap) coverWrap.hidden = true;
            if (stage) {
                stage.classList.remove('is-image', 'is-video');
                stage.classList.add('is-doc');
            }
            frame.hidden = false;
            frame.src = pendingDocEmbed;
            readDocBtn.hidden = true;
        });
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-media-preview]');
        if (trigger) {
            event.preventDefault();
            openModal(trigger);
            return;
        }
        if (event.target.closest('[data-media-close="true"]') || event.target.closest('#senaMediaClose')) {
            closeModal();
        }
    });

    window.addEventListener('keydown', (event) => {
        if (modal.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
            return;
        }
        if (event.key === 'Tab') {
            const focusables = Array.from(
                modal.querySelectorAll('button:not([hidden]):not([disabled]), a[href]:not([hidden]), iframe:not([hidden])')
            ).filter((el) => el.offsetParent !== null);
            if (focusables.length === 0) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Reopen cookie consent preferences from policy.php button
    document.querySelectorAll('[data-cookie-reopen]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const banner = document.getElementById('senaCookieBanner');
            if (!banner) return;
            try { localStorage.removeItem('sena-cookie-consent-v1'); } catch (e) {}
            banner.hidden = false;
            banner.classList.add('is-visible');
            banner.querySelector('button')?.focus();
        });
    });

    // Print page triggers (CSP-safe without inline onclick)
    document.querySelectorAll('[data-print-page]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });
}

// ─── Image Lazy Loading Fallback ───
if ('loading' in HTMLImageElement.prototype) {
    // Native lazy loading supported
} else {
    // Fallback for older browsers
    const lazyImages = document.querySelectorAll('img[loading="lazy"]');
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src || img.src;
                imageObserver.unobserve(img);
            }
        });
    });
    lazyImages.forEach(img => imageObserver.observe(img));
}

// ─── Dropdown Menus ───
function initDropdownMenus() {
    const dropdowns = document.querySelectorAll('.nav-dropdown');
    if (dropdowns.length === 0) return;
    
    dropdowns.forEach(dropdown => {
        const toggle = dropdown.querySelector('.nav-dropdown-toggle');
        if (!toggle) return;
        
        // Click toggle (primarily for mobile, also works on desktop)
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            
            const isOpen = dropdown.classList.contains('open');
            
            // Close all other dropdowns, except those that are ancestors of the clicked one
            dropdowns.forEach(d => {
                if (d !== dropdown && !d.contains(dropdown)) {
                    d.classList.remove('open');
                    const t = d.querySelector('.nav-dropdown-toggle');
                    if (t) t.setAttribute('aria-expanded', 'false');
                }
            });
            
            // Toggle current
            dropdown.classList.toggle('open');
            toggle.setAttribute('aria-expanded', !isOpen);
        });
        
        // Close dropdown when clicking a link inside it
        const links = dropdown.querySelectorAll('.nav-dropdown-menu a');
        links.forEach(link => {
            link.addEventListener('click', () => {
                dropdown.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                
                // Also close mobile menu
                const menu = document.getElementById('navMobileMenu');
                const navToggle = document.querySelector('.nav-toggle');
                if (menu) {
                    menu.classList.remove('open');
                    menu.setAttribute('aria-hidden', 'true');
                }
                if (navToggle) {
                    navToggle.classList.remove('active');
                    navToggle.setAttribute('aria-expanded', 'false');
                }
            });
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.nav-dropdown')) {
            dropdowns.forEach(d => {
                d.classList.remove('open');
                const t = d.querySelector('.nav-dropdown-toggle');
                if (t) t.setAttribute('aria-expanded', 'false');
            });
        }
    });
}

// ─── Population Stats Cascading Filters ───
function initPopulationFilters() {
    const provinceSelect = document.querySelector('#populationProvince');
    const districtSelect = document.querySelector('#populationDistrict');
    const subdistrictSelect = document.querySelector('#populationSubdistrict');
    const hierarchy = window.populationAreaHierarchy;

    if (!provinceSelect || !districtSelect || !subdistrictSelect || !hierarchy) return;

    function populateSelect(select, optionsMap, selectedValue, defaultLabel) {
        const fragment = document.createDocumentFragment();
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = defaultLabel;
        fragment.appendChild(defaultOption);

        Object.entries(optionsMap || {}).forEach(([value, label]) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = label;
            option.selected = String(selectedValue) === String(value);
            fragment.appendChild(option);
        });

        select.innerHTML = '';
        select.appendChild(fragment);
        select.disabled = Object.keys(optionsMap || {}).length === 0;
    }

    function updateSubdistricts(resetSelection) {
        const districtCode = districtSelect.value;
        const subdistricts = (hierarchy.subdistricts && hierarchy.subdistricts[districtCode]) || {};
        const selectedSubdistrict = resetSelection ? '' : (subdistrictSelect.dataset.selected || subdistrictSelect.value || '');

        populateSelect(subdistrictSelect, subdistricts, selectedSubdistrict, 'ทั้งหมด');
        subdistrictSelect.dataset.selected = subdistrictSelect.value;
    }

    function updateDistricts(resetSelection) {
        const provinceCode = provinceSelect.value;
        const districts = (hierarchy.districts && hierarchy.districts[provinceCode]) || {};
        const selectedDistrict = resetSelection ? '' : (districtSelect.dataset.selected || districtSelect.value || '');

        populateSelect(districtSelect, districts, selectedDistrict, 'ทั้งหมด');
        districtSelect.dataset.selected = districtSelect.value;
        updateSubdistricts(resetSelection);
    }

    provinceSelect.addEventListener('change', () => {
        districtSelect.dataset.selected = '';
        subdistrictSelect.dataset.selected = '';
        updateDistricts(true);
    });

    districtSelect.addEventListener('change', () => {
        subdistrictSelect.dataset.selected = '';
        updateSubdistricts(true);
    });

    updateDistricts(false);
}

// ─── Image Lightbox ───
function initImageLightbox() {
    const lightbox = document.getElementById('imageLightbox');
    const lightboxImage = document.getElementById('imageLightboxImg');
    const lightboxCaption = document.getElementById('imageLightboxCaption');
    const closeButton = document.getElementById('imageLightboxClose');

    if (!lightbox || !lightboxImage || !closeButton) return;

    const selectors = [
        '[data-lightbox-image]',
        '.content-wrapper .featured-image img',
        '.content-wrapper .content-body img',
        '.about-image img',
        '.director-card .director-image img',
        '.executive-img-large img',
        '.sidebar-executives-list img',
        '.basic-info-hero-media img',
        '.basic-info-rich img',
        '.report-card-image img',
        '.report-detail-image img',
        '.report-detail-content img',
        '.related-report-item img'
    ];

    const images = Array.from(document.querySelectorAll(selectors.join(',')))
        .filter((img) => !img.closest('[data-smart-canvas-region]'));
    if (images.length === 0) return;

    const resolveCaption = (image) => {
        const explicit = (image.getAttribute('data-lightbox-caption') || '').trim();
        if (explicit) return explicit;
        const execCard = image.closest('.executive-card-vertical, .director-card');
        if (execCard) {
            const name = (execCard.querySelector('.executive-name-center, h3, h4')?.textContent || '').replace(/\s+/g, ' ').trim();
            const pos = (execCard.querySelector('.executive-position-center, .director-position, p')?.textContent || '').replace(/\s+/g, ' ').trim();
            if (name && pos) return `${name} — ${pos}`;
            if (name) return name;
        }
        return (image.getAttribute('alt') || '').trim();
    };

    const openLightbox = (image) => {
        const source = image.currentSrc || image.getAttribute('src') || '';
        if (!source) {
            return;
        }

        const caption = resolveCaption(image);
        lightboxImage.src = source;
        lightboxImage.alt = caption || image.getAttribute('alt') || 'รูปภาพ';
        lightboxCaption.textContent = caption;
        lightbox.classList.add('open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('lightbox-open');
    };

    const closeLightbox = () => {
        lightbox.classList.remove('open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('lightbox-open');
        lightboxImage.src = '';
        lightboxImage.alt = '';
        lightboxCaption.textContent = '';
    };

    images.forEach((image) => {
        image.classList.add('zoomable-image');
        if (!image.closest('button')) {
            image.setAttribute('tabindex', '0');
            image.setAttribute('role', 'button');
            image.setAttribute('aria-label', 'คลิกเพื่อดูรูปขนาดใหญ่');
        }

        image.addEventListener('click', (event) => {
            const anchor = image.closest('a');
            if (anchor) {
                event.preventDefault();
            }
            event.stopPropagation();
            openLightbox(image);
        });

        image.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }

            event.preventDefault();
            openLightbox(image);
        });

        const button = image.closest('.news-image-viewer');
        if (button) {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                openLightbox(image);
            });
        }
    });

    closeButton.addEventListener('click', closeLightbox);

    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox || event.target.matches('[data-lightbox-close="true"]')) {
            closeLightbox();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && lightbox.classList.contains('open')) {
            closeLightbox();
        }
    });
}

// ─── First Visit Popup ───
function initFirstVisitPopup() {
    const popup = document.getElementById('firstVisitPopup');
    if (!popup) return;
    const dialog = popup.querySelector('.first-visit-popup-dialog');
    const popupImage = popup.querySelector('.first-visit-popup-image');
    if (!dialog || !popupImage) return;

    const popupKey = String(popup.dataset.popupKey || 'default');
    const storageKey = 'sena-session-popup-seen:' + popupKey;
    const ttlStorageKey = 'sena-popup-seen-at:' + popupKey;
    const legacyLocalStorageKey = 'sena-first-visit-popup-seen:' + popupKey;
    const ttlMs = 12 * 60 * 60 * 1000;
    let hasSeen = false;

    try {
        const seenAt = Number(window.localStorage.getItem(ttlStorageKey) || '0');
        hasSeen = window.sessionStorage.getItem(storageKey) === '1'
            || (Number.isFinite(seenAt) && seenAt > 0 && (Date.now() - seenAt) < ttlMs);
        window.localStorage.removeItem(legacyLocalStorageKey);
    } catch (error) {
        hasSeen = false;
    }

    if (hasSeen) {
        window.__senaPopupPending = false;
        return;
    }

    window.__senaPopupPending = true;
    const closeButton = document.getElementById('firstVisitPopupClose');
    let previousFocus;
    let layoutFrame = null;

    const clearPopupRuntimeLayout = () => {
        dialog.style.position = '';
        dialog.style.left = '';
        dialog.style.top = '';
        dialog.style.right = '';
        dialog.style.bottom = '';
        dialog.style.transform = '';
        dialog.style.width = '';
        dialog.style.maxWidth = '';
        dialog.style.height = '';
        dialog.style.maxHeight = '';
        dialog.style.margin = '';
        popupImage.style.width = '';
        popupImage.style.height = '';
        popupImage.style.maxWidth = '';
        popupImage.style.maxHeight = '';
    };

    const applyPopupLayoutNow = () => {
        const viewport = window.visualViewport;
        const viewportWidth = Math.round(viewport ? viewport.width : window.innerWidth || document.documentElement.clientWidth || 0);
        const viewportHeight = Math.round(viewport ? viewport.height : window.innerHeight || document.documentElement.clientHeight || 0);
        const offsetLeft = Math.round(viewport ? viewport.offsetLeft : 0);
        const offsetTop = Math.round(viewport ? viewport.offsetTop : 0);
        const isMobile = viewportWidth <= 767;
        const isTablet = viewportWidth >= 768 && viewportWidth <= 1024;

        clearPopupRuntimeLayout();

        if ((!isMobile && !isTablet) || viewportWidth <= 0 || viewportHeight <= 0) {
            return;
        }

        const dialogStyles = window.getComputedStyle(dialog);
        const configuredWidth = isTablet
            ? (parseFloat(dialogStyles.getPropertyValue('--popup-width-tablet')) || 520)
            : (parseFloat(dialogStyles.getPropertyValue('--popup-width-mobile')) || 360);
        const configuredHeight = isTablet
            ? (parseFloat(dialogStyles.getPropertyValue('--popup-height-tablet')) || 660)
            : (parseFloat(dialogStyles.getPropertyValue('--popup-height-mobile')) || 500);
        const isFullscreen = !isTablet && (dialog.classList.contains('mobile-fullscreen') || viewportWidth <= 480);
        const horizontalInset = isTablet ? 18 : (viewportWidth <= 480 ? 6 : 10);
        const verticalInset = isTablet ? 18 : (viewportWidth <= 480 ? 6 : 10);
        const availableWidth = Math.max(240, viewportWidth - (horizontalInset * 2));
        const availableHeight = Math.max(220, viewportHeight - (verticalInset * 2));
        const finalWidth = isFullscreen ? availableWidth : Math.min(configuredWidth, availableWidth);
        const finalHeight = isFullscreen ? availableHeight : Math.min(configuredHeight, availableHeight);

        dialog.style.position = 'fixed';
        dialog.style.left = `${offsetLeft + Math.round(viewportWidth / 2)}px`;
        dialog.style.top = `${offsetTop + Math.round(viewportHeight / 2)}px`;
        dialog.style.right = 'auto';
        dialog.style.bottom = 'auto';
        dialog.style.transform = 'translate(-50%, -50%)';
        dialog.style.width = `${finalWidth}px`;
        dialog.style.maxWidth = `${availableWidth}px`;
        dialog.style.height = 'auto';
        dialog.style.maxHeight = `${finalHeight}px`;
        dialog.style.margin = '0';

        popupImage.style.width = 'auto';
        popupImage.style.height = 'auto';
        popupImage.style.maxWidth = '100%';
        popupImage.style.maxHeight = '100%';
    };

    const updatePopupLayout = () => {
        if (layoutFrame !== null) {
            window.cancelAnimationFrame(layoutFrame);
        }
        layoutFrame = window.requestAnimationFrame(applyPopupLayoutNow);
    };

    const closePopup = () => {
        popup.classList.remove('open');
        popup.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('popup-open');
        window.__senaPopupPending = false;
        previousFocus?.focus({ preventScroll: true });

        try {
            window.sessionStorage.setItem(storageKey, '1');
            window.localStorage.setItem(ttlStorageKey, String(Date.now()));
        } catch (error) {
            // Ignore storage write errors and allow popup close.
        }
        window.dispatchEvent(new CustomEvent('sena:popup-closed'));
    };

    popup.querySelectorAll('[data-popup-close="true"]').forEach(element => {
        element.addEventListener('click', closePopup);
    });

    if (closeButton) {
        closeButton.addEventListener('click', closePopup);
    }

    document.addEventListener('keydown', event => {
        if (!popup.classList.contains('open')) return;
        if (event.key === 'Escape') closePopup();
        if (event.key === 'Tab' && closeButton) {
            event.preventDefault();
            closeButton.focus();
        }
    });

    window.addEventListener('resize', updatePopupLayout, { passive: true });
    window.addEventListener('orientationchange', updatePopupLayout, { passive: true });
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', updatePopupLayout, { passive: true });
        window.visualViewport.addEventListener('scroll', updatePopupLayout, { passive: true });
    }

    let opened = false;
    const revealPopup = () => {
        if (opened) return;
        opened = true;
        previousFocus = document.activeElement;
        applyPopupLayoutNow();
        popup.classList.add('open');
        popup.setAttribute('aria-hidden', 'false');
        document.body.classList.add('popup-open');
        closeButton?.focus({ preventScroll: true });
    };

    window.setTimeout(() => {
        if (popupImage.dataset.popupSrc && !popupImage.getAttribute('src')) {
            popupImage.src = popupImage.dataset.popupSrc;
        }
        if (popupImage.complete && popupImage.naturalWidth > 0) {
            revealPopup();
            return;
        }
        let settled = false;
        const finish = () => {
            if (settled) return;
            settled = true;
            revealPopup();
        };
        if (typeof popupImage.decode === 'function') {
            popupImage.decode().then(finish, finish);
        } else {
            popupImage.addEventListener('load', finish, { once: true });
            popupImage.addEventListener('error', finish, { once: true });
        }
        window.setTimeout(finish, 2500);
    }, 250);
}

// ─── Share Actions ───
function initShareActions() {
    const nativeButtons = document.querySelectorAll('[data-native-share="true"]');
    const copyButtons = document.querySelectorAll('[data-copy-url]');
    const externalShareLinks = document.querySelectorAll('[data-share-external="true"]');

    if (nativeButtons.length === 0 && copyButtons.length === 0 && externalShareLinks.length === 0) {
        return;
    }

    const isMobileViewport = () => window.matchMedia('(max-width: 768px)').matches;

    const flashButtonLabel = (button, text, isSuccess = true) => {
        const label = button.querySelector('span');
        if (!label) {
            return;
        }

        if (!button.dataset.originalLabel) {
            button.dataset.originalLabel = label.textContent || '';
        }

        label.textContent = text;
        button.classList.toggle('is-success', isSuccess);

        window.setTimeout(() => {
            label.textContent = button.dataset.originalLabel || label.textContent;
            button.classList.remove('is-success');
        }, 1800);
    };

    const copyText = async (text) => {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            await navigator.clipboard.writeText(text);
            return true;
        }

        const helper = document.createElement('textarea');
        helper.value = text;
        helper.setAttribute('readonly', 'readonly');
        helper.style.position = 'fixed';
        helper.style.opacity = '0';
        helper.style.pointerEvents = 'none';
        document.body.appendChild(helper);
        helper.select();

        try {
            return document.execCommand('copy');
        } finally {
            helper.remove();
        }
    };

    externalShareLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            if (!isMobileViewport()) {
                return;
            }

            event.preventDefault();
            window.location.assign(link.href);
        });
    });

    nativeButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            const url = String(button.dataset.shareUrl || window.location.href);
            const title = String(button.dataset.shareTitle || document.title || '');
            const text = String(button.dataset.shareText || title);

            if (navigator.share) {
                try {
                    await navigator.share({ title, text, url });
                    flashButtonLabel(button, 'แชร์แล้ว');
                    return;
                } catch (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }
                }
            }

            try {
                await copyText(url);
                flashButtonLabel(button, 'คัดลอกลิงก์แล้ว');
            } catch (error) {
                flashButtonLabel(button, 'คัดลอกไม่สำเร็จ', false);
            }
        });
    });

    copyButtons.forEach((button) => {
        button.addEventListener('click', async () => {
            const url = String(button.dataset.copyUrl || window.location.href);

            try {
                await copyText(url);
                flashButtonLabel(button, 'คัดลอกแล้ว');
            } catch (error) {
                flashButtonLabel(button, 'คัดลอกไม่สำเร็จ', false);
            }
        });
    });
}

// ─── Sidebar Subdistricts Live Search Filter ───
function initSidebarSubdistrictWidgets() {
    document.addEventListener('input', (event) => {
        const input = event.target?.closest?.('[data-sd-widget-search]');
        if (!input) return;
        const widget = input.closest('[data-sd-widget]');
        if (!widget) return;

        const query = input.value.trim().toLowerCase();
        const terms = query ? query.split(/\s+/).filter(Boolean) : [];
        const items = widget.querySelectorAll('.sena-sd-item');
        let visibleCount = 0;

        items.forEach((item) => {
            const hay = (item.dataset.sdHaystack || item.textContent || '').toLowerCase();
            const match = terms.length === 0 || terms.every((term) => hay.includes(term));
            item.hidden = !match;
            if (match) visibleCount += 1;
        });

        const emptyEl = widget.querySelector('[data-sd-widget-empty]');
        if (emptyEl) {
            emptyEl.hidden = visibleCount > 0;
        }
    });
}

// ─── Document Cover Thumbnail Error Fallback (CSP-Safe) ───
function initDocCoverFallbacks() {
    const markBrokenCover = (img) => {
        if (!img || !img.matches || !img.matches('[data-doc-cover-img]')) return;
        const wrap = img.closest('.doc-cover-thumb');
        if (wrap) wrap.classList.add('is-fallback');
        img.hidden = true;
    };

    document.addEventListener('error', (event) => {
        markBrokenCover(event.target);
    }, true);

    document.querySelectorAll('img[data-doc-cover-img]').forEach((img) => {
        if (img.complete && img.naturalWidth === 0) {
            markBrokenCover(img);
        }
    });
}

// ─── Right Sidebar Quick Links Collapsible Fold ───
function initSidebarQuickLinksFold() {
    document.addEventListener('click', (event) => {
        const btn = event.target?.closest?.('[data-ql-expand-btn]');
        if (!btn) return;
        const card = btn.closest('.smc-sidebar-quick-links[data-ql-collapsible]');
        if (!card) return;
        const expanded = card.classList.toggle('is-expanded');
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        const label = btn.querySelector('[data-ql-expand-label], span');
        if (label) {
            const total = btn.dataset.totalCount || btn.dataset.qlTotal || '';
            label.textContent = expanded ? 'ย่อรายการ' : (total ? `ดูเมนูลัดทั้งหมด (${total})` : 'ดูเมนูลัดทั้งหมด');
        }
    });
}
