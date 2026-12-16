// Admin Panel JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initResponsiveAdmin();
    initAdminNavSearch();
    initTableScroll();
    initImagePreview();
    initImageThumbnailLightboxes();
    initImagePositionControls();
    initMediaSettingsToggles();
    initDeleteConfirm();
    initAlertDismiss();
    initTinyMCE();
    initBasicPageTemplates();
    initBasicLivePreview();
    initReportPagePreview();
    initCmsArchitectureTools();
    initCmsImagePicker();
    initCmsEmbedManagers();
    initCmsCardPositionManagers();
    initCmsNewsLayoutManagers();
    initStatusToggle();
    initSortableLists();
    initAutoEditorFontSizeControls();
    initFontSizeControls();
    initTelegramTest();
    initGoogleDriveAdminTools();
});

function getAdminCsrfToken() {
    return String(window.ADMIN_CSRF_TOKEN || '');
}

function appendAdminCsrfToFormData(formData) {
    const token = getAdminCsrfToken();
    if (token && !formData.has('csrf_token')) {
        formData.append('csrf_token', token);
    }
    return formData;
}

function appendAdminCsrfToParams(params) {
    const token = getAdminCsrfToken();
    if (token && !params.has('csrf_token')) {
        params.set('csrf_token', token);
    }
    return params;
}

function runAdminMutation(options) {
    const mutationFn = options && options.mutationFn;
    if (typeof mutationFn !== 'function') {
        return Promise.reject(new Error('ไม่พบงานที่ต้องส่งไปยังระบบ'));
    }

    const QueryMutationObserver = window.AdminMutationObserver;
    const queryClient = window.AdminQueryClient;
    if (!queryClient || !QueryMutationObserver) {
        return mutationFn();
    }

    return new Promise((resolve, reject) => {
        const observer = new QueryMutationObserver(queryClient, {
            mutationKey: options.mutationKey || ['admin-mutation'],
            mutationFn,
            onSuccess: result => {
                if (Array.isArray(options.invalidateQueries)) {
                    options.invalidateQueries.forEach(queryKey => {
                        queryClient.invalidateQueries({ queryKey });
                    });
                }
                resolve(result);
            },
            onError: reject
        });

        observer.mutate();
    });
}

function initCmsArchitectureTools() {
    const openCmsEditor = name => {
        const modal = document.querySelector('[data-cms-editor-modal="' + name + '"]');
        if (!modal) {
            return;
        }
        modal.hidden = false;
        document.body.classList.add('cms-modal-open');
        const firstField = modal.querySelector('input:not([type="hidden"]), textarea, select, button');
        if (firstField) {
            setTimeout(() => firstField.focus({ preventScroll: true }), 40);
        }
        if (typeof tinymce !== 'undefined') {
            setTimeout(() => {
                tinymce.triggerSave();
                Array.from(tinymce.editors || []).forEach(editor => {
                    const element = editor.getElement ? editor.getElement() : null;
                    if (element && modal.contains(element)) {
                        try {
                            editor.execCommand('mceRepaint');
                        } catch (error) {}
                    }
                });
            }, 120);
        }
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    };

    const closeCmsEditor = name => {
        const modal = document.querySelector('[data-cms-editor-modal="' + name + '"]');
        if (!modal) {
            return;
        }
        modal.hidden = true;
        if (!document.querySelector('[data-cms-editor-modal]:not([hidden])')) {
            document.body.classList.remove('cms-modal-open');
        }
    };

    document.querySelectorAll('[data-cms-open-editor]').forEach(button => {
        button.addEventListener('click', () => openCmsEditor(button.dataset.cmsOpenEditor));
    });

    document.querySelectorAll('[data-cms-close-editor]').forEach(button => {
        button.addEventListener('click', () => closeCmsEditor(button.dataset.cmsCloseEditor));
    });

    document.querySelectorAll('[data-cms-editor-modal]').forEach(modal => {
        if (!modal.hidden) {
            document.body.classList.add('cms-modal-open');
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') {
            return;
        }
        const modal = document.querySelector('[data-cms-editor-modal]:not([hidden])');
        if (modal && modal.dataset.cmsEditorModal !== 'card-editor') {
            closeCmsEditor(modal.dataset.cmsEditorModal);
        }
    });

    document.querySelectorAll('[data-cms-open-modal]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.querySelector('[data-cms-modal="' + button.dataset.cmsOpenModal + '"]');
            if (modal) {
                modal.hidden = false;
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }
        });
    });

    document.querySelectorAll('[data-cms-close-modal]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.querySelector('[data-cms-modal="' + button.dataset.cmsCloseModal + '"]');
            if (modal) {
                modal.hidden = true;
            }
        });
    });

    document.querySelectorAll('.cms-add-section-modal').forEach(modal => {
        modal.addEventListener('click', event => {
            if (event.target === modal) {
                modal.hidden = true;
            }
        });
    });

    document.querySelectorAll('[data-cms-api-form]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (form.dataset.cmsConfirm && !confirm(form.dataset.cmsConfirm)) {
                return;
            }

            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }

            const submitter = event.submitter;
            const originalHtml = submitter ? submitter.innerHTML : '';
            if (submitter) {
                submitter.disabled = true;
                submitter.innerHTML = submitter.classList.contains('cms-icon-button')
                    ? '<i data-lucide="loader-circle" style="width:16px;height:16px"></i>'
                    : '<i data-lucide="loader-circle" style="width:16px;height:16px"></i> กำลังบันทึก...';
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            try {
                const result = await runAdminMutation({
                    mutationKey: ['cms-form', form.dataset.cmsApiForm || form.getAttribute('action') || 'api_cms.php'],
                    mutationFn: () => submitCmsForm(form),
                    invalidateQueries: [['cms-pages'], ['cms-sections'], ['admin-dashboard']]
                });
                showCmsToast(result.message || 'บันทึกเรียบร้อยแล้ว', 'success');
                if (result.redirect) {
                    window.location.href = result.redirect;
                    return;
                }
                window.location.reload();
            } catch (error) {
                showCmsToast(error.message || 'เกิดข้อผิดพลาด', 'danger');
            } finally {
                if (submitter) {
                    submitter.disabled = false;
                    submitter.innerHTML = originalHtml;
                    if (window.lucide && typeof window.lucide.createIcons === 'function') {
                        window.lucide.createIcons();
                    }
                }
            }
        });
    });

    document.querySelectorAll('.cms-media-upload-form input[type="file"]').forEach(input => {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            const label = input.closest('.cms-upload-drop');
            if (file && label) {
                const name = label.querySelector('span');
                if (name) {
                    name.textContent = file.name;
                }
            }
        });
    });
}

function resolveAdminAssetUrl(path) {
    path = String(path || '').trim();
    if (!path) {
        return '';
    }
    if (/^(https?:)?\/\//i.test(path) || /^(data:|blob:)/i.test(path)) {
        return path;
    }
    const baseUrl = String(window.ADMIN_BASE_URL || '').replace(/\/$/, '');
    if (path.charAt(0) === '/') {
        return baseUrl && !path.startsWith(baseUrl + '/') ? baseUrl + path : path;
    }
    return baseUrl + '/' + path.replace(/^\/+/, '');
}

function updateCmsImageField(field, path) {
    if (!field) {
        return;
    }
    const input = field.querySelector('[data-cms-image-input]');
    const preview = field.querySelector('[data-cms-image-preview]');
    const cleanPath = String(path || '').trim();
    if (input && input.value !== cleanPath) {
        input.value = cleanPath;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (preview) {
        const previewPath = cleanPath || field.dataset.cmsImageDefault || '';
        if (preview.hasAttribute('data-portrait-preview')) {
            field.dispatchEvent(new CustomEvent('portrait:source-change', { detail: resolveAdminAssetUrl(previewPath) }));
            return;
        }
        preview.innerHTML = previewPath
            ? '<img src="' + escapeHtml(resolveAdminAssetUrl(previewPath)) + '" alt="">'
            : '<span>ยังไม่ได้เลือกรูป</span>';
        enhanceImagePreviewSurface(preview);
    }
}

async function uploadCmsPickerImage(file, folderId) {
    if (!file) {
        throw new Error('กรุณาเลือกไฟล์รูปภาพก่อน');
    }
    const formData = new FormData();
    formData.append('action', 'upload_media');
    formData.append('file', file, file.name || 'image.jpg');
    if (folderId) {
        formData.append('folder_id', String(folderId));
    }
    appendAdminCsrfToFormData(formData);

    const response = await fetch((window.ADMIN_BASE_URL || '') + '/admin/api_cms.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error(result.message || 'อัปโหลดรูปภาพไม่สำเร็จ');
    }
    if (!result.path) {
        throw new Error('เซิร์ฟเวอร์ไม่ได้ส่ง path รูปภาพกลับมา');
    }
    return result;
}

function initCmsImagePicker() {
    const modal = document.querySelector('[data-cms-image-picker]');
    if (!modal) {
        return;
    }

    const grid = modal.querySelector('[data-cms-image-grid]');
    const searchInput = modal.querySelector('[data-cms-image-search]');
    const folderSelect = modal.querySelector('[data-cms-image-folder-filter]');
    const countLabel = modal.querySelector('[data-cms-image-count]');
    const uploadInput = modal.querySelector('[data-cms-image-upload]');
    const portraitGuide = modal.querySelector('[data-cms-portrait-guide]');
    let activeField = null;

    const getPickerFilters = () => ({
        query: searchInput ? searchInput.value : '',
        folder: folderSelect ? folderSelect.value : '',
        folderText: folderSelect && folderSelect.selectedOptions[0]
            ? String(folderSelect.selectedOptions[0].textContent || '').trim().toLowerCase()
            : '',
        folderSlug: folderSelect && folderSelect.selectedOptions[0]
            ? String(folderSelect.selectedOptions[0].dataset.folderSlug || '').trim().toLowerCase()
            : ''
    });

    const closePicker = () => {
        modal.hidden = true;
        if (!document.querySelector('[data-cms-editor-modal]:not([hidden])') && !document.querySelector('[data-cms-modal]:not([hidden])')) {
            document.body.classList.remove('cms-modal-open');
        }
        if (uploadInput) {
            uploadInput.value = '';
        }
    };

    const openPicker = field => {
        activeField = field;
        if (portraitGuide) {
            portraitGuide.hidden = !field?.hasAttribute('data-portrait-editor');
            if (portraitGuide.hidden) {
                uploadInput?.removeAttribute('aria-describedby');
            } else {
                uploadInput?.setAttribute('aria-describedby', portraitGuide.id);
            }
        }
        modal.hidden = false;
        document.body.classList.add('cms-modal-open');
        if (searchInput) {
            searchInput.value = '';
            setTimeout(() => searchInput.focus({ preventScroll: true }), 40);
        }
        if (folderSelect) {
            folderSelect.value = '';
        }
        filterImages();
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    };

    const addImageChoice = asset => {
        if (!grid || !asset.path) {
            return;
        }
        const empty = grid.querySelector('[data-cms-image-empty]');
        if (empty) {
            empty.remove();
        }
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'cms-image-picker-item';
        button.dataset.cmsImageChoice = '';
        button.dataset.imagePath = asset.path;
        button.dataset.imageFolder = asset.folder_id ? String(asset.folder_id) : '';
        button.dataset.imageFolderName = asset.folder_name ? String(asset.folder_name) : '';
        button.dataset.imageFolderSlug = asset.folder_slug ? String(asset.folder_slug) : '';
        button.dataset.imageSearch = String([asset.original_name, asset.filename, asset.alt_text, asset.path, asset.folder_name, asset.folder_slug].filter(Boolean).join(' ')).toLowerCase();
        button.innerHTML = [
            '<img src="' + escapeHtml(resolveAdminAssetUrl(asset.path)) + '" alt="' + escapeHtml(asset.alt_text || asset.original_name || asset.filename || '') + '" loading="lazy">',
            '<span>' + escapeHtml(asset.original_name || asset.filename || asset.path) + '</span>',
            '<small>' + escapeHtml(asset.folder_name || asset.path) + '</small>'
        ].join('');
        grid.prepend(button);
        filterImages();
    };

    const filterImages = () => {
        if (!grid) {
            return;
        }
        const filters = getPickerFilters();
        const normalized = String(filters.query || '').trim().toLowerCase();
        const folder = String(filters.folder || '').trim();
        const folderText = String(filters.folderText || '').trim().toLowerCase();
        const folderSlug = String(filters.folderSlug || '').trim().toLowerCase();
        let visible = 0;
        grid.querySelectorAll('[data-cms-image-choice]').forEach(item => {
            const text = item.dataset.imageSearch || '';
            const itemFolderName = String(item.dataset.imageFolderName || '').trim().toLowerCase();
            const itemFolderSlug = String(item.dataset.imageFolderSlug || '').trim().toLowerCase();
            const folderMatch = folder === ''
                || item.dataset.imageFolder === folder
                || (folderText !== '' && itemFolderName === folderText)
                || (folderSlug !== '' && itemFolderSlug === folderSlug)
                || (folderText !== '' && text.includes(folderText))
                || (folderSlug !== '' && text.includes(folderSlug));
            const textMatch = normalized === '' || text.includes(normalized);
            const match = folderMatch && textMatch;
            item.hidden = !match;
            item.classList.toggle('is-filter-hidden', !match);
            if (match) {
                visible++;
            }
        });
        grid.classList.toggle('is-filter-empty', visible === 0);
        if (countLabel) {
            countLabel.textContent = visible > 0 ? 'พบ ' + visible + ' รูป' : 'ไม่พบรูปในโฟลเดอร์นี้';
        }
    };

    document.querySelectorAll('[data-cms-open-image-picker]').forEach(button => {
        button.addEventListener('click', () => openPicker(button.closest('.cms-image-field')));
    });

    document.querySelectorAll('[data-cms-upload-image-trigger]').forEach(button => {
        button.addEventListener('click', () => {
            const field = button.closest('.cms-image-field');
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/png,image/jpeg,image/webp,image/gif';
            input.addEventListener('change', async () => {
                const file = input.files && input.files[0];
                if (!file) {
                    return;
                }
                button.disabled = true;
                try {
                    const asset = await uploadCmsPickerImage(file);
                    updateCmsImageField(field, asset.path);
                    addImageChoice({
                        path: asset.path,
                        filename: file.name,
                        original_name: file.name,
                        alt_text: file.name,
                        folder_id: asset.folder_id,
                        folder_name: asset.folder_name
                    });
                    showCmsToast('อัปโหลดและเลือกรูปเรียบร้อยแล้ว', 'success');
                } catch (error) {
                    showCmsToast(error.message || 'อัปโหลดรูปภาพไม่สำเร็จ', 'danger');
                } finally {
                    button.disabled = false;
                }
            });
            input.click();
        });
    });

    modal.querySelectorAll('[data-cms-close-image-picker]').forEach(button => {
        button.addEventListener('click', closePicker);
    });

    modal.addEventListener('click', event => {
        if (event.target === modal) {
            closePicker();
            return;
        }
        const choice = event.target.closest('[data-cms-image-choice]');
        if (!choice) {
            return;
        }
        updateCmsImageField(activeField, choice.dataset.imagePath || '');
        closePicker();
    });

    searchInput?.addEventListener('input', filterImages);
    folderSelect?.addEventListener('change', filterImages);
    folderSelect?.addEventListener('input', filterImages);

    uploadInput?.addEventListener('change', async () => {
        const file = uploadInput.files && uploadInput.files[0];
        if (!file) {
            return;
        }
        const field = activeField;
        uploadInput.disabled = true;
        try {
            const asset = await uploadCmsPickerImage(file, folderSelect ? folderSelect.value : '');
            updateCmsImageField(field, asset.path);
            addImageChoice({
                path: asset.path,
                filename: file.name,
                original_name: file.name,
                alt_text: file.name,
                folder_id: asset.folder_id,
                folder_name: asset.folder_name
            });
            closePicker();
            showCmsToast('อัปโหลดและเลือกรูปเรียบร้อยแล้ว', 'success');
        } catch (error) {
            showCmsToast(error.message || 'อัปโหลดรูปภาพไม่สำเร็จ', 'danger');
        } finally {
            uploadInput.disabled = false;
            uploadInput.value = '';
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !modal.hidden) {
            closePicker();
        }
    });

    document.querySelectorAll('.cms-image-field').forEach(field => {
        const input = field.querySelector('[data-cms-image-input]');
        input?.addEventListener('input', () => updateCmsImageField(field, input.value));

        const fallbackFile = field.querySelector('[data-admin-media-file]');
        if (field.hasAttribute('data-portrait-editor')) {
            return;
        }
        fallbackFile?.addEventListener('change', () => {
            const file = fallbackFile.files && fallbackFile.files[0];
            if (!file || !file.type || !file.type.startsWith('image/')) {
                return;
            }
            const preview = field.querySelector('[data-cms-image-preview]');
            if (preview) {
                preview.innerHTML = '<img src="' + URL.createObjectURL(file) + '" alt="">';
                enhanceImagePreviewSurface(preview);
            }
        });
    });
}

function initCmsEmbedManagers() {
    document.querySelectorAll('[data-cms-embed-manager]').forEach(manager => {
        const list = manager.querySelector('[data-cms-embed-list]');
        const preview = manager.querySelector('[data-cms-embed-preview]');
        const addButton = manager.querySelector('[data-cms-add-embed]');
        if (!list || !preview) {
            return;
        }

        const clamp = (value, min, max) => Math.max(min, Math.min(max, parseInt(value || '0', 10) || 0));
        const items = () => Array.from(list.querySelectorAll('[data-cms-embed-item]'));
        const syncLabels = () => {
            items().forEach((item, index) => {
                const label = item.querySelector('.cms-embed-editor-head strong');
                if (label) {
                    label.textContent = 'วิดีโอ ' + (index + 1);
                }
            });
        };
        const readItem = (item, index) => {
            const title = item.querySelector('[name="embed_title[]"]')?.value || '';
            const url = item.querySelector('[name="embed_url[]"]')?.value || '';
            const width = clamp(item.querySelector('[name="embed_width[]"]')?.value, 0, 100) || 48;
            const x = clamp(item.querySelector('[name="embed_x[]"]')?.value, 0, 100);
            const y = clamp(item.querySelector('[name="embed_y[]"]')?.value, 0, 2000);
            const height = clamp(item.querySelector('[name="embed_height[]"]')?.value, 0, 1200) || 260;
            return { index, title, url, width, x, y, height };
        };
        const updatePreviewBounds = () => {
            const data = items().map(readItem);
            const minHeight = Math.max(320, ...data.map(item => item.y + item.height + 24));
            preview.style.minHeight = minHeight + 'px';
        };
        const updatePreviewItem = (previewItem, sourceItem) => {
            if (!previewItem || !sourceItem) {
                return;
            }
            const data = readItem(sourceItem, parseInt(previewItem.dataset.cmsPreviewIndex || '0', 10));
            const title = data.title.trim() || 'วิดีโอ ' + (data.index + 1);
            const host = data.url.trim() ? data.url.trim().replace(/^https?:\/\//, '').split('/')[0] : 'iframe / embed code';
            previewItem.style.width = data.width + '%';
            previewItem.style.left = data.x + '%';
            previewItem.style.top = data.y + 'px';
            previewItem.style.height = data.height + 'px';
            const heading = previewItem.querySelector('h4');
            const frame = previewItem.querySelector('.cms-embed-preview-frame');
            if (heading) {
                heading.textContent = title;
            }
            if (frame) {
                frame.innerHTML = escapeHtml(host) + '<br>' + data.width + '% / ' + data.height + 'px<br>X ' + data.x + '% / Y ' + data.y + 'px';
            }
            updatePreviewBounds();
        };
        const renderPreview = () => {
            const data = items().map(readItem);
            const minHeight = Math.max(320, ...data.map(item => item.y + item.height + 24));
            preview.style.minHeight = minHeight + 'px';
            preview.innerHTML = data.map(item => {
                const title = item.title.trim() || 'วิดีโอ ' + (item.index + 1);
                const host = item.url.trim() ? item.url.trim().replace(/^https?:\/\//, '').split('/')[0] : 'iframe / embed code';
                return `
                    <article class="cms-embed-preview-item" data-cms-preview-index="${item.index}" style="width:${item.width}%;left:${item.x}%;top:${item.y}px;height:${item.height}px;">
                        <span class="cms-embed-preview-move" title="ลากเพื่อย้ายตำแหน่ง"><i data-lucide="move"></i></span>
                        <h4>${escapeHtml(title)}</h4>
                        <div class="cms-embed-preview-frame">${escapeHtml(host)}<br>${item.width}% / ${item.height}px<br>X ${item.x}% / Y ${item.y}px</div>
                        <span class="cms-embed-preview-resize cms-embed-preview-resize-x" data-cms-preview-resize="x" title="ลากเพื่อปรับความกว้าง"></span>
                        <span class="cms-embed-preview-resize cms-embed-preview-resize-y" data-cms-preview-resize="y" title="ลากเพื่อปรับความสูง"></span>
                        <span class="cms-embed-preview-resize cms-embed-preview-resize-both" data-cms-preview-resize="both" title="ลากเพื่อปรับขนาด"></span>
                    </article>
                `;
            }).join('');
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        };
        const createItem = () => {
            const article = document.createElement('article');
            article.className = 'cms-embed-editor';
            article.dataset.cmsEmbedItem = '';
            article.innerHTML = `
                <div class="cms-embed-editor-head">
                    <strong>วิดีโอ</strong>
                    <div class="cms-embed-actions">
                        <button type="button" class="cms-icon-button" data-cms-embed-reorder="up" title="เลื่อนรายการขึ้น"><i data-lucide="chevron-up"></i></button>
                        <button type="button" class="cms-icon-button" data-cms-embed-reorder="down" title="เลื่อนรายการลง"><i data-lucide="chevron-down"></i></button>
                        <button type="button" class="cms-icon-button danger" data-cms-remove-embed title="ลบวิดีโอ"><i data-lucide="trash-2"></i></button>
                    </div>
                </div>
                <label>หัวข้อวิดีโอ<textarea name="embed_title[]" class="form-control" rows="2"></textarea></label>
                <div class="cms-form-2col">
                    <label>Embed URL<input type="text" name="embed_url[]" class="form-control" placeholder="https://www.youtube.com/embed/..."></label>
                    <label>ขนาดหัวข้อ<input type="number" name="embed_title_font_size[]" class="form-control" min="12" max="34" value="16"></label>
                </div>
                <label>หรือ iframe code<textarea name="embed_code[]" class="form-control" rows="4"></textarea></label>
                <div class="cms-form-4col cms-embed-position-grid">
                    <label>Width %<input type="number" name="embed_width[]" class="form-control" min="0" max="100" value="48" data-cms-embed-pos="width"></label>
                    <label>X %<input type="number" name="embed_x[]" class="form-control" min="0" max="100" value="0" data-cms-embed-pos="x"></label>
                    <label>Y px<input type="number" name="embed_y[]" class="form-control" min="0" max="2000" value="0" data-cms-embed-pos="y"></label>
                    <label>Height px<input type="number" name="embed_height[]" class="form-control" min="0" max="1200" value="260" data-cms-embed-pos="height"></label>
                </div>
                <div class="cms-embed-nudge">
                    <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="left"><i data-lucide="arrow-left" style="width:14px;height:14px"></i> ซ้าย</button>
                    <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="right">ขวา <i data-lucide="arrow-right" style="width:14px;height:14px"></i></button>
                    <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="up"><i data-lucide="arrow-up" style="width:14px;height:14px"></i> ขึ้น</button>
                    <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="down">ลง <i data-lucide="arrow-down" style="width:14px;height:14px"></i></button>
                    <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="wider">กว้างขึ้น</button>
                    <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="narrower">แคบลง</button>
                </div>
            `;
            return article;
        };
        const setInput = (item, name, value) => {
            const input = item.querySelector('[name="' + name + '[]"]');
            if (input) {
                input.value = String(value);
            }
        };
        const adjustItem = (item, action) => {
            const width = clamp(item.querySelector('[name="embed_width[]"]')?.value, 0, 100) || 48;
            const x = clamp(item.querySelector('[name="embed_x[]"]')?.value, 0, 100);
            const y = clamp(item.querySelector('[name="embed_y[]"]')?.value, 0, 2000);
            const height = clamp(item.querySelector('[name="embed_height[]"]')?.value, 0, 1200) || 260;
            if (action === 'left') setInput(item, 'embed_x', Math.max(0, x - 5));
            if (action === 'right') setInput(item, 'embed_x', Math.min(100, x + 5));
            if (action === 'up') setInput(item, 'embed_y', Math.max(0, y - 20));
            if (action === 'down') setInput(item, 'embed_y', Math.min(2000, y + 20));
            if (action === 'wider') setInput(item, 'embed_width', Math.min(100, width + 5));
            if (action === 'narrower') setInput(item, 'embed_width', Math.max(10, width - 5));
            if (action === 'taller') setInput(item, 'embed_height', Math.min(1200, height + 20));
            if (action === 'shorter') setInput(item, 'embed_height', Math.max(120, height - 20));
        };
        const startPreviewPointer = event => {
            const previewItem = event.target.closest('[data-cms-preview-index]');
            if (!previewItem || !preview.contains(previewItem)) {
                return;
            }
            const sourceItem = items()[parseInt(previewItem.dataset.cmsPreviewIndex || '0', 10)];
            if (!sourceItem) {
                return;
            }

            const resizeHandle = event.target.closest('[data-cms-preview-resize]');
            const previewRect = preview.getBoundingClientRect();
            const itemRect = previewItem.getBoundingClientRect();
            const widthInput = sourceItem.querySelector('[name="embed_width[]"]');
            const xInput = sourceItem.querySelector('[name="embed_x[]"]');
            const yInput = sourceItem.querySelector('[name="embed_y[]"]');
            const heightInput = sourceItem.querySelector('[name="embed_height[]"]');
            const start = {
                pointerX: event.clientX,
                pointerY: event.clientY,
                itemOffsetX: event.clientX - itemRect.left,
                itemOffsetY: event.clientY - itemRect.top,
                width: clamp(widthInput?.value, 0, 100) || 48,
                x: clamp(xInput?.value, 0, 100),
                y: clamp(yInput?.value, 0, 2000),
                height: clamp(heightInput?.value, 0, 1200) || 260,
                mode: resizeHandle ? resizeHandle.dataset.cmsPreviewResize : 'move'
            };

            event.preventDefault();
            previewItem.classList.add('is-dragging');
            previewItem.setPointerCapture?.(event.pointerId);

            const writeValues = (values) => {
                if (values.width !== undefined && widthInput) widthInput.value = String(values.width);
                if (values.x !== undefined && xInput) xInput.value = String(values.x);
                if (values.y !== undefined && yInput) yInput.value = String(values.y);
                if (values.height !== undefined && heightInput) heightInput.value = String(values.height);
                updatePreviewItem(previewItem, sourceItem);
            };

            const move = moveEvent => {
                moveEvent.preventDefault();
                const stageWidth = Math.max(1, previewRect.width);
                if (start.mode === 'move') {
                    const rawX = ((moveEvent.clientX - previewRect.left + preview.scrollLeft - start.itemOffsetX) / stageWidth) * 100;
                    const rawY = moveEvent.clientY - previewRect.top + preview.scrollTop - start.itemOffsetY;
                    const currentWidth = clamp(widthInput?.value, 0, 100) || start.width;
                    writeValues({
                        x: Math.max(0, Math.min(100 - Math.min(currentWidth, 100), Math.round(rawX))),
                        y: Math.max(0, Math.min(2000, Math.round(rawY)))
                    });
                    return;
                }

                const deltaXPercent = ((moveEvent.clientX - start.pointerX) / stageWidth) * 100;
                const deltaY = moveEvent.clientY - start.pointerY;
                const values = {};
                if (start.mode === 'x' || start.mode === 'both') {
                    values.width = Math.max(10, Math.min(100 - start.x, Math.round(start.width + deltaXPercent)));
                }
                if (start.mode === 'y' || start.mode === 'both') {
                    values.height = Math.max(120, Math.min(1200, Math.round(start.height + deltaY)));
                }
                writeValues(values);
            };

            const end = endEvent => {
                previewItem.classList.remove('is-dragging');
                previewItem.releasePointerCapture?.(endEvent.pointerId);
                previewItem.removeEventListener('pointermove', move);
                previewItem.removeEventListener('pointerup', end);
                previewItem.removeEventListener('pointercancel', end);
                renderPreview();
            };

            previewItem.addEventListener('pointermove', move);
            previewItem.addEventListener('pointerup', end);
            previewItem.addEventListener('pointercancel', end);
        };

        manager.addEventListener('input', renderPreview);
        preview.addEventListener('pointerdown', startPreviewPointer);
        manager.addEventListener('click', event => {
            const add = event.target.closest('[data-cms-add-embed]');
            const remove = event.target.closest('[data-cms-remove-embed]');
            const reorder = event.target.closest('[data-cms-embed-reorder]');
            const nudge = event.target.closest('[data-cms-embed-nudge]');

            if (add) {
                list.appendChild(createItem());
            } else if (remove) {
                const item = remove.closest('[data-cms-embed-item]');
                if (item && items().length > 1) {
                    item.remove();
                }
            } else if (reorder) {
                const item = reorder.closest('[data-cms-embed-item]');
                if (item && reorder.dataset.cmsEmbedReorder === 'up' && item.previousElementSibling) {
                    list.insertBefore(item, item.previousElementSibling);
                }
                if (item && reorder.dataset.cmsEmbedReorder === 'down' && item.nextElementSibling) {
                    list.insertBefore(item.nextElementSibling, item);
                }
            } else if (nudge) {
                const item = nudge.closest('[data-cms-embed-item]');
                if (item) {
                    adjustItem(item, nudge.dataset.cmsEmbedNudge);
                }
            } else {
                return;
            }

            syncLabels();
            renderPreview();
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });

        syncLabels();
        renderPreview();
    });
}

function initCmsCardPositionManagers() {
    document.querySelectorAll('[data-cms-card-position-manager]').forEach(manager => {
        const list = manager.querySelector('[data-cms-card-position-list]');
        const preview = manager.querySelector('[data-cms-card-position-preview]');
        if (!list || !preview) {
            return;
        }

        const clamp = (value, min, max) => Math.max(min, Math.min(max, parseInt(value || '0', 10) || 0));
        const items = () => Array.from(list.querySelectorAll('[data-cms-card-position-item]'));
        const readItem = (item, index) => {
            const title = item.dataset.cmsCardTitle || item.querySelector('.cms-embed-editor-head strong')?.textContent || 'การ์ด ' + (index + 1);
            const width = clamp(item.querySelector('[name="block_width[]"]')?.value, 0, 100) || 33;
            const x = clamp(item.querySelector('[name="block_x[]"]')?.value, 0, 100);
            const y = clamp(item.querySelector('[name="block_y[]"]')?.value, 0, 4000);
            const height = clamp(item.querySelector('[name="block_height[]"]')?.value, 0, 1400) || 280;
            return { index, title, width, x, y, height };
        };
        const updatePreviewBounds = () => {
            const data = items().map(readItem);
            const minHeight = Math.max(320, ...data.map(item => item.y + item.height + 24));
            preview.style.minHeight = minHeight + 'px';
        };
        const updatePreviewItem = (previewItem, sourceItem) => {
            if (!previewItem || !sourceItem) {
                return;
            }
            const data = readItem(sourceItem, parseInt(previewItem.dataset.cmsCardPreviewIndex || '0', 10));
            previewItem.style.width = data.width + '%';
            previewItem.style.left = data.x + '%';
            previewItem.style.top = data.y + 'px';
            previewItem.style.height = data.height + 'px';
            const heading = previewItem.querySelector('h4');
            const frame = previewItem.querySelector('.cms-embed-preview-frame');
            if (heading) {
                heading.textContent = data.title;
            }
            if (frame) {
                frame.innerHTML = 'card / content<br>' + data.width + '% / ' + data.height + 'px<br>X ' + data.x + '% / Y ' + data.y + 'px';
            }
            updatePreviewBounds();
        };
        const renderPreview = () => {
            const data = items().map(readItem);
            const minHeight = Math.max(320, ...data.map(item => item.y + item.height + 24));
            preview.style.minHeight = minHeight + 'px';
            preview.innerHTML = data.map(item => `
                <article class="cms-embed-preview-item cms-card-position-preview-item" data-cms-card-preview-index="${item.index}" style="width:${item.width}%;left:${item.x}%;top:${item.y}px;height:${item.height}px;">
                    <span class="cms-embed-preview-move" title="ลากเพื่อย้ายตำแหน่ง"><i data-lucide="move"></i></span>
                    <h4>${escapeHtml(item.title)}</h4>
                    <div class="cms-embed-preview-frame">card / content<br>${item.width}% / ${item.height}px<br>X ${item.x}% / Y ${item.y}px</div>
                    <span class="cms-embed-preview-resize cms-embed-preview-resize-x" data-cms-card-preview-resize="x" title="ลากเพื่อปรับความกว้าง"></span>
                    <span class="cms-embed-preview-resize cms-embed-preview-resize-y" data-cms-card-preview-resize="y" title="ลากเพื่อปรับความสูง"></span>
                    <span class="cms-embed-preview-resize cms-embed-preview-resize-both" data-cms-card-preview-resize="both" title="ลากเพื่อปรับขนาด"></span>
                </article>
            `).join('');
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        };
        const startPreviewPointer = event => {
            const previewItem = event.target.closest('[data-cms-card-preview-index]');
            if (!previewItem || !preview.contains(previewItem)) {
                return;
            }
            const sourceItem = items()[parseInt(previewItem.dataset.cmsCardPreviewIndex || '0', 10)];
            if (!sourceItem) {
                return;
            }

            const resizeHandle = event.target.closest('[data-cms-card-preview-resize]');
            const previewRect = preview.getBoundingClientRect();
            const itemRect = previewItem.getBoundingClientRect();
            const widthInput = sourceItem.querySelector('[name="block_width[]"]');
            const xInput = sourceItem.querySelector('[name="block_x[]"]');
            const yInput = sourceItem.querySelector('[name="block_y[]"]');
            const heightInput = sourceItem.querySelector('[name="block_height[]"]');
            const start = {
                pointerX: event.clientX,
                pointerY: event.clientY,
                itemOffsetX: event.clientX - itemRect.left,
                itemOffsetY: event.clientY - itemRect.top,
                width: clamp(widthInput?.value, 0, 100) || 33,
                x: clamp(xInput?.value, 0, 100),
                y: clamp(yInput?.value, 0, 4000),
                height: clamp(heightInput?.value, 0, 1400) || 280,
                mode: resizeHandle ? resizeHandle.dataset.cmsCardPreviewResize : 'move'
            };

            event.preventDefault();
            previewItem.classList.add('is-dragging');
            previewItem.setPointerCapture?.(event.pointerId);

            const writeValues = (values) => {
                if (values.width !== undefined && widthInput) widthInput.value = String(values.width);
                if (values.x !== undefined && xInput) xInput.value = String(values.x);
                if (values.y !== undefined && yInput) yInput.value = String(values.y);
                if (values.height !== undefined && heightInput) heightInput.value = String(values.height);
                updatePreviewItem(previewItem, sourceItem);
            };

            const move = moveEvent => {
                moveEvent.preventDefault();
                const stageWidth = Math.max(1, previewRect.width);
                if (start.mode === 'move') {
                    const rawX = ((moveEvent.clientX - previewRect.left + preview.scrollLeft - start.itemOffsetX) / stageWidth) * 100;
                    const rawY = moveEvent.clientY - previewRect.top + preview.scrollTop - start.itemOffsetY;
                    const currentWidth = clamp(widthInput?.value, 0, 100) || start.width;
                    writeValues({
                        x: Math.max(0, Math.min(100 - Math.min(currentWidth, 100), Math.round(rawX))),
                        y: Math.max(0, Math.min(4000, Math.round(rawY)))
                    });
                    return;
                }

                const deltaXPercent = ((moveEvent.clientX - start.pointerX) / stageWidth) * 100;
                const deltaY = moveEvent.clientY - start.pointerY;
                const values = {};
                if (start.mode === 'x' || start.mode === 'both') {
                    values.width = Math.max(20, Math.min(100 - start.x, Math.round(start.width + deltaXPercent)));
                }
                if (start.mode === 'y' || start.mode === 'both') {
                    values.height = Math.max(120, Math.min(1400, Math.round(start.height + deltaY)));
                }
                writeValues(values);
            };

            const end = endEvent => {
                previewItem.classList.remove('is-dragging');
                previewItem.releasePointerCapture?.(endEvent.pointerId);
                previewItem.removeEventListener('pointermove', move);
                previewItem.removeEventListener('pointerup', end);
                previewItem.removeEventListener('pointercancel', end);
                renderPreview();
            };

            previewItem.addEventListener('pointermove', move);
            previewItem.addEventListener('pointerup', end);
            previewItem.addEventListener('pointercancel', end);
        };

        manager.addEventListener('input', renderPreview);
        preview.addEventListener('pointerdown', startPreviewPointer);
        renderPreview();
    });
}

function initCmsNewsLayoutManagers() {
    document.querySelectorAll('[data-cms-news-layout-manager]').forEach(manager => {
        const list = manager.querySelector('[data-cms-news-layout-list]');
        const preview = manager.querySelector('[data-cms-news-layout-preview]');
        const freeToggle = manager.querySelector('[data-cms-news-free-toggle]');
        if (!list || !preview) {
            return;
        }

        const clamp = (value, min, max) => Math.max(min, Math.min(max, parseInt(value || '0', 10) || 0));
        const items = () => Array.from(list.querySelectorAll('[data-cms-news-layout-item]'));
        const defaults = index => {
            const presets = [
                { width: 54, x: 0, y: 0, height: 620 },
                { width: 42, x: 58, y: 0, height: 190 },
                { width: 20, x: 58, y: 220, height: 260 },
                { width: 20, x: 80, y: 220, height: 260 },
                { width: 20, x: 58, y: 510, height: 260 },
                { width: 20, x: 80, y: 510, height: 260 },
            ];
            return presets[index] || { width: 30, x: (index % 3) * 34, y: 800 + (Math.floor(index / 3) * 240), height: 220 };
        };
        const readItem = (item, index) => {
            const fallback = defaults(index);
            const title = item.dataset.cmsNewsTitle || 'ข่าว ' + (index + 1);
            const image = item.dataset.cmsNewsImage || '';
            const width = clamp(item.querySelector('[name="news_item_width[]"]')?.value, 10, 100) || fallback.width;
            const x = clamp(item.querySelector('[name="news_item_x[]"]')?.value, 0, 100);
            const y = clamp(item.querySelector('[name="news_item_y[]"]')?.value, 0, 4000);
            const height = clamp(item.querySelector('[name="news_item_height[]"]')?.value, 100, 1600) || fallback.height;
            return { index, title, image, width, x, y, height };
        };
        const updatePreviewBounds = () => {
            const data = items().map(readItem);
            preview.style.minHeight = Math.max(360, ...data.map(item => item.y + item.height + 28)) + 'px';
        };
        const updatePreviewItem = (previewItem, sourceItem) => {
            const data = readItem(sourceItem, parseInt(previewItem.dataset.cmsNewsPreviewIndex || '0', 10));
            previewItem.style.width = data.width + '%';
            previewItem.style.left = data.x + '%';
            previewItem.style.top = data.y + 'px';
            previewItem.style.height = data.height + 'px';
            const label = previewItem.querySelector('.cms-news-layout-preview-label');
            const meta = previewItem.querySelector('.cms-news-layout-preview-meta');
            if (label) label.textContent = data.title;
            if (meta) meta.textContent = data.width + '% / ' + data.height + 'px · X ' + data.x + '% / Y ' + data.y + 'px';
            updatePreviewBounds();
        };
        const renderPreview = () => {
            const data = items().map(readItem);
            preview.style.minHeight = Math.max(360, ...data.map(item => item.y + item.height + 28)) + 'px';
            preview.innerHTML = data.map(item => {
                const image = item.image
                    ? '<img src="' + escapeHtml(item.image) + '" alt="">'
                    : '<div class="cms-news-layout-preview-empty"><i data-lucide="image"></i></div>';
                return `
                    <article class="cms-embed-preview-item cms-news-layout-preview-item" data-cms-news-preview-index="${item.index}" style="width:${item.width}%;left:${item.x}%;top:${item.y}px;height:${item.height}px;">
                        <span class="cms-embed-preview-move" title="ลากเพื่อย้ายตำแหน่ง"><i data-lucide="move"></i></span>
                        <div class="cms-news-layout-preview-image">${image}</div>
                        <strong class="cms-news-layout-preview-label">${escapeHtml(item.title)}</strong>
                        <span class="cms-news-layout-preview-meta">${item.width}% / ${item.height}px · X ${item.x}% / Y ${item.y}px</span>
                        <span class="cms-embed-preview-resize cms-embed-preview-resize-x" data-cms-news-preview-resize="x" title="ลากเพื่อปรับความกว้าง"></span>
                        <span class="cms-embed-preview-resize cms-embed-preview-resize-y" data-cms-news-preview-resize="y" title="ลากเพื่อปรับความสูง"></span>
                        <span class="cms-embed-preview-resize cms-embed-preview-resize-both" data-cms-news-preview-resize="both" title="ลากเพื่อปรับขนาด"></span>
                    </article>
                `;
            }).join('');
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        };
        const setInput = (item, name, value) => {
            const input = item.querySelector('[name="' + name + '[]"]');
            if (input) input.value = String(value);
        };
        const applyDefaults = () => {
            items().forEach((item, index) => {
                const value = defaults(index);
                setInput(item, 'news_item_width', value.width);
                setInput(item, 'news_item_x', value.x);
                setInput(item, 'news_item_y', value.y);
                setInput(item, 'news_item_height', value.height);
            });
            renderPreview();
        };
        const startPreviewPointer = event => {
            const previewItem = event.target.closest('[data-cms-news-preview-index]');
            if (!previewItem || !preview.contains(previewItem)) {
                return;
            }
            const sourceItem = items()[parseInt(previewItem.dataset.cmsNewsPreviewIndex || '0', 10)];
            if (!sourceItem) {
                return;
            }

            if (freeToggle) {
                freeToggle.checked = true;
            }

            const resizeHandle = event.target.closest('[data-cms-news-preview-resize]');
            const previewRect = preview.getBoundingClientRect();
            const itemRect = previewItem.getBoundingClientRect();
            const widthInput = sourceItem.querySelector('[name="news_item_width[]"]');
            const xInput = sourceItem.querySelector('[name="news_item_x[]"]');
            const yInput = sourceItem.querySelector('[name="news_item_y[]"]');
            const heightInput = sourceItem.querySelector('[name="news_item_height[]"]');
            const start = {
                pointerX: event.clientX,
                pointerY: event.clientY,
                itemOffsetX: event.clientX - itemRect.left,
                itemOffsetY: event.clientY - itemRect.top,
                width: clamp(widthInput?.value, 10, 100) || 30,
                x: clamp(xInput?.value, 0, 100),
                y: clamp(yInput?.value, 0, 4000),
                height: clamp(heightInput?.value, 100, 1600) || 220,
                mode: resizeHandle ? resizeHandle.dataset.cmsNewsPreviewResize : 'move'
            };

            event.preventDefault();
            previewItem.classList.add('is-dragging');
            previewItem.setPointerCapture?.(event.pointerId);

            const writeValues = values => {
                if (values.width !== undefined && widthInput) widthInput.value = String(values.width);
                if (values.x !== undefined && xInput) xInput.value = String(values.x);
                if (values.y !== undefined && yInput) yInput.value = String(values.y);
                if (values.height !== undefined && heightInput) heightInput.value = String(values.height);
                updatePreviewItem(previewItem, sourceItem);
            };

            const move = moveEvent => {
                moveEvent.preventDefault();
                const stageWidth = Math.max(1, previewRect.width);
                if (start.mode === 'move') {
                    const rawX = ((moveEvent.clientX - previewRect.left + preview.scrollLeft - start.itemOffsetX) / stageWidth) * 100;
                    const rawY = moveEvent.clientY - previewRect.top + preview.scrollTop - start.itemOffsetY;
                    const currentWidth = clamp(widthInput?.value, 10, 100) || start.width;
                    writeValues({
                        x: Math.max(0, Math.min(100 - Math.min(currentWidth, 100), Math.round(rawX))),
                        y: Math.max(0, Math.min(4000, Math.round(rawY)))
                    });
                    return;
                }

                const deltaXPercent = ((moveEvent.clientX - start.pointerX) / stageWidth) * 100;
                const deltaY = moveEvent.clientY - start.pointerY;
                const values = {};
                if (start.mode === 'x' || start.mode === 'both') {
                    values.width = Math.max(10, Math.min(100 - start.x, Math.round(start.width + deltaXPercent)));
                }
                if (start.mode === 'y' || start.mode === 'both') {
                    values.height = Math.max(100, Math.min(1600, Math.round(start.height + deltaY)));
                }
                writeValues(values);
            };

            const end = endEvent => {
                previewItem.classList.remove('is-dragging');
                previewItem.releasePointerCapture?.(endEvent.pointerId);
                previewItem.removeEventListener('pointermove', move);
                previewItem.removeEventListener('pointerup', end);
                previewItem.removeEventListener('pointercancel', end);
                renderPreview();
            };

            previewItem.addEventListener('pointermove', move);
            previewItem.addEventListener('pointerup', end);
            previewItem.addEventListener('pointercancel', end);
        };

        manager.addEventListener('input', renderPreview);
        preview.addEventListener('pointerdown', startPreviewPointer);
        manager.addEventListener('click', event => {
            const reset = event.target.closest('[data-cms-news-layout-reset]');
            if (reset) {
                applyDefaults();
            }
        });
        renderPreview();
    });
}

async function submitCmsForm(form) {
    const endpoints = getCmsApiEndpoints(form);
    let lastError = null;

    for (const endpoint of endpoints) {
        try {
            const formData = appendAdminCsrfToFormData(new FormData(form));
            const response = await fetch(endpoint, {
                method: form.method || 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const text = await response.text();
            let result = null;

            try {
                result = JSON.parse(text);
            } catch (parseError) {
                const looksLikeHtml = /^\s*</.test(text);
                lastError = new Error(looksLikeHtml
                    ? 'API ส่งหน้า HTML กลับมาแทน JSON กรุณาตรวจสอบ path ของ api_cms.php'
                    : 'API ส่งข้อมูลกลับมาไม่ถูกต้อง');
                continue;
            }

            if (!response.ok || !result.success) {
                const apiError = new Error(result.message || 'ไม่สามารถบันทึกข้อมูลได้');
                apiError.noRetry = true;
                throw apiError;
            }

            return result;
        } catch (error) {
            if (error && error.noRetry) {
                throw error;
            }
            lastError = error;
        }
    }

    throw lastError || new Error('ไม่สามารถเชื่อมต่อ CMS API ได้');
}

function getCmsApiEndpoints(form) {
    const endpoints = [];
    const pushEndpoint = value => {
        if (!value) return;
        try {
            const url = new URL(value, window.location.href).toString();
            if (!endpoints.includes(url)) {
                endpoints.push(url);
            }
        } catch (error) {}
    };

    pushEndpoint(form.getAttribute('action') || 'api_cms.php');
    pushEndpoint('api_cms.php');
    pushEndpoint((window.ADMIN_BASE_URL || '') + '/admin/api_cms.php');

    return endpoints;
}

function showCmsToast(message, type) {
    let toast = document.querySelector('.cms-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.className = 'cms-toast';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.dataset.type = type || 'success';
    toast.classList.add('show');
    clearTimeout(toast._hideTimer);
    toast._hideTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, 2600);
}

function initBasicLivePreview() {
    const form = document.querySelector('[data-basic-live-form]');
    const preview = document.querySelector('[data-basic-live-preview]');
    if (!form || !preview) {
        return;
    }

    const output = name => document.querySelector('[data-basic-preview-output="' + name + '"]');
    const input = name => form.querySelector('[data-basic-preview-input="' + name + '"]');
    const radiusLabel = document.querySelector('[data-basic-radius-label]');
    const miniCard = document.querySelector('[data-basic-preview-card]');
    const countLines = value => String(value || '').split(/\r?\n/).map(line => line.trim()).filter(Boolean).length;

    const sync = () => {
        const title = input('title')?.value.trim() || input('menu')?.value.trim() || 'ชื่อหน้า';
        const kicker = input('kicker')?.value.trim() || 'ข้อมูลพื้นฐาน';
        const intro = input('intro')?.value.trim() || input('summary-text')?.value.trim() || 'ตัวอย่างข้อความนำของหน้า';
        const summaryTitle = input('summary-title')?.value.trim() || 'สรุปหัวข้อ';
        const summaryText = input('summary-text')?.value.trim() || intro;
        const accent = input('accent')?.value || '#1d4ed8';
        const radius = parseInt(input('radius')?.value || '20', 10);
        const highlights = countLines(input('highlights')?.value || '');

        preview.style.setProperty('--preview-accent', accent);
        preview.style.setProperty('--preview-radius', radius + 'px');
        if (miniCard) {
            miniCard.style.setProperty('--preview-accent', accent);
            miniCard.style.setProperty('--preview-radius', radius + 'px');
        }
        if (radiusLabel) {
            radiusLabel.textContent = String(radius);
        }

        if (output('title')) output('title').textContent = title;
        if (output('kicker')) output('kicker').textContent = kicker;
        if (output('intro')) output('intro').textContent = intro.slice(0, 130);
        if (output('summary-title')) output('summary-title').textContent = summaryTitle;
        if (output('summary-text')) output('summary-text').textContent = summaryText.slice(0, 120);
        if (output('highlight-count')) output('highlight-count').textContent = String(highlights);
    };

    form.querySelectorAll('[data-basic-preview-input]').forEach(field => {
        field.addEventListener('input', sync);
        field.addEventListener('change', sync);
    });
    sync();
}

function initReportPagePreview() {
    const form = document.querySelector('[data-report-page-form]');
    const preview = document.querySelector('[data-report-page-preview]');
    if (!form || !preview) {
        return;
    }

    const input = name => form.querySelector('[data-report-preview-input="' + name + '"]');
    const output = name => preview.querySelector('[data-report-preview-output="' + name + '"]');
    const sampleGrid = preview.querySelector('[data-report-preview-grid]');
    const imagePreview = preview.querySelector('[data-report-preview-image]');
    const countLines = value => String(value || '').split(/\r?\n/).map(line => line.trim()).filter(Boolean);

    const sync = () => {
        const accent = input('accent')?.value || '#0d47a1';
        const title = input('intro-title')?.value.trim() || 'หัวข้อเกริ่นนำ';
        const text = input('intro-text')?.value.trim() || 'ข้อความแนะนำของหน้ารายงาน';
        const highlights = countLines(input('highlights')?.value || '');
        const columns = Math.max(1, Math.min(4, parseInt(input('columns')?.value || '3', 10)));
        const imageHeight = Math.max(140, Math.min(360, parseInt(input('image-height')?.value || '200', 10)));
        const radius = Math.max(8, Math.min(32, parseInt(input('radius')?.value || '18', 10)));

        preview.style.setProperty('--preview-accent', accent);
        preview.style.setProperty('--preview-radius', radius + 'px');
        preview.style.setProperty('--preview-image-height', imageHeight + 'px');
        if (sampleGrid) {
            sampleGrid.style.gridTemplateColumns = 'repeat(' + columns + ', minmax(0, 1fr))';
        }
        if (output('intro-title')) output('intro-title').textContent = title;
        if (output('intro-text')) output('intro-text').textContent = text;
        if (output('highlight-count')) output('highlight-count').textContent = String(highlights.length);
        if (output('highlight-list')) {
            output('highlight-list').innerHTML = highlights.slice(0, 4).map(item => '<span>' + escapeHtml(item) + '</span>').join('');
        }
        if (output('columns')) output('columns').textContent = String(columns);
        if (output('image-height')) output('image-height').textContent = imageHeight + 'px';
        if (output('radius')) output('radius').textContent = radius + 'px';
    };

    form.querySelectorAll('[data-report-preview-input]').forEach(field => {
        field.addEventListener('input', sync);
        field.addEventListener('change', sync);
    });

    const heroInput = form.querySelector('input[type="file"][data-report-preview-input="hero-image"]');
    heroInput?.addEventListener('change', () => {
        if (!heroInput.files || !heroInput.files[0] || !imagePreview) {
            return;
        }
        const reader = new FileReader();
        reader.onload = event => {
            imagePreview.innerHTML = '<img src="' + event.target.result + '" alt="">';
        };
        reader.readAsDataURL(heroInput.files[0]);
    });

    sync();
}

function initTelegramTest() {
    const testButton = document.getElementById('telegramTestButton');
    const tokenInput = document.getElementById('telegramBotToken');
    const chatIdInput = document.getElementById('telegramChatId');
    const prefixInput = document.getElementById('telegramMessagePrefix');
    const feedback = document.getElementById('telegramTestFeedback');

    if (!testButton || !tokenInput || !chatIdInput || !feedback) {
        return;
    }

    const endpoint = String(testButton.dataset.endpoint || '').trim();

    const showFeedback = (message, type) => {
        feedback.style.display = message ? 'inline-flex' : 'none';
        feedback.textContent = message || '';
        feedback.style.background = type === 'success' ? 'rgba(34,197,94,0.12)' : 'rgba(239,68,68,0.12)';
        feedback.style.color = type === 'success' ? '#166534' : '#b91c1c';
    };

    testButton.addEventListener('click', async () => {
        showFeedback('', 'success');

        const botToken = tokenInput.value.trim();
        const chatId = chatIdInput.value.trim();
        const prefix = prefixInput ? prefixInput.value.trim() : '';

        if (!botToken || !chatId) {
            showFeedback('กรุณากรอก Telegram Bot Token และ Chat ID ก่อนทดสอบ', 'error');
            return;
        }

        if (!endpoint) {
            showFeedback('ไม่พบปลายทางสำหรับทดสอบ Telegram', 'error');
            return;
        }

        const originalLabel = testButton.innerHTML;
        testButton.disabled = true;
        testButton.innerHTML = '<i data-lucide="loader-circle" style="width:16px;height:16px"></i> กำลังส่งข้อความทดสอบ...';
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: appendAdminCsrfToParams(new URLSearchParams({
                    telegram_bot_token: botToken,
                    telegram_chat_id: chatId,
                    telegram_message_prefix: prefix
                })).toString()
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'ไม่สามารถส่งข้อความทดสอบได้');
            }

            showFeedback(result.message || 'ส่งข้อความทดสอบสำเร็จ', 'success');
        } catch (error) {
            showFeedback(error.message || 'เกิดข้อผิดพลาดในการทดสอบ Telegram', 'error');
        } finally {
            testButton.disabled = false;
            testButton.innerHTML = originalLabel;
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }
    });
}

function initStatusToggle() {
    document.querySelectorAll('.ajax-status-toggle input[type="checkbox"]').forEach(input => {
        input.addEventListener('change', async function() {
            const table = this.dataset.table;
            const id = this.dataset.id;
            const status = this.checked ? 1 : 0;
            const originalState = !this.checked;
            this.disabled = true;
            
            try {
                const result = await runAdminMutation({
                    mutationKey: ['toggle-status', table, id],
                    mutationFn: async () => {
                        const response = await fetch((window.ADMIN_BASE_URL || '') + '/admin/api_toggle_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: appendAdminCsrfToParams(new URLSearchParams({
                                table,
                                id,
                                status
                            })).toString()
                        });
                        return response.json();
                    },
                    invalidateQueries: [['admin-dashboard'], [table]]
                });
                if (!result.success) {
                    alert('ไม่สามารถเปลี่ยนสถานะได้: ' + (result.message || 'Unknown error'));
                    this.checked = originalState;
                } else {
                    const caption = this.closest('label')?.querySelector('[data-status-caption]');
                    if (caption) caption.textContent = status ? 'เผยแพร่' : 'ซ่อนอยู่';
                }
            } catch (err) {
                alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
                this.checked = originalState;
            } finally {
                this.disabled = false;
            }
        });
    });
}

function initSortableLists() {
    document.querySelectorAll('[data-sortable-list]').forEach(list => {
        let draggedRow = null;
        let draggedGroup = null;
        let draggedDepth = 0;
        let didMove = false;

        const isTreeMode = () => list.dataset.sortableMode === 'tree';
        const isGroupedMode = () => list.dataset.sortableMode === 'grouped';

        const getRows = () => Array.from(list.querySelectorAll('tr[data-sortable-id]'));
        const getDepth = row => parseInt(row.dataset.sortDepth || '0', 10);
        const getGroup = row => row.dataset.sortGroup || '__all__';

        const getBlockRows = row => {
            if (!row) {
                return [];
            }

            if (!isTreeMode()) {
                return [row];
            }

            const rows = getRows();
            const startIndex = rows.indexOf(row);
            if (startIndex === -1) {
                return [row];
            }

            const block = [row];
            const baseDepth = getDepth(row);

            for (let index = startIndex + 1; index < rows.length; index++) {
                const candidate = rows[index];
                if (getDepth(candidate) <= baseDepth) {
                    break;
                }
                block.push(candidate);
            }

            return block;
        };

        const clearDragStyles = () => {
            getRows().forEach(row => {
                row.classList.remove('is-dragging', 'is-drop-target');
            });
        };

        const saveOrder = async () => {
            const params = new URLSearchParams();
            params.set('entity', list.dataset.sortableEntity || '');

            let ids = [];
            if (isTreeMode()) {
                ids = getRows()
                    .filter(row => getGroup(row) === draggedGroup && getDepth(row) === draggedDepth)
                    .map(row => row.dataset.sortableId);
                params.set('scope_value', draggedGroup === '__root__' ? '__root__' : draggedGroup);
            } else if (isGroupedMode()) {
                ids = getRows()
                    .filter(row => getGroup(row) === draggedGroup)
                    .map(row => row.dataset.sortableId);
                params.set('scope_value', draggedGroup);
            } else {
                ids = getRows().map(row => row.dataset.sortableId);
            }

            ids.forEach(id => params.append('ids[]', id));
            appendAdminCsrfToParams(params);

            try {
                const response = await fetch((window.ADMIN_BASE_URL || '') + '/admin/api_sort_order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                });
                const result = await response.json();
                if (!result.success) {
                    alert(result.message || 'ไม่สามารถบันทึกลำดับได้');
                }
            } catch (error) {
                alert('เกิดข้อผิดพลาดในการบันทึกลำดับ');
            }

            window.location.reload();
        };

        const bindRow = row => {
            row.draggable = true;
            row.classList.add('sortable-row');

            row.addEventListener('dragstart', event => {
                draggedRow = row;
                draggedGroup = getGroup(row);
                draggedDepth = getDepth(row);
                didMove = false;
                row.classList.add('is-dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', row.dataset.sortableId || '');
            });

            row.addEventListener('dragover', event => {
                if (!draggedRow || row === draggedRow) {
                    return;
                }

                if (isTreeMode()) {
                    if (getGroup(row) !== draggedGroup || getDepth(row) !== draggedDepth) {
                        return;
                    }
                } else if (isGroupedMode() && getGroup(row) !== draggedGroup) {
                    return;
                }

                const draggedBlock = getBlockRows(draggedRow);
                if (draggedBlock.includes(row)) {
                    return;
                }

                event.preventDefault();

                const targetBlock = getBlockRows(row);
                const rect = row.getBoundingClientRect();
                const insertBefore = event.clientY < rect.top + (rect.height / 2);
                const anchor = insertBefore ? targetBlock[0] : targetBlock[targetBlock.length - 1].nextSibling;

                if (anchor === draggedBlock[0] || anchor === draggedBlock[draggedBlock.length - 1]?.nextSibling) {
                    return;
                }

                draggedBlock.forEach(blockRow => {
                    list.insertBefore(blockRow, anchor);
                });

                clearDragStyles();
                row.classList.add('is-drop-target');
                draggedBlock.forEach(blockRow => blockRow.classList.add('is-dragging'));
                didMove = true;
            });

            row.addEventListener('drop', event => {
                if (!draggedRow) {
                    return;
                }
                event.preventDefault();
            });

            row.addEventListener('dragend', async () => {
                clearDragStyles();
                const shouldSave = didMove;
                draggedRow = null;
                if (!shouldSave) {
                    return;
                }
                await saveOrder();
            });
        };

        getRows().forEach(bindRow);
    });
}

function initResponsiveAdmin() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('mobileSidebarToggle');
    const closeButton = document.getElementById('sidebarClose');
    const main = document.querySelector('.admin-main');
    if (!sidebar || !toggle || !closeButton || !main) return;

    const mobile = window.matchMedia('(max-width: 768px)');
    const setOpen = (open, restoreFocus = false) => {
        const visible = open && mobile.matches;
        sidebar.classList.toggle('open', visible);
        document.body.classList.toggle('admin-sidebar-open', visible);
        toggle.setAttribute('aria-expanded', String(visible));
        sidebar.inert = mobile.matches && !visible;
        main.inert = visible;
        if (visible) closeButton.focus();
        if (!visible && restoreFocus) toggle.focus();
    };
    const close = () => setOpen(false, true);
    const toggleSidebar = () => setOpen(!sidebar.classList.contains('open'));

    toggle.addEventListener('click', toggleSidebar);
    closeButton.addEventListener('click', close);
    overlay?.addEventListener('click', close);
    sidebar.addEventListener('click', event => {
        if (mobile.matches && event.target.closest('a')) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) close();
    });
    mobile.addEventListener('change', () => setOpen(false));
    window.toggleSidebar = toggleSidebar;
    setOpen(false);
}

function initAdminNavSearch() {
    const searchInput = document.getElementById('adminNavSearch');
    if (!searchInput) return;

    const groups = Array.from(document.querySelectorAll('[data-nav-group]'));
    const links = Array.from(document.querySelectorAll('[data-nav-search]'));
    const empty = document.getElementById('adminNavEmpty');

    const applyFilter = () => {
        const words = searchInput.value.trim().toLowerCase().split(/\s+/).filter(Boolean);

        links.forEach(link => {
            const haystack = (link.getAttribute('data-nav-search') || '').toLowerCase();
            link.hidden = !words.every(word => haystack.includes(word));
        });

        groups.forEach(group => {
            group.hidden = !group.querySelector('[data-nav-search]:not([hidden])');
        });
        if (empty) empty.hidden = links.some(link => !link.hidden);
    };

    searchInput.addEventListener('input', applyFilter);
    applyFilter();
}

function initTableScroll() {
    document.querySelectorAll('.data-table').forEach(table => {
        let wrapper = table.parentElement;
        if (!wrapper || !wrapper.classList.contains('table-scroll')) {
            wrapper = document.createElement('div');
            wrapper.className = 'table-scroll';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }

        const headers = Array.from(table.querySelectorAll('thead th')).map(header =>
            header.textContent.replace(/\s+/g, ' ').trim()
        );
        const useMobileCards = headers.length >= 4 || table.classList.contains('force-mobile-cards');

        table.classList.toggle('mobile-card-table', useMobileCards);
        wrapper.classList.toggle('has-mobile-cards', useMobileCards);

        table.querySelectorAll('tbody tr').forEach(row => {
            const cells = Array.from(row.children).filter(cell => ['TD', 'TH'].includes(cell.tagName));
            const isEmptyRow = cells.length === 1 && ((cells[0].colSpan || 1) > 1 || cells[0].classList.contains('empty-state'));

            row.classList.toggle('table-empty-row', isEmptyRow);

            cells.forEach((cell, index) => {
                if (isEmptyRow) {
                    cell.dataset.label = '';
                    cell.classList.add('table-empty-cell');
                    return;
                }

                cell.classList.remove('table-empty-cell');
                cell.dataset.label = headers[index] || '';
            });
        });
    });
}

function initFontSizeControls(root = document) {
    root.querySelectorAll('[data-font-size-control]').forEach(control => {
        if (control.dataset.fontSizeReady === '1') {
            return;
        }
        control.dataset.fontSizeReady = '1';

        const valueInput = control.querySelector('.font-size-value');
        const display = control.querySelector('[data-font-size-display]');
        const min = parseInt(control.dataset.min || '10', 10);
        const max = parseInt(control.dataset.max || '40', 10);
        const fallback = parseInt(control.dataset.default || '16', 10);
        const targetSelector = control.dataset.fontSizeTarget || '';
        const scopeSelector = control.dataset.fontSizeScope || '';
        const storageKey = control.dataset.fontSizeStorageKey || '';

        const clamp = value => Math.max(min, Math.min(max, parseInt(value || '0', 10) || fallback));
        const findTarget = () => {
            const scope = scopeSelector ? control.closest(scopeSelector) : control.parentElement;
            if (targetSelector) {
                return (scope || document).querySelector(targetSelector);
            }
            return (scope || control.parentElement || document).querySelector('.form-control');
        };

        const applySize = nextSize => {
            const size = clamp(nextSize);
            if (valueInput) {
                valueInput.value = String(size);
            }
            if (display) {
                display.textContent = size + 'px';
            }

            const target = findTarget();
            if (target) {
                target.style.fontSize = size + 'px';
                target.style.lineHeight = '1.45';
            }
            if (storageKey) {
                try {
                    window.localStorage.setItem(storageKey, String(size));
                } catch (error) {}
            }
        };

        control.querySelectorAll('[data-font-size-step]').forEach(button => {
            button.addEventListener('click', () => {
                const step = parseInt(button.dataset.fontSizeStep || '0', 10);
                applySize(clamp(valueInput?.value) + step);
            });
        });

        valueInput?.addEventListener('change', () => applySize(valueInput.value));
        applySize(valueInput?.value);
    });
}

function initAutoEditorFontSizeControls(root = document) {
    const allowedSelector = [
        'textarea.form-control',
        'input.form-control[type="text"]',
        'input.form-control[type="url"]',
        'input.form-control[type="email"]',
        'input.form-control:not([type])'
    ].join(',');

    root.querySelectorAll('form .card .form-group, .card form .form-group').forEach(group => {
        if (group.closest('[data-no-font-size-controls]')) {
            return;
        }

        if (group.querySelector('[data-font-size-control]')) {
            return;
        }

        const field = Array.from(group.querySelectorAll(allowedSelector)).find(input => {
            const type = String(input.type || 'text').toLowerCase();
            return !input.disabled
                && !input.readOnly
                && !['hidden', 'file', 'color', 'number', 'password', 'checkbox', 'radio', 'submit', 'button'].includes(type)
                && !input.classList.contains('rich-editor');
        });

        if (!field) {
            return;
        }

        const label = group.querySelector('label')?.textContent?.replace(/\s+/g, ' ').trim() || field.name || field.id || 'field';
        const storageKey = 'admin-field-font-size:' + window.location.pathname + ':' + (field.name || field.id || label);
        let savedSize = 15;
        try {
            savedSize = parseInt(window.localStorage.getItem(storageKey) || '15', 10) || 15;
        } catch (error) {}

        const control = document.createElement('div');
        control.className = 'font-size-control font-size-control-soft';
        control.dataset.fontSizeControl = '';
        control.dataset.min = '12';
        control.dataset.max = '28';
        control.dataset.default = '15';
        control.dataset.fontSizeStorageKey = storageKey;
        control.innerHTML = [
            '<input type="hidden" class="font-size-value" value="' + savedSize + '">',
            '<span class="font-size-label">ขนาดช่องกรอก</span>',
            '<div class="font-size-stepper" role="group" aria-label="ปรับขนาดตัวอักษรในช่องกรอก">',
            '<button type="button" class="font-size-button" data-font-size-step="-1" aria-label="ลดขนาดตัวอักษร"><i data-lucide="minus" style="width:14px;height:14px"></i></button>',
            '<span class="font-size-display" data-font-size-display>' + savedSize + 'px</span>',
            '<button type="button" class="font-size-button" data-font-size-step="1" aria-label="เพิ่มขนาดตัวอักษร"><i data-lucide="plus" style="width:14px;height:14px"></i></button>',
            '</div>'
        ].join('');

        field.insertAdjacentElement('afterend', control);
    });

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
}

// Image preview on file input change
function initImagePreview() {
    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        input.addEventListener('change', function() {
            const preview = document.getElementById(this.dataset.preview);
            if (!preview) return;
            
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                    enhanceImagePreviewSurface(preview);
                    updateImagePositionPreview(preview.id);
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    initImagePreviewSurfaces();
}

function updateImagePositionPreview(previewId) {
    const preview = document.getElementById(previewId);
    if (!preview) {
        return;
    }

    const xInput = document.querySelector('[data-image-position-axis="x"][data-image-position-preview="' + previewId + '"]');
    const yInput = document.querySelector('[data-image-position-axis="y"][data-image-position-preview="' + previewId + '"]');
    const x = xInput ? Math.max(0, Math.min(100, parseInt(xInput.value || '50', 10))) : 50;
    const y = yInput ? Math.max(0, Math.min(100, parseInt(yInput.value || '50', 10))) : 50;

    preview.style.setProperty('--image-position-x', x + '%');
    preview.style.setProperty('--image-position-y', y + '%');

    const image = preview.querySelector('img');
    if (image) {
        image.style.objectPosition = x + '% ' + y + '%';
    }

    const xOutput = document.querySelector('[data-image-position-output="x"][data-image-position-preview="' + previewId + '"]')
        || document.querySelector('[data-image-position-output="x"]');
    const yOutput = document.querySelector('[data-image-position-output="y"][data-image-position-preview="' + previewId + '"]')
        || document.querySelector('[data-image-position-output="y"]');
    if (xOutput) xOutput.textContent = x + '%';
    if (yOutput) yOutput.textContent = y + '%';
}

function getImagePositionInputs(preview) {
    if (!preview || !preview.id) {
        return { xInput: null, yInput: null };
    }

    return {
        xInput: document.querySelector('[data-image-position-axis="x"][data-image-position-preview="' + preview.id + '"]'),
        yInput: document.querySelector('[data-image-position-axis="y"][data-image-position-preview="' + preview.id + '"]')
    };
}

function setImagePreviewPosition(preview, x, y) {
    if (!preview) {
        return;
    }

    x = Math.max(0, Math.min(100, Math.round(x)));
    y = Math.max(0, Math.min(100, Math.round(y)));

    const { xInput, yInput } = getImagePositionInputs(preview);
    if (xInput) xInput.value = String(x);
    if (yInput) yInput.value = String(y);

    preview.dataset.previewPositionX = String(x);
    preview.dataset.previewPositionY = String(y);
    preview.style.setProperty('--image-position-x', x + '%');
    preview.style.setProperty('--image-position-y', y + '%');

    const image = preview.querySelector('img');
    if (image) {
        image.style.objectPosition = x + '% ' + y + '%';
    }

    if (preview.id) {
        updateImagePositionPreview(preview.id);
    }
}

function showAdminImageLightbox(src, title) {
    if (!src) {
        return;
    }

    let lightbox = document.querySelector('[data-admin-image-lightbox]');
    if (!lightbox) {
        lightbox = document.createElement('div');
        lightbox.className = 'admin-image-lightbox';
        lightbox.dataset.adminImageLightbox = '';
        lightbox.innerHTML = [
            '<div class="admin-image-lightbox-card">',
            '<button type="button" class="admin-image-lightbox-close" data-admin-image-lightbox-close aria-label="ปิดรูปตัวอย่าง"><i data-lucide="x"></i></button>',
            '<img alt="">',
            '<div class="admin-image-lightbox-caption"></div>',
            '</div>'
        ].join('');
        document.body.appendChild(lightbox);
        lightbox.addEventListener('click', event => {
            if (event.target === lightbox || event.target.closest('[data-admin-image-lightbox-close]')) {
                lightbox.classList.remove('is-open');
            }
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                lightbox.classList.remove('is-open');
            }
        });
    }

    const image = lightbox.querySelector('img');
    const caption = lightbox.querySelector('.admin-image-lightbox-caption');
    image.src = src;
    image.alt = title || 'Preview';
    caption.textContent = title || 'ดูตัวอย่างรูปภาพ';
    lightbox.classList.add('is-open');
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
}

function enhanceImagePreviewSurface(preview) {
    if (!preview) {
        return;
    }
    if (preview.dataset.imagePreviewEnhanced === '1') {
        if (!preview.querySelector('.image-preview-hint')) {
            const hint = document.createElement('span');
            hint.className = 'image-preview-hint';
            const { xInput, yInput } = getImagePositionInputs(preview);
            hint.textContent = preview.classList.contains('is-position-editing')
                ? 'ลากรูปเพื่อเลื่อนตำแหน่ง · Esc เพื่อออก'
                : (xInput && yInput ? 'คลิกดูรูป · ลากเพื่อจัดตำแหน่ง' : 'คลิกเพื่อดูรูปเต็ม');
            preview.appendChild(hint);
        }
        return;
    }
    preview.dataset.imagePreviewEnhanced = '1';
    preview.classList.add('image-preview-enhanced');
    preview.tabIndex = preview.tabIndex >= 0 ? preview.tabIndex : 0;
    preview.setAttribute('role', 'button');
    preview.setAttribute('title', 'คลิกเพื่อดูรูปเต็ม หรือลากเพื่อจัดตำแหน่งรูปเมื่อมีตัวควบคุมตำแหน่ง');

    const hint = document.createElement('span');
    hint.className = 'image-preview-hint';
    preview.appendChild(hint);

    let clickTimer = null;
    let isDragging = false;
    let pointerState = null;
    let suppressNextClick = false;

    const hasPositionControls = () => {
        const { xInput, yInput } = getImagePositionInputs(preview);
        return Boolean(xInput && yInput);
    };

    const setEditingMode = (enabled) => {
        preview.classList.toggle('is-position-editing', enabled);
        hint.textContent = enabled
            ? 'ลากรูปเพื่อเลื่อนตำแหน่ง · Esc เพื่อออก'
            : (hasPositionControls() ? 'คลิกดูรูป · ลากเพื่อจัดตำแหน่ง' : 'คลิกเพื่อดูรูปเต็ม');
    };

    setEditingMode(false);

    const getCurrentPosition = () => {
        const { xInput, yInput } = getImagePositionInputs(preview);
        return {
            x: xInput ? parseInt(xInput.value || '50', 10) : parseInt(preview.dataset.previewPositionX || '50', 10),
            y: yInput ? parseInt(yInput.value || '50', 10) : parseInt(preview.dataset.previewPositionY || '50', 10)
        };
    };

    const updateFromPointer = event => {
        const rect = preview.getBoundingClientRect();
        if (!rect.width || !rect.height) {
            return;
        }
        const x = ((event.clientX - rect.left) / rect.width) * 100;
        const y = ((event.clientY - rect.top) / rect.height) * 100;
        setImagePreviewPosition(preview, x, y);
    };

    preview.addEventListener('click', event => {
        if (suppressNextClick) {
            event.preventDefault();
            suppressNextClick = false;
            return;
        }
        if (preview.classList.contains('is-position-editing') || isDragging || !preview.querySelector('img')) {
            return;
        }
        clearTimeout(clickTimer);
        clickTimer = setTimeout(() => {
            const image = preview.querySelector('img');
            showAdminImageLightbox(image ? image.src : '', image ? image.alt : '');
        }, 180);
    });

    preview.addEventListener('dblclick', event => {
        event.preventDefault();
        clearTimeout(clickTimer);
        if (!preview.querySelector('img')) {
            return;
        }
        setEditingMode(!preview.classList.contains('is-position-editing'));
        const current = getCurrentPosition();
        setImagePreviewPosition(preview, current.x, current.y);
    });

    preview.addEventListener('pointerdown', event => {
        if (!preview.querySelector('img') || !hasPositionControls() || (typeof event.button === 'number' && event.button !== 0)) {
            return;
        }

        event.preventDefault();
        clearTimeout(clickTimer);
        pointerState = {
            id: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            moved: false
        };
        preview.setPointerCapture?.(event.pointerId);
    });

    preview.addEventListener('pointermove', event => {
        if (!pointerState || pointerState.id !== event.pointerId) {
            return;
        }

        const movement = Math.hypot(event.clientX - pointerState.startX, event.clientY - pointerState.startY);
        if (!pointerState.moved && movement < 3) {
            return;
        }

        pointerState.moved = true;
        isDragging = true;
        setEditingMode(true);
        event.preventDefault();
        updateFromPointer(event);
    });

    const stopDragging = event => {
        if (!pointerState || pointerState.id !== event.pointerId) {
            return;
        }

        if (isDragging) {
            updateFromPointer(event);
            suppressNextClick = true;
        }

        isDragging = false;
        pointerState = null;
        preview.releasePointerCapture?.(event.pointerId);
    };

    preview.addEventListener('pointerup', stopDragging);
    preview.addEventListener('pointercancel', stopDragging);
    preview.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            setEditingMode(false);
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            preview.dispatchEvent(new MouseEvent('dblclick', { bubbles: true }));
        }
    });
}

function initImagePreviewSurfaces() {
    document.querySelectorAll('.image-preview, [data-image-position-preview], .cms-image-field-preview').forEach(enhanceImagePreviewSurface);
}

function initImageThumbnailLightboxes() {
    document.querySelectorAll('.data-table img.thumb, .admin-portrait-thumb, .quick-link-favicon-preview-image').forEach(thumbnail => {
        const image = thumbnail.matches('img') ? thumbnail : thumbnail.querySelector('img');
        if (!image) {
            return;
        }
        thumbnail.classList.add('admin-clickable-thumb');
        thumbnail.setAttribute('title', 'คลิกเพื่อดูรูปเต็ม');
        thumbnail.addEventListener('click', () => {
            showAdminImageLightbox(image.src, image.alt || 'ดูตัวอย่างรูปภาพ');
        });
    });
}

function initImagePositionControls() {
    document.querySelectorAll('[data-image-position-axis]').forEach(input => {
        input.addEventListener('input', () => {
            updateImagePositionPreview(input.dataset.imagePositionPreview);
        });
        updateImagePositionPreview(input.dataset.imagePositionPreview);
    });

    document.querySelectorAll('[data-reset-image-position]').forEach(button => {
        button.addEventListener('click', () => {
            const previewId = button.dataset.imagePositionPreview;
            document.querySelectorAll('[data-image-position-preview="' + previewId + '"][data-image-position-axis]').forEach(input => {
                input.value = '50';
            });
            updateImagePositionPreview(previewId);
        });
    });
}

function initMediaSettingsToggles() {
    document.querySelectorAll('[data-media-settings-toggle]').forEach(button => {
        const panelId = button.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;
        const label = button.querySelector('[data-media-settings-label]');
        if (!panel) {
            return;
        }

        button.addEventListener('click', () => {
            const shouldOpen = panel.hidden;
            panel.hidden = !shouldOpen;
            button.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            button.classList.toggle('is-open', shouldOpen);
            if (label) {
                label.textContent = shouldOpen ? 'ปิดตั้งค่า' : 'ตั้งค่า';
            }
        });
    });
}

function initBasicPageTemplates() {
    const templates = {
        section: '<h2>หัวข้อย่อย</h2><p>เขียนรายละเอียดของหัวข้อนี้ให้กระชับ ชัดเจน และแบ่งย่อหน้าเมื่อเนื้อหายาว</p>',
        list: '<h2>ประเด็นที่เกี่ยวข้อง</h2><ul><li>ประเด็นที่หนึ่ง</li><li>ประเด็นที่สอง</li><li>ประเด็นที่สาม</li></ul>',
        table: '<h2>ตารางข้อมูล</h2><table style="width:100%;"><thead><tr><th>หัวข้อ</th><th>รายละเอียด</th></tr></thead><tbody><tr><td>รายการที่ 1</td><td>กรอกรายละเอียด</td></tr><tr><td>รายการที่ 2</td><td>กรอกรายละเอียด</td></tr></tbody></table>'
    };

    document.querySelectorAll('[data-basic-template]').forEach(button => {
        button.addEventListener('click', () => {
            const templateKey = button.dataset.basicTemplate;
            const html = templates[templateKey] || '';
            if (!html) {
                return;
            }

            const editor = typeof tinymce !== 'undefined' ? tinymce.get('basicContentEditor') || tinymce.activeEditor : null;
            if (editor && !editor.removed) {
                editor.insertContent(html);
                editor.focus();
                return;
            }

            const textarea = document.querySelector('textarea[name="content"]');
            if (textarea) {
                textarea.value += (textarea.value.trim() ? '\n\n' : '') + html;
                textarea.focus();
            }
        });
    });
}

// Delete confirmation
function initDeleteConfirm() {
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'คุณแน่ใจหรือไม่ที่จะลบ?')) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('form[data-confirm-form]').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm(this.dataset.confirmForm || 'คุณแน่ใจหรือไม่ที่จะลบ?')) {
                e.preventDefault();
            }
        });
    });
}

// Auto-dismiss alerts after 5 seconds
function initAlertDismiss() {
    document.querySelectorAll('.alert:not([data-persistent-alert])').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'all 0.3s ease';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
}

// Modal functions
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('active');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('active');
}

function escapeHtml(value) {
    return String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function buildAlbumGridMarkup(columns, images) {
    const items = images.map((image, index) => {
        const altText = image.alt || ('album-image-' + (index + 1));
        return [
            '<figure class="album-grid-item">',
            '<img src="' + escapeHtml(image.src) + '" alt="' + escapeHtml(altText) + '" loading="lazy">',
            '</figure>'
        ].join('');
    }).join('');

    return '<div class="image-album-grid cols-' + columns + '">' + items + '</div>';
}

function openAlbumGridPicker(editor, columns, uploadEditorImage) {
    const input = document.createElement('input');
    const maxImages = columns * columns;

    input.type = 'file';
    input.accept = 'image/png,image/jpeg,image/gif,image/webp';
    input.multiple = true;

    input.addEventListener('change', async () => {
        const files = Array.from(input.files || []).filter(file => file.type.startsWith('image/'));
        if (files.length === 0) {
            return;
        }

        const selectedFiles = files.slice(0, maxImages);
        if (files.length > maxImages) {
            alert('รูปแบบ ' + columns + 'x' + columns + ' รองรับสูงสุด ' + maxImages + ' รูป ระบบจะใช้เฉพาะ ' + maxImages + ' รูปแรก');
        }

        editor.setProgressState(true);

        try {
            const uploadedImages = await Promise.all(
                selectedFiles.map(file =>
                    uploadEditorImage(file).then(location => ({
                        src: location,
                        alt: file.name.replace(/\.[^.]+$/, '')
                    }))
                )
            );

            editor.insertContent(buildAlbumGridMarkup(columns, uploadedImages));
        } catch (error) {
            alert(typeof error === 'string' ? error : 'ไม่สามารถสร้างอัลบั้มรูปได้');
        } finally {
            editor.setProgressState(false);
        }
    });

    input.click();
}

// Initialize TinyMCE WYSIWYG Editor
function initTinyMCE() {
    if (typeof tinymce !== 'undefined') {
        const uploadUrl = (window.ADMIN_BASE_URL || '') + '/admin/upload_editor_image.php';
        const uploadEditorImage = (file, progressCallback) => {
            const formData = new FormData();
            formData.append('file', file, file.name || 'image.jpg');
            appendAdminCsrfToFormData(formData);

            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', uploadUrl);
                xhr.responseType = 'json';

                xhr.upload.onprogress = (event) => {
                    if (!event.lengthComputable || typeof progressCallback !== 'function') {
                        return;
                    }
                    progressCallback((event.loaded / event.total) * 100);
                };

                xhr.onload = () => {
                    const response = xhr.response || {};
                    if (xhr.status < 200 || xhr.status >= 300) {
                        reject(response.message || 'ไม่สามารถอัปโหลดรูปภาพได้');
                        return;
                    }

                    if (!response.location) {
                        reject('เซิร์ฟเวอร์ไม่ได้ส่ง URL ของรูปภาพกลับมา');
                        return;
                    }

                    resolve(response.location);
                };

                xhr.onerror = () => reject('การเชื่อมต่อถูกขัดจังหวะระหว่างอัปโหลดรูปภาพ');
                xhr.send(formData);
            });
        };

        tinymce.init({
            selector: 'textarea.rich-editor',
            height: 400,
            menubar: false,
            automatic_uploads: true,
            file_picker_types: 'image',
            images_file_types: 'jpg,jpeg,png,gif,webp',
            paste_data_images: true,
            extended_valid_elements: 'iframe[src|width|height|allow|allowfullscreen|loading|referrerpolicy|title|frameborder|style|class]',
            custom_elements: 'iframe',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
            'bold italic backcolor | alignleft aligncenter ' +
            'alignright alignjustify | bullist numlist outdent indent | ' +
            'removeformat | albumgrid | link image media code | help',
            images_upload_handler: (blobInfo, progress) => uploadEditorImage(blobInfo.blob(), progress),
            file_picker_callback: (callback, value, meta) => {
                if (meta.filetype !== 'image') {
                    return;
                }

                const input = document.createElement('input');
                input.type = 'file';
                input.accept = 'image/png,image/jpeg,image/gif,image/webp';
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    if (!file) {
                        return;
                    }

                    uploadEditorImage(file)
                        .then((location) => {
                            callback(location, { alt: file.name });
                        })
                        .catch((error) => {
                            alert(error);
                        });
                });
                input.click();
            },
            setup: (editor) => {
                editor.ui.registry.addMenuButton('albumgrid', {
                    text: 'อัลบั้มกริด',
                    fetch: (callback) => {
                        callback([
                            {
                                type: 'menuitem',
                                text: 'สร้างกริด 2x2 (สูงสุด 4 รูป)',
                                onAction: () => openAlbumGridPicker(editor, 2, uploadEditorImage)
                            },
                            {
                                type: 'menuitem',
                                text: 'สร้างกริด 3x3 (สูงสุด 9 รูป)',
                                onAction: () => openAlbumGridPicker(editor, 3, uploadEditorImage)
                            },
                            {
                                type: 'menuitem',
                                text: 'สร้างกริด 4x4 (สูงสุด 16 รูป)',
                                onAction: () => openAlbumGridPicker(editor, 4, uploadEditorImage)
                            }
                        ]);
                    }
                });
            },
            content_style: `
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                    font-size: 16px;
                }
                .image-album-grid {
                    display: grid;
                    gap: 12px;
                    margin: 20px 0;
                }
                .image-album-grid.cols-2 {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
                .image-album-grid.cols-3 {
                    grid-template-columns: repeat(3, minmax(0, 1fr));
                }
                .image-album-grid.cols-4 {
                    grid-template-columns: repeat(4, minmax(0, 1fr));
                }
                .album-grid-item {
                    margin: 0;
                    overflow: hidden;
                    border-radius: 14px;
                    background: #eef2f7;
                    aspect-ratio: 1 / 1;
                }
                .album-grid-item img {
                    width: 100%;
                    height: 100%;
                    object-fit: cover;
                    display: block;
                }
            `,
            promotion: false, // Hide upgrade promo
            branding: false // Hide tiny branding
        });
    }
}

// ─── Google Drive Cloud Storage Dropzone, Clipboard & Dynamic Category UX ───
function initGoogleDriveAdminTools() {
    const formatFileSize = (bytes) => {
        if (!bytes || bytes <= 0) return '0 B';
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    };

    // 1. Copy-to-clipboard buttons (Apps Script code & API Secret)
    document.querySelectorAll('[data-copy-target], [data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            let text = btn.dataset.copyText || '';
            if (!text && btn.dataset.copyTarget) {
                const target = document.querySelector(btn.dataset.copyTarget);
                text = target ? (target.value || target.textContent || '') : '';
            }
            if (!text) return;
            const origHtml = btn.innerHTML;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                }
                btn.innerHTML = '✓ คัดลอกแล้ว';
                setTimeout(() => { btn.innerHTML = origHtml; }, 1800);
            } catch (e) {
                btn.innerHTML = 'คัดลอกไม่สำเร็จ';
                setTimeout(() => { btn.innerHTML = origHtml; }, 1800);
            }
        });
    });

    // 2. Drag-and-drop file dropzone + instant preview
    document.querySelectorAll('[data-gdrive-dropzone]').forEach((zone) => {
        const input = zone.querySelector('[data-gdrive-file-input]');
        const preview = zone.querySelector('[data-gdrive-file-preview]');
        const previewImg = zone.querySelector('[data-gdrive-preview-img]');
        const nameEl = zone.querySelector('[data-gdrive-selected-name]');
        const sizeEl = zone.querySelector('[data-gdrive-selected-size]');
        const clearBtn = zone.querySelector('[data-gdrive-clear-file]');
        const isImage = zone.dataset.isImage === '1';
        if (!input) return;

        const updatePreview = () => {
            const file = input.files && input.files[0];
            if (!file) {
                if (preview) preview.hidden = true;
                if (previewImg) { previewImg.hidden = true; previewImg.src = ''; }
                return;
            }
            if (nameEl) nameEl.textContent = file.name;
            if (sizeEl) sizeEl.textContent = formatFileSize(file.size) + ' · พร้อมอัปโหลดเมื่อกดบันทึก';
            if (preview) preview.hidden = false;
            if (previewImg && isImage && file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    previewImg.src = String(ev.target?.result || '');
                    previewImg.hidden = false;
                };
                reader.readAsDataURL(file);
            } else if (previewImg) {
                previewImg.hidden = true;
            }
        };

        input.addEventListener('change', updatePreview);

        ['dragenter', 'dragover'].forEach((evName) => {
            zone.addEventListener(evName, (ev) => {
                ev.preventDefault();
                zone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evName) => {
            zone.addEventListener(evName, (ev) => {
                ev.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });
        zone.addEventListener('drop', (ev) => {
            const files = ev.dataTransfer && ev.dataTransfer.files;
            if (files && files.length > 0) {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                input.files = dt.files;
                updatePreview();
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                updatePreview();
            });
        }
    });

    // 3. Inline "+ เพิ่มหมวดหมู่ใหม่" toggle on forms
    document.querySelectorAll('[data-toggle-new-cat]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.querySelector(btn.dataset.toggleNewCat || '');
            if (!target) return;
            target.hidden = !target.hidden;
            if (!target.hidden) {
                const inp = target.querySelector('input[type="text"]');
                if (inp) inp.focus();
            }
        });
    });

    // 4. Live Drive target folder indicator when switching document category
    const catSelect = document.querySelector('[data-gdrive-cat-select]');
    const targetLink = document.querySelector('[data-gdrive-target-link]');
    if (catSelect && targetLink && window.GDRIVE_CAT_FOLDER_MAP) {
        const updateTargetFolder = () => {
            const val = catSelect.value || '';
            const mapped = window.GDRIVE_CAT_FOLDER_MAP[val];
            if (mapped) {
                targetLink.textContent = mapped.name + ' ↗';
                targetLink.href = mapped.url;
            } else if (val) {
                targetLink.textContent = 'sena_hub / ' + val + ' (สร้างโฟลเดอร์อัตโนมัติ) ↗';
            }
        };
        catSelect.addEventListener('change', updateTargetFolder);
        updateTargetFolder();
    }

    // 5. WAF/ModSecurity-safe extraction of Google Apps Script Deployment ID & Folder ID before POST
    const gdConfigForm = document.querySelector('[data-gdrive-config-form]');
    if (gdConfigForm) {
        const displayInput = document.getElementById('gdriveDeploymentInput');
        const hiddenId = document.getElementById('gdriveDeploymentId');
        const hintEl = document.getElementById('gdriveDeploymentHint');
        const rootInput = document.getElementById('gdriveRootFolderInput');

        const parseDeploymentId = (raw) => {
            const v = String(raw || '').trim();
            if (!v) return '';
            const m = v.match(/\/macros\/s\/([A-Za-z0-9_-]{20,180})\/exec/i);
            if (m) return m[1];
            if (/^[A-Za-z0-9_-]{20,180}$/.test(v)) return v;
            return null;
        };

        const syncDeploymentId = () => {
            if (!displayInput || !hiddenId) return true;
            const parsed = parseDeploymentId(displayInput.value);
            if (parsed === null) {
                hiddenId.value = '';
                if (hintEl) {
                    hintEl.style.color = '#dc2626';
                    hintEl.textContent = 'รูปแบบลิงก์ไม่ถูกต้อง กรุณาวางลิงก์ https://script.google.com/macros/s/AKfycb.../exec หรือรหัส AKfycb...';
                }
                return false;
            }
            hiddenId.value = parsed;
            if (hintEl) {
                if (parsed) {
                    hintEl.style.color = '#15803d';
                    hintEl.innerHTML = '✓ พร้อมส่งรหัส Deployment ID: <code>' + parsed + '</code> (ปลอดภัย ไม่ติด 403 Firewall ของเซิร์ฟเวอร์)';
                } else {
                    hintEl.style.color = 'var(--admin-text-muted)';
                    hintEl.textContent = 'วางลิงก์ Web App เต็มหรือรหัส Deployment ID (AKfycb...)';
                }
            }
            return true;
        };

        if (displayInput) {
            displayInput.addEventListener('input', syncDeploymentId);
            displayInput.addEventListener('change', syncDeploymentId);
        }

        gdConfigForm.addEventListener('submit', (ev) => {
            if (!syncDeploymentId()) {
                ev.preventDefault();
                displayInput?.focus();
                return;
            }
            if (rootInput) {
                const rv = String(rootInput.value || '').trim();
                const fm = rv.match(/drive\.google\.com\/drive\/folders\/([A-Za-z0-9_-]{10,})/i);
                if (fm) rootInput.value = fm[1];
            }
        });
    }
}
