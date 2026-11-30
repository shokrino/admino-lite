(function () {
    'use strict';

    var cfg = window.adminoWelcomePreview || {};
    var tab;
    var frame = 0;
    function field(id) { return document.getElementById('admnl-field-' + id); }
    function value(id, fallback) {
        var el = field(id) || document.querySelector('input[name="settings[' + id + ']"]:checked');
        if (!el) return fallback === undefined ? '' : fallback;
        if (el.type === 'checkbox') return el.checked;
        return typeof el.value === 'string' ? el.value.trim() : (fallback === undefined ? '' : fallback);
    }
    function replacePlaceholders(text) {
        return String(text || '').replace(/\{user_name\}/g, cfg.displayName || '').replace(/\{first_name\}/g, cfg.firstName || cfg.displayName || '').replace(/\{site_name\}/g, cfg.siteName || '');
    }
    function iconClass(icon) {
        var map = { sparkles: 'dashicons-star-filled', rocket: 'dashicons-performance', support: 'dashicons-sos', website: 'dashicons-admin-site-alt3', shield: 'dashicons-shield-alt', code: 'dashicons-editor-code', heart: 'dashicons-heart', user: 'dashicons-admin-users' };
        return map[icon] || map.sparkles;
    }
    function createPreview() {
        if (!tab || tab.querySelector('.admino-welcome-preview-wrap')) return;
        var wrap = document.createElement('div');
        wrap.className = 'admino-welcome-preview-wrap';
        wrap.innerHTML = '<div class="admino-welcome-preview-label"><div><span class="admino-welcome-preview-dot"></span><strong>پیش‌نمایش زنده</strong><small>نمای نزدیک به خروجی واقعی پیشخوان</small></div></div>' +
            '<div class="admino-welcome-preview-stage"><div class="admino-welcome-preview-card"><button type="button" class="admino-welcome-preview-dismiss" tabindex="-1" aria-hidden="true">×</button>' +
            '<div class="admino-welcome-preview-content"><img class="admino-welcome-preview-logo" alt=""><div class="admino-welcome-preview-eyebrow"></div><div class="admino-welcome-preview-title"></div><div class="admino-welcome-preview-description"></div>' +
            '<div class="admino-welcome-preview-actions"><span class="admino-welcome-preview-button admino-welcome-preview-primary"></span><span class="admino-welcome-preview-button admino-welcome-preview-secondary"></span></div></div>' +
            '<div class="admino-welcome-preview-visual"><div class="admino-welcome-preview-ring"></div><div class="admino-welcome-preview-icon"><img class="admino-welcome-preview-custom-icon" alt=""><span class="dashicons"></span></div></div></div></div>' +
            '<p class="admino-welcome-preview-help">تغییرات پیش‌نمایش فوری‌اند؛ برای اعمال روی سایت، تنظیمات را ذخیره کنید.</p>';
        var anchor = tab.querySelector('[data-card="welcome-toggle"]');
        if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(wrap, anchor.nextSibling);
        else tab.insertBefore(wrap, tab.firstChild);
        var logo = wrap.querySelector('.admino-welcome-preview-logo');
        logo.addEventListener('error', function () { logo.classList.remove('is-visible'); });
        var customIcon = wrap.querySelector('.admino-welcome-preview-custom-icon');
        customIcon.addEventListener('error', function () {
            customIcon.classList.remove('is-visible');
            wrap.querySelector('.admino-welcome-preview-icon').classList.remove('has-custom-icon');
            wrap.querySelector('.admino-welcome-preview-icon .dashicons').hidden = false;
        });
    }
    function isDark() {
        return !!cfg.isDark || document.documentElement.classList.contains('admino-theme-dark');
    }
    function resolvedColor(id, lightColor, darkColor) {
        var current = value(id, lightColor) || lightColor;
        return isDark() && current.toLowerCase() === lightColor.toLowerCase() ? darkColor : current;
    }
    function updatePreviewNow() {
        frame = 0;
        if (!tab) return;
        var card = tab.querySelector('.admino-welcome-preview-card');
        var wrap = tab.querySelector('.admino-welcome-preview-wrap');
        if (!card || !wrap) return;
        var enabled = !!value('admino_custom_welcome_box', false);
        wrap.hidden = !enabled;
        var accent = value('welcome_accent_color', '#6f46bb') || '#6f46bb';
        card.style.setProperty('--preview-accent', accent);
        card.style.setProperty('--preview-bg', resolvedColor('welcome_bg_color', '#ffffff', '#171a21'));
        card.style.setProperty('--preview-title', resolvedColor('welcome_title_color', '#101828', '#f5f7fb'));
        card.style.setProperty('--preview-text', resolvedColor('welcome_text_color', '#667085', '#aeb6c5'));
        card.style.setProperty('--preview-border', resolvedColor('welcome_border_color', '#e4e9f1', '#2a303b'));
        card.style.setProperty('--preview-button-text', value('welcome_button_text_color', '#ffffff') || '#ffffff');
        card.style.setProperty('--preview-secondary-bg', resolvedColor('welcome_secondary_bg_color', '#ffffff', '#252a34'));
        card.style.setProperty('--preview-secondary-text', resolvedColor('welcome_secondary_text_color', '#344054', '#f5f7fb'));
        card.style.setProperty('--preview-radius', '16px');
        wrap.classList.toggle('is-disabled', !enabled);
        wrap.classList.toggle('is-dark', isDark());

        var eyebrow = tab.querySelector('.admino-welcome-preview-eyebrow');
        var title = tab.querySelector('.admino-welcome-preview-title');
        var desc = tab.querySelector('.admino-welcome-preview-description');
        eyebrow.textContent = replacePlaceholders(value('welcome_eyebrow', 'ADMINO'));
        title.textContent = replacePlaceholders(value('welcome_title', 'سلام {first_name}، خوش آمدید'));
        desc.textContent = replacePlaceholders(value('welcome_description', ''));
        eyebrow.hidden = !eyebrow.textContent; title.hidden = !title.textContent; desc.hidden = !desc.textContent;

        var pBtn = tab.querySelector('.admino-welcome-preview-primary');
        var sBtn = tab.querySelector('.admino-welcome-preview-secondary');
        pBtn.textContent = value('welcome_primary_text', 'مشاهده سایت');
        sBtn.textContent = value('welcome_secondary_text', '');
        pBtn.hidden = !(pBtn.textContent && value('welcome_primary_url', ''));
        sBtn.hidden = !(sBtn.textContent && value('welcome_secondary_url', ''));

        var logo = tab.querySelector('.admino-welcome-preview-logo');
        var logoUrl = value('welcome_logo', '');
        logo.className = 'admino-welcome-preview-logo logo-' + value('welcome_logo_size', 'medium');
        if (logoUrl) {
            logo.src = logoUrl;
            logo.classList.toggle('is-visible', !(logo.complete && !logo.naturalWidth));
        } else { logo.removeAttribute('src'); }
        var icon = tab.querySelector('.admino-welcome-preview-icon .dashicons');
        var iconWrap = tab.querySelector('.admino-welcome-preview-icon');
        icon.className = 'dashicons ' + iconClass(value('welcome_icon', 'sparkles'));
        var customIcon = tab.querySelector('.admino-welcome-preview-custom-icon');
        var customIconUrl = value('welcome_custom_icon', '');
        customIcon.className = 'admino-welcome-preview-custom-icon';
        if (customIconUrl) {
            customIcon.src = customIconUrl;
            var customIconFailed = customIcon.complete && !customIcon.naturalWidth;
            customIcon.classList.toggle('is-visible', !customIconFailed);
            iconWrap.classList.toggle('has-custom-icon', !customIconFailed);
            icon.hidden = !customIconFailed;
        } else { customIcon.removeAttribute('src'); iconWrap.classList.remove('has-custom-icon'); icon.hidden = false; }
        card.className = 'admino-welcome-preview-card bg-minimal align-right';
        card.classList.toggle('has-border', !!value('welcome_border', true));
        tab.querySelector('.admino-welcome-preview-dismiss').hidden = !value('welcome_allow_dismiss', false);
    }
    function updatePreview() {
        if (frame) window.cancelAnimationFrame(frame);
        frame = window.requestAnimationFrame(updatePreviewNow);
    }
    document.addEventListener('DOMContentLoaded', function () {
        tab = document.querySelector('#admnl-settings [data-section="welcome"]');
        if (!tab) return;
        createPreview(); updatePreviewNow();
        tab.addEventListener('input', updatePreview, true);
        tab.addEventListener('change', updatePreview, true);
    });
}());
