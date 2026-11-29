/**
 * Admino settings page.
 *
 * Panels (menu editor, role manager) plug into the single save button through
 * window.AdminoSettings.register(id, { isDirty, save }).
 */
(() => {
    'use strict';
    const root = document.getElementById('admnl-settings');
    const form = root && root.querySelector('[data-admnl-form]');
    if (!form) return;
    const config = window.AdminoSettingsConfig || {};
    const feedback = root.querySelector('[data-feedback]');
    const saveButton = root.querySelector('[data-save]');
    const panels = new Map();
    let dirty = false;
    let saving = false;
    let locks = 0;
    let codeEditor = null;

    const say = (text, tone = '') => {
        feedback.className = tone ? 'is-' + tone : '';
        feedback.textContent = text;
    };
    const panelsDirty = () => Array.from(panels.values()).some((panel) => {
        try { return Boolean(panel.isDirty && panel.isDirty()); } catch (error) { return false; }
    });
    const refreshState = () => {
        if (saving) return;
        say(dirty || panelsDirty() ? 'تغییرات ذخیره نشده‌اند.' : '');
    };
    const syncSaveButton = () => { saveButton.disabled = saving || locks > 0; };

    /* Tabs */
    const initCodeEditor = () => {
        const area = root.querySelector('[data-code]');
        if (codeEditor || !area || area.closest('[hidden]')) return;
        if (!config.codeEditor || !window.wp || !window.wp.codeEditor) return;
        const settings = Object.assign({}, config.codeEditor);
        settings.codemirror = Object.assign({}, settings.codemirror || {}, { mode: 'css', lineNumbers: true, lineWrapping: true, indentUnit: 2, tabSize: 2, direction: 'ltr' });
        codeEditor = window.wp.codeEditor.initialize(area, settings);
        codeEditor.codemirror.on('change', () => { dirty = true; refreshState(); });
    };
    const showTab = (id, updateUrl = true) => {
        const target = root.querySelector('[data-section="' + id + '"]');
        if (!target) return;
        root.querySelectorAll('[data-section]').forEach((section) => { section.hidden = section !== target; });
        root.querySelectorAll('[data-tab]').forEach((tab) => {
            if (tab.dataset.tab === id) tab.setAttribute('aria-current', 'page');
            else tab.removeAttribute('aria-current');
        });
        form.classList.toggle('is-wide', target.hasAttribute('data-wide'));
        const nav = root.querySelector('.admnl-tabs');
        const active = nav.querySelector('[aria-current="page"]');
        if (active && nav.scrollWidth > nav.clientWidth) active.scrollIntoView({ block: 'nearest', inline: 'center' });
        form.elements.namedItem('tab').value = id;
        if (updateUrl) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', id);
            url.searchParams.delete('admnl_notice');
            url.searchParams.delete('applied');
            url.searchParams.delete('skipped');
            window.history.replaceState(null, '', url);
        }
        initCodeEditor();
        if (codeEditor && target.querySelector('[data-code]')) codeEditor.codemirror.refresh();
        document.dispatchEvent(new CustomEvent('admnl:tab', { detail: { tab: id } }));
    };
    root.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab], [data-tab-link]');
        if (!tab || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        showTab(tab.dataset.tab || tab.dataset.tabLink);
    });

    /* Conditions: every rule must match ("key" = switch on, "key=value"). */
    const valueOf = (key) => {
        const control = form.elements.namedItem('settings[' + key + ']');
        if (!control) return '';
        if (control instanceof RadioNodeList) {
            const box = Array.from(control).find((input) => input.type === 'checkbox');
            return box ? (box.checked ? '1' : '') : control.value;
        }
        return control.value;
    };
    const conditions = () => {
        root.querySelectorAll('[data-if]').forEach((element) => {
            element.hidden = !element.dataset.if.split(' ').every((rule) => {
                const [key, expected] = rule.split('=');
                return expected === undefined ? valueOf(key) !== '' : valueOf(key) === expected;
            });
        });
    };

    /* Change tracking: events inside panels or standalone tools are not form changes. */
    const outside = (event) => !event.target.closest('[data-admnl-panel], [data-standalone]');
    form.addEventListener('input', (event) => {
        if (!outside(event)) return;
        dirty = true;
        refreshState();
    });
    form.addEventListener('change', (event) => {
        if (!outside(event)) return;
        dirty = true;
        refreshState();
        conditions();
    });
    window.addEventListener('beforeunload', (event) => {
        if (!dirty && !panelsDirty()) return;
        event.preventDefault();
        event.returnValue = '';
    });

    /* Colors: the text field holds the stored value, the swatch mirrors it. */
    const expandHex = (value) => {
        const short = /^#([0-9a-f])([0-9a-f])([0-9a-f])$/i.exec(value);
        if (short) return '#' + short[1] + short[1] + short[2] + short[2] + short[3] + short[3];
        const full = /^#([0-9a-f]{6})([0-9a-f]{2})?$/i.exec(value);
        return full ? '#' + full[1] : '';
    };
    root.querySelectorAll('[data-color]').forEach((box) => {
        const swatch = box.querySelector('[data-color-swatch]');
        const text = box.querySelector('[data-color-text]');
        swatch.addEventListener('input', () => {
            text.value = swatch.value.toLowerCase();
            text.dispatchEvent(new Event('input', { bubbles: true }));
        });
        swatch.addEventListener('change', () => text.dispatchEvent(new Event('change', { bubbles: true })));
        text.addEventListener('input', () => {
            const hex = expandHex(text.value.trim().startsWith('#') ? text.value.trim() : '#' + text.value.trim());
            if (hex) swatch.value = hex.toLowerCase();
        });
    });

    /* Images are stored as URLs, like every earlier Admino release. */
    root.querySelectorAll('[data-media]').forEach((box) => {
        const input = box.querySelector('[data-media-input]');
        const preview = box.querySelector('[data-media-preview]');
        const pick = box.querySelector('[data-media-pick]');
        const clear = box.querySelector('[data-media-clear]');
        let frame = null;
        const render = () => {
            const src = input.value.trim();
            if (src) {
                const image = document.createElement('img');
                image.alt = '';
                image.addEventListener('error', () => preview.replaceChildren(box.querySelector('[data-media-empty]').content.cloneNode(true)), { once: true });
                image.src = src;
                preview.replaceChildren(image);
            } else {
                preview.replaceChildren(box.querySelector('[data-media-empty]').content.cloneNode(true));
            }
            pick.textContent = src ? 'تغییر تصویر' : 'انتخاب تصویر';
            clear.hidden = !src;
        };
        const set = (url) => {
            input.value = url;
            render();
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };
        input.addEventListener('change', render);
        pick.addEventListener('click', () => {
            if (!window.wp || !window.wp.media) {
                say('کتابخانه رسانه بارگیری نشد؛ صفحه را تازه کنید.', 'error');
                return;
            }
            if (!frame) {
                frame = window.wp.media({ title: box.dataset.title, library: { type: 'image' }, multiple: false, button: { text: 'انتخاب تصویر' } });
                frame.on('select', () => set(frame.state().get('selection').first().toJSON().url || ''));
            }
            frame.open();
        });
        clear.addEventListener('click', () => {
            set('');
            pick.focus();
        });
    });

    /* Errors */
    const clearErrors = () => {
        root.querySelectorAll('[aria-invalid="true"]').forEach((input) => input.removeAttribute('aria-invalid'));
        root.querySelectorAll('[data-field-error]').forEach((error) => {
            error.textContent = '';
            error.hidden = true;
        });
    };
    const fieldError = (name, message) => {
        const input = form.elements.namedItem(name);
        const target = input instanceof RadioNodeList ? input[0] : input;
        if (!target || typeof target.focus !== 'function') return;
        const section = target.closest('[data-section]');
        if (section) showTab(section.dataset.section);
        target.setAttribute('aria-invalid', 'true');
        const error = target.closest('.admnl-field__control').querySelector('[data-field-error]');
        if (error) {
            error.textContent = message;
            error.hidden = false;
        }
        target.focus();
    };

    const updateSummary = (summary) => {
        Object.entries(summary || {}).forEach(([key, item]) => {
            const row = root.querySelector('[data-summary="' + key + '"]');
            if (!row) return;
            row.dataset.on = String(Boolean(item[2]));
            row.querySelector('[data-summary-value]').textContent = item[1];
        });
    };

    /* Save: dirty panels first (one after another), then the settings form. */
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (saving || locks > 0) return;
        clearErrors();
        if (codeEditor) codeEditor.codemirror.save();
        saving = true;
        syncSaveButton();
        form.setAttribute('aria-busy', 'true');
        say('در حال ذخیره…');
        let invalid = null;
        try {
            for (const [id, panel] of panels) {
                if (!panel.isDirty || !panel.isDirty()) continue;
                try {
                    await panel.save();
                } catch (error) {
                    showTab(id);
                    throw new Error((error && error.message) || 'ذخیره این بخش انجام نشد.');
                }
            }
            const data = new FormData(form);
            data.set('admnl_async', '1');
            const response = await fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin' });
            const result = await response.json().catch(() => null);
            if (!result || !result.data || typeof result.data.message !== 'string') throw new Error('پاسخی دریافت نشد. اتصال را بررسی کنید و صفحه را تازه کنید.');
            if (!response.ok || !result.success) {
                invalid = result.data;
                throw new Error(result.data.message);
            }
            dirty = false;
            updateSummary(result.data.summary);
            say(result.data.message, 'success');
        } catch (error) {
            say(error.message, 'error');
        } finally {
            saving = false;
            syncSaveButton();
            form.removeAttribute('aria-busy');
            if (invalid && invalid.field) fieldError(invalid.field, invalid.message);
        }
    });

    /* Backup, restore, reset */
    const transfer = root.querySelector('[data-transfer]');
    if (transfer) {
        const file = transfer.querySelector('[data-import-file]');
        const importButton = transfer.querySelector('[data-import]');
        const resetButton = root.querySelector('[data-reset]');
        const output = transfer.querySelector('[data-transfer-feedback]');
        const fail = (message) => {
            output.textContent = message;
            output.hidden = false;
        };
        const send = async (action, nonce, extra = {}) => {
            const data = new FormData();
            data.set('action', action);
            data.set('_wpnonce', nonce);
            Object.entries(extra).forEach(([key, value]) => data.set(key, value));
            const response = await fetch(transfer.dataset.endpoint, { method: 'POST', body: data, credentials: 'same-origin' });
            const result = await response.json().catch(() => null);
            if (!result || !result.success) throw new Error((result && result.data && result.data.message) || 'انجام نشد؛ صفحه را تازه کنید.');
            dirty = false;
            panels.clear();
            window.location.assign(result.data.redirect);
        };
        file.addEventListener('change', () => {
            importButton.disabled = !file.files.length;
            output.hidden = true;
        });
        importButton.addEventListener('click', async () => {
            const picked = file.files[0];
            if (!picked) return;
            if (picked.size > Number(transfer.dataset.max)) {
                fail('حجم فایل بیشتر از حد مجاز است؛ فایل پشتیبان ادمینو چند کیلوبایت بیشتر نیست.');
                return;
            }
            if ((dirty || panelsDirty()) && !window.confirm('تغییرات ذخیره‌نشده این صفحه با بازگردانی از بین می‌روند. ادامه می‌دهید؟')) return;
            importButton.disabled = true;
            try {
                await send(transfer.dataset.importAction, transfer.dataset.importNonce, { payload: await picked.text() });
            } catch (error) {
                fail(error.message);
                importButton.disabled = false;
            }
        });
        resetButton.addEventListener('click', async () => {
            if (!window.confirm('همه تنظیمات این صفحه به حالت پیش‌فرض برمی‌گردد و فقط با فایل پشتیبان قابل برگشت است. ادامه می‌دهید؟')) return;
            resetButton.disabled = true;
            try {
                await send(transfer.dataset.resetAction, transfer.dataset.resetNonce);
            } catch (error) {
                fail(error.message);
                resetButton.disabled = false;
            }
        });
    }

    /* Public API for panels. */
    window.AdminoSettings = {
        register(id, panel) {
            panels.set(id, panel);
            refreshState();
        },
        changed: refreshState,
        showTab,
        isActive: (id) => {
            const section = root.querySelector('[data-section="' + id + '"]');
            return Boolean(section && !section.hidden);
        },
        lock(on) {
            locks = Math.max(0, locks + (on ? 1 : -1));
            syncSaveButton();
        },
    };

    showTab(root.dataset.initialTab, false);
    conditions();
    document.dispatchEvent(new CustomEvent('admnl:ready'));
})();
