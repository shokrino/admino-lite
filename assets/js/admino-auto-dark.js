(function () {
    'use strict';

    var config = window.AdminoAutoDark || {};
    var timer = 0;
    var observer = null;

    function isNight(date) {
        var hour = (date || new Date()).getHours();
        return hour >= Number(config.startHour || 19) || hour < Number(config.endHour || 7);
    }

    function currentTheme() {
        return isNight() ? 'dark' : 'light';
    }

    function syncEditorFrame(frame, dark) {
        try {
            var frameDocument = frame.contentDocument;
            if (!frameDocument || !frameDocument.head) {
                return;
            }
            var link = frameDocument.getElementById('admino-auto-editor-dark');
            if (dark && !link) {
                link = frameDocument.createElement('link');
                link.id = 'admino-auto-editor-dark';
                link.rel = 'stylesheet';
                link.href = config.editorDarkUrl;
                frameDocument.head.appendChild(link);
            } else if (!dark && link) {
                link.remove();
            }
        } catch (error) {
            // Third-party cross-origin frames are intentionally ignored.
        }
    }

    function syncEditors(dark) {
        var selector = 'iframe[id$="_ifr"], iframe[name="editor-canvas"], .block-editor-iframe__container iframe';
        document.querySelectorAll(selector).forEach(function (frame) {
            syncEditorFrame(frame, dark);
            if (!frame.dataset.adminoAutoDarkBound) {
                frame.dataset.adminoAutoDarkBound = 'true';
                frame.addEventListener('load', function () {
                    syncEditorFrame(frame, currentTheme() === 'dark');
                });
            }
        });
    }

    function setRootTheme(theme) {
        var root = document.documentElement;
        root.classList.toggle('admino-theme-dark', theme === 'dark');
        root.classList.toggle('admino-theme-light', theme === 'light');
    }

    function applyTheme() {
        if (!config.enabled) {
            return;
        }
        var theme = currentTheme();
        var link = document.getElementById('admino-auto-theme-stylesheet');
        var url = theme === 'dark' ? config.darkUrl : config.lightUrl;
        setRootTheme(theme);
        if (link && link.getAttribute('href') !== url) {
            link.setAttribute('href', url);
        }
        syncEditors(theme === 'dark');
        scheduleBoundaryCheck();
    }

    function scheduleBoundaryCheck() {
        window.clearTimeout(timer);
        var now = new Date();
        var boundary = new Date(now);
        if (isNight(now)) {
            boundary.setHours(Number(config.endHour || 7), 0, 1, 0);
            if (now.getHours() >= Number(config.startHour || 19)) {
                boundary.setDate(boundary.getDate() + 1);
            }
        } else {
            boundary.setHours(Number(config.startHour || 19), 0, 1, 0);
        }
        timer = window.setTimeout(applyTheme, Math.max(1000, boundary.getTime() - now.getTime()));
    }

    function observeEditors() {
        if (!config.enabled || !window.MutationObserver || !document.body) {
            return;
        }
        observer = new window.MutationObserver(function () {
            syncEditors(currentTheme() === 'dark');
        });
        observer.observe(document.body, {childList: true, subtree: true});
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (config.enabled) {
            applyTheme();
            observeEditors();
        }
    });

    document.addEventListener('visibilitychange', function () {
        if (config.enabled && !document.hidden) {
            applyTheme();
        }
    });
    window.addEventListener('focus', function () {
        if (config.enabled) {
            applyTheme();
        }
    });
}());
