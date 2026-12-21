'use strict';

(() => {
  const FAVORITES_KEY = 'sena_hub_favorites_v1';
  const toastEl = document.querySelector('#portalToast');
  let toastTimer = null;

  function showToast(message) {
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.hidden = false;
    requestAnimationFrame(() => toastEl.classList.add('is-visible'));
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toastEl.classList.remove('is-visible');
      setTimeout(() => { toastEl.hidden = true; }, 220);
    }, 2100);
  }

  function loadFavorites() {
    try {
      const raw = JSON.parse(localStorage.getItem(FAVORITES_KEY) || '[]');
      if (!Array.isArray(raw)) return [];
      return [...new Set(raw.map(n => Number(n)).filter(n => Number.isInteger(n) && n > 0))];
    } catch {
      return [];
    }
  }

  function saveFavorites(ids) {
    try {
      localStorage.setItem(FAVORITES_KEY, JSON.stringify(ids));
    } catch {
      // Ignore storage quota or private mode restrictions gracefully.
    }
  }

  let favoriteIds = loadFavorites();

  function syncFavoriteButtons() {
    const favSet = new Set(favoriteIds);
    document.querySelectorAll('[data-fav-toggle]').forEach(btn => {
      const id = Number(btn.dataset.favToggle);
      const active = favSet.has(id);
      btn.setAttribute('aria-pressed', String(active));
      btn.title = active ? 'นำออกจากรายการโปรด' : 'บันทึกรายการโปรด';
    });
    const navBadge = document.querySelector('#navFavBadge');
    if (navBadge) {
      navBadge.textContent = String(favoriteIds.length);
      navBadge.hidden = favoriteIds.length === 0;
    }
  }

  function renderFavoritesSection() {
    const favZone = document.querySelector('#favoritesZone');
    const favGrid = document.querySelector('#favoritesGrid');
    const favEmpty = document.querySelector('#favoritesEmpty');
    const favCount = document.querySelector('#favoritesCount');
    const catalog = document.querySelector('#systems');

    if (favZone && favGrid && catalog) {
      const cardsById = new Map();
      catalog.querySelectorAll('.system-card[data-system-id]').forEach(card => {
        cardsById.set(Number(card.dataset.systemId), card);
      });
      const existingIds = favoriteIds.filter(id => cardsById.has(id));
      if (favCount) favCount.textContent = `${existingIds.length} รายการ`;
      favGrid.innerHTML = '';
      if (existingIds.length === 0) {
        favGrid.hidden = true;
        if (favEmpty) favEmpty.hidden = false;
      } else {
        existingIds.forEach(id => {
          const clone = cardsById.get(id).cloneNode(true);
          clone.hidden = false;
          clone.dataset.favClone = 'true';
          favGrid.appendChild(clone);
        });
        favGrid.hidden = false;
        if (favEmpty) favEmpty.hidden = true;
        bindFavicons(favGrid);
      }
    }

    // Standalone ?view=favorites page
    const favPage = document.querySelector('#favoritesPage');
    if (favPage) {
      const pageEmpty = document.querySelector('#favoritesPageEmpty');
      const favSet = new Set(favoriteIds);
      let visible = 0;
      favPage.querySelectorAll('.system-card[data-system-id]').forEach(card => {
        const show = favSet.has(Number(card.dataset.systemId));
        card.hidden = !show;
        if (show) visible++;
      });
      if (pageEmpty) pageEmpty.hidden = visible > 0;
    }

    syncFavoriteButtons();
  }

  function toggleFavorite(id) {
    const idx = favoriteIds.indexOf(id);
    if (idx >= 0) {
      favoriteIds.splice(idx, 1);
      saveFavorites(favoriteIds);
      renderFavoritesSection();
      showToast('นำออกจากรายการโปรดแล้ว');
    } else {
      favoriteIds.unshift(id);
      saveFavorites(favoriteIds);
      renderFavoritesSection();
      showToast('เพิ่มในรายการโปรดของฉันแล้ว ★');
    }
  }

  // 1-Minute Quick Guide Modal
  const guideModal = document.querySelector('#guideModal');
  const guidePanel = guideModal?.querySelector('.guide-modal-panel');
  let lastFocusedTrigger = null;

  function openGuideModal(systemId, triggerEl) {
    if (!guideModal) return;
    const sourceCard = document.querySelector(`.system-card[data-system-id="${systemId}"]`);
    if (!sourceCard || !sourceCard.dataset.guide) return;
    let data;
    try {
      data = JSON.parse(sourceCard.dataset.guide);
    } catch {
      return;
    }
    lastFocusedTrigger = triggerEl || document.activeElement;
    document.querySelector('#guideModalTitle').textContent = data.name || '';
    document.querySelector('#guideModalDesc').textContent = data.description || '';
    document.querySelector('#guideModalLogin').textContent = data.loginHint || 'ไม่ระบุ';

    const badgesWrap = document.querySelector('#guideModalBadges');
    badgesWrap.innerHTML = '';
    const typePill = document.createElement('span');
    typePill.className = `type-badge type-${data.typeTone || 'internal'}`;
    const dot = document.createElement('i');
    dot.className = 'type-dot';
    dot.setAttribute('aria-hidden', 'true');
    typePill.append(dot, document.createTextNode(data.typeLabel || ''));
    badgesWrap.appendChild(typePill);
    if (data.roleLabel) {
      const rolePill = document.createElement('span');
      rolePill.className = 'guide-role-pill';
      rolePill.textContent = `เหมาะสำหรับ: ${data.roleLabel}`;
      badgesWrap.appendChild(rolePill);
    }

    const stepsList = document.querySelector('#guideModalSteps');
    stepsList.innerHTML = '';
    (data.steps || []).forEach(step => {
      const li = document.createElement('li');
      li.textContent = step;
      stepsList.appendChild(li);
    });

    const tipBox = document.querySelector('#guideModalTipBox');
    const tipText = document.querySelector('#guideModalTip');
    if (data.tip) {
      tipText.textContent = data.tip;
      tipBox.hidden = false;
    } else {
      tipBox.hidden = true;
    }

    const openLink = document.querySelector('#guideModalOpen');
    const pendingNote = document.querySelector('#guideModalPending');
    if (data.url) {
      openLink.href = data.url;
      if (data.external === false) {
        openLink.removeAttribute('target');
        openLink.removeAttribute('rel');
      } else {
        openLink.setAttribute('target', '_blank');
        openLink.setAttribute('rel', 'noopener noreferrer');
      }
      openLink.hidden = false;
      pendingNote.hidden = true;
    } else {
      openLink.hidden = true;
      pendingNote.hidden = false;
    }

    const videoLink = document.querySelector('#guideModalVideo');
    if (data.videoUrl) {
      videoLink.href = data.videoUrl;
      videoLink.hidden = false;
    } else {
      videoLink.hidden = true;
    }

    guideModal.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => {
      guideModal.classList.add('is-open');
      guidePanel?.focus();
    });
  }

  function closeGuideModal() {
    if (!guideModal || guideModal.hidden) return;
    guideModal.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(() => {
      guideModal.hidden = true;
      if (lastFocusedTrigger && typeof lastFocusedTrigger.focus === 'function') {
        lastFocusedTrigger.focus();
      }
    }, 180);
  }

  if (guideModal) {
    guideModal.addEventListener('click', event => {
      if (event.target === guideModal) closeGuideModal();
    });
    document.querySelector('#guideModalClose')?.addEventListener('click', closeGuideModal);
    document.querySelector('#guideModalDone')?.addEventListener('click', closeGuideModal);
  }

  // Global delegated clicks for Favorite Star & 1-Minute Guide (?)
  document.addEventListener('click', event => {
    const favBtn = event.target.closest('[data-fav-toggle]');
    if (favBtn) {
      event.preventDefault();
      event.stopPropagation();
      toggleFavorite(Number(favBtn.dataset.favToggle));
      return;
    }
    const guideBtn = event.target.closest('[data-guide-open]');
    if (guideBtn) {
      event.preventDefault();
      event.stopPropagation();
      openGuideModal(Number(guideBtn.dataset.guideOpen), guideBtn);
      return;
    }
    const menu = document.querySelector('.portal-menu');
    if (menu && !menu.contains(event.target)) menu.open = false;
  });

  // Smart Search + Role Filter + Category Filter Engine (Single Page Portal)
  const search = document.querySelector('#systemSearch');
  const catalog = document.querySelector('#systems');

  if (catalog && !catalog.dataset.serverSearch) {
    const cards = [...catalog.querySelectorAll('.system-card')];
    const groupsWrap = document.querySelector('#categoryGroups');
    const groups = [...catalog.querySelectorAll('.category-group')];
    const pinnedZone = document.querySelector('#pinnedZone');
    const urgentCards = pinnedZone ? [...pinnedZone.querySelectorAll('.urgent-card')] : [];
    const favoritesZone = document.querySelector('#favoritesZone');
    const roleButtons = [...document.querySelectorAll('[data-role-filter]')];
    const catLinks = [...document.querySelectorAll('[data-cat-filter]')];
    const quickChips = [...document.querySelectorAll('[data-quick-search]')];
    const resultsTitle = document.querySelector('#resultsTitle');
    const resultCount = document.querySelector('#resultCount');
    const emptyState = document.querySelector('#emptyState');
    const resetAllBtn = document.querySelector('#resetAllFilters');
    const emptyResetBtn = document.querySelector('#emptyResetBtn');

    let activeCategory = catalog.dataset.initialCategory || 'all';
    let activeRole = 'all';
    const initialTitle = resultsTitle ? resultsTitle.textContent : 'หมวดหมู่ระบบงานทั้งหมด';

    function matchesQuery(haystack, rawTerm) {
      if (!rawTerm) return true;
      const tokens = rawTerm.split(/\s+/).filter(Boolean);
      return tokens.every(tok => haystack.includes(tok));
    }

    function applyFilters() {
      const term = (search ? search.value : '').trim().toLocaleLowerCase('th');
      const isSearching = term !== '';
      let visibleCount = 0;

      cards.forEach(card => {
        const cats = (card.dataset.category || '').split(' ');
        const roles = (card.dataset.roles || '').split(' ');
        const searchText = (card.dataset.search || '').toLocaleLowerCase('th');
        const catOk = activeCategory === 'all' || cats.includes(activeCategory);
        const roleOk = activeRole === 'all' || roles.includes(activeRole);
        const termOk = matchesQuery(searchText, term);
        const show = catOk && roleOk && termOk;
        card.hidden = !show;
        if (show) visibleCount++;
      });

      if (groupsWrap) {
        groupsWrap.classList.toggle('is-filtered-flat', activeCategory !== 'all');
      }

      groups.forEach(group => {
        const visibleInGroup = group.querySelectorAll('.system-card:not([hidden])').length;
        group.hidden = visibleInGroup === 0;
        const badge = group.querySelector('[data-group-count]');
        if (badge) badge.textContent = `${visibleInGroup} ระบบ`;
      });

      // Keep urgent zone responsive to Role Filter and hide while typing search so results jump to top
      if (pinnedZone) {
        if (isSearching || activeCategory !== 'all') {
          pinnedZone.hidden = true;
        } else {
          let urgentVisible = 0;
          urgentCards.forEach(uc => {
            const roles = (uc.dataset.roles || '').split(' ');
            const ok = activeRole === 'all' || roles.includes(activeRole);
            uc.hidden = !ok;
            if (ok) urgentVisible++;
          });
          pinnedZone.hidden = urgentVisible === 0;
        }
      }

      if (favoritesZone) {
        favoritesZone.hidden = isSearching || activeCategory !== 'all';
      }

      // Sync quick chip active highlights
      quickChips.forEach(chip => {
        const q = (chip.dataset.quickSearch || '').toLocaleLowerCase('th');
        chip.classList.toggle('is-active', isSearching && term === q);
      });

      // Update status heading & reset button
      if (resultsTitle) {
        if (isSearching) {
          resultsTitle.textContent = `ผลการค้นหา “${search.value.trim()}”`;
        } else if (activeCategory !== 'all') {
          const activeCatEl = catLinks.find(el => el.dataset.catFilter === activeCategory);
          resultsTitle.textContent = activeCatEl ? activeCatEl.querySelector('span')?.textContent || initialTitle : initialTitle;
        } else if (activeRole !== 'all') {
          const activeRoleEl = roleButtons.find(el => el.dataset.roleFilter === activeRole);
          resultsTitle.textContent = `ระบบงานสำหรับ ${activeRoleEl ? activeRoleEl.querySelector('span')?.textContent : ''}`;
        } else {
          resultsTitle.textContent = initialTitle;
        }
      }

      if (resultCount) resultCount.textContent = `${visibleCount} ระบบ`;
      if (emptyState) emptyState.hidden = visibleCount !== 0;

      const hasActiveFilter = isSearching || activeRole !== 'all' || (activeCategory !== 'all' && catalog.dataset.initialCategory === 'all');
      if (resetAllBtn) resetAllBtn.hidden = !hasActiveFilter;
    }

    function resetAll() {
      if (search) search.value = '';
      activeRole = 'all';
      if (catalog.dataset.initialCategory === 'all') {
        activeCategory = 'all';
      }
      roleButtons.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.roleFilter === 'all')));
      catLinks.forEach(link => {
        const active = link.dataset.catFilter === activeCategory;
        link.classList.toggle('is-active', active);
        if (active) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
      });
      applyFilters();
    }

    if (search) {
      search.addEventListener('input', applyFilters);
      search.form?.addEventListener('reset', event => {
        event.preventDefault();
        search.value = '';
        applyFilters();
        search.focus();
      });
      search.form?.addEventListener('submit', event => {
        event.preventDefault();
        applyFilters();
        catalog.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }

    quickChips.forEach(chip => {
      chip.addEventListener('click', () => {
        if (!search) return;
        const query = chip.dataset.quickSearch || '';
        const current = search.value.trim().toLocaleLowerCase('th');
        search.value = current === query.toLocaleLowerCase('th') ? '' : query;
        applyFilters();
        if (search.value) {
          catalog.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      });
    });

    roleButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        activeRole = btn.dataset.roleFilter || 'all';
        roleButtons.forEach(other => other.setAttribute('aria-pressed', String(other === btn)));
        applyFilters();
      });
    });

    catLinks.forEach(link => {
      link.addEventListener('click', event => {
        event.preventDefault();
        activeCategory = link.dataset.catFilter || 'all';
        catLinks.forEach(other => {
          const active = other === link;
          other.classList.toggle('is-active', active);
          if (active) other.setAttribute('aria-current', 'true');
          else other.removeAttribute('aria-current');
        });
        applyFilters();
      });
    });

    resetAllBtn?.addEventListener('click', resetAll);
    emptyResetBtn?.addEventListener('click', resetAll);

    applyFilters();
  }

  // Keyboard shortcuts: "/" focuses search, "Escape" closes modal / menu / clears search
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      if (guideModal && !guideModal.hidden) {
        closeGuideModal();
        return;
      }
      const menu = document.querySelector('.portal-menu');
      if (menu?.open) {
        menu.open = false;
        menu.querySelector('summary')?.focus();
        return;
      }
    }
    if (event.key === '/' && search && document.activeElement !== search && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) {
      event.preventDefault();
      search.focus();
      search.select();
    }
  });

  // Banner slider
  document.querySelectorAll('[data-slide-target]').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('[data-slide]').forEach(slide => { slide.hidden = slide.dataset.slide !== button.dataset.slideTarget; });
    document.querySelectorAll('[data-slide-target]').forEach(dot => dot.setAttribute('aria-pressed', String(dot === button)));
  }));

  // Confirm dialogs & copy inputs
  document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => { if (!confirm(form.dataset.confirm)) event.preventDefault(); }));
  document.querySelectorAll('[data-copy-input]').forEach(input => input.addEventListener('click', () => input.select()));

  // Admin search, password toggle, nav highlight
  const adminSearch = document.querySelector('#adminSearch');
  if (adminSearch) {
    const rows = [...document.querySelectorAll('.admin-row')];
    adminSearch.addEventListener('input', () => {
      const term = adminSearch.value.trim().toLocaleLowerCase('th');
      let visible = 0;
      rows.forEach(row => { row.hidden = !row.querySelector('.row-info').textContent.toLocaleLowerCase('th').includes(term); if (!row.hidden) visible++; });
      document.querySelector('#adminSearchResult').textContent = term ? (visible ? `พบ ${visible} ระบบ` : 'ไม่พบระบบที่ค้นหา ลองใช้คำค้นอื่น') : '';
    });
  }

  document.querySelectorAll('[data-password-toggle]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordToggle);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'ซ่อน' : 'แสดง';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', show ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
  }));

  const adminLinks = [...document.querySelectorAll('.admin-sidebar nav a')];
  function updateAdminNav() {
    const section = ['#settings', '#security'].includes(location.hash) ? location.hash : '#catalog';
    adminLinks.forEach(link => { if (link.hash === section) link.setAttribute('aria-current', 'location'); else link.removeAttribute('aria-current'); });
  }
  if (adminLinks.length) { updateAdminNav(); window.addEventListener('hashchange', updateAdminNav); }

  function bindFavicons(root = document) {
    root.querySelectorAll('[data-service-favicon]').forEach(image => {
      const show = () => { if (image.naturalWidth > 0) image.parentElement.classList.add('has-favicon'); };
      image.addEventListener('load', show);
      image.addEventListener('error', () => { image.parentElement.classList.remove('has-favicon'); });
      if (image.complete) show();
    });
  }
  bindFavicons();

  // Admin icon upload preview
  const iconFile = document.querySelector('#iconFile');
  if (iconFile) {
    let previewUrl;
    const preview = document.querySelector('#iconPreview');
    const existingSource = preview.getAttribute('src');
    const feedback = document.querySelector('#uploadFeedback');
    iconFile.addEventListener('change', () => {
      if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
      feedback.textContent = '';
      const file = iconFile.files[0];
      iconFile.setCustomValidity('');
      if (!file) {
        if (existingSource) preview.src = existingSource; else preview.removeAttribute('src');
        preview.parentElement.hidden = !existingSource;
        document.querySelector('#iconPreviewLabel').textContent = 'รูปที่อัปโหลดไว้ (เว้นช่องไฟล์ว่างเพื่อเก็บรูปนี้)';
        return;
      }
      if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
        const message = 'เลือกรูป PNG, JPG หรือ WebP ขนาดไม่เกิน 2 MB';
        iconFile.setCustomValidity(message); feedback.textContent = message;
        return;
      }
      document.querySelector('select[name="icon_mode"]').value = 'upload';
      previewUrl = URL.createObjectURL(file); preview.src = previewUrl;
      preview.parentElement.hidden = false;
      document.querySelector('#iconPreviewLabel').textContent = 'ตัวอย่างรูปใหม่ (กดบันทึกระบบเพื่อใช้งาน)';
    });
  }

  // Bulk select-all, avatar preview, dirty form guard
  document.querySelectorAll('[data-select-all]').forEach(control => control.addEventListener('change', () => {
    document.querySelectorAll(`.${control.dataset.selectAll}`).forEach(input => { input.checked = control.checked; });
  }));

  document.querySelectorAll('[data-avatar-input]').forEach(input => {
    let url;
    input.addEventListener('change', () => {
      if (url) URL.revokeObjectURL(url);
      const preview = document.querySelector('[data-avatar-preview]');
      const file = input.files[0];
      input.setCustomValidity(''); preview.hidden = true;
      if (!file) return;
      if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
        input.setCustomValidity('เลือกรูป PNG, JPG หรือ WebP ขนาดไม่เกิน 2 MB'); input.reportValidity(); return;
      }
      url = URL.createObjectURL(file); preview.src = url; preview.hidden = false;
    });
  });

  let dirtyForm = false;
  document.querySelectorAll('[data-dirty-form]').forEach(form => {
    form.addEventListener('input', () => { dirtyForm = true; });
    form.addEventListener('submit', () => { dirtyForm = false; });
  });
  window.addEventListener('beforeunload', event => { if (dirtyForm) { event.preventDefault(); event.returnValue = ''; } });

  // Sync accessibility preferences (font scale & high-contrast mode) saved from main agency site
  (function syncMainSiteA11y() {
    try {
      const prefix = 'sena-navbar-settings:';
      const scale = parseFloat(localStorage.getItem(prefix + 'readingScale') || '1');
      if (Number.isFinite(scale) && scale >= 0.9 && scale <= 1.25 && scale !== 1) {
        document.documentElement.style.fontSize = (scale * 100).toFixed(1) + '%';
      }
      const theme = localStorage.getItem(prefix + 'theme') || 'normal';
      if (theme === 'bw' || theme === 'yellow') {
        document.documentElement.classList.add('site-theme-' + theme);
        document.body.classList.add('site-theme-' + theme);
      }
    } catch {}
  })();

  // Initialize Favorites UI on load
  renderFavoritesSection();
})();
