(function () {
    'use strict';

    function selectedValue(name) {
        var checked = document.querySelector('input[name="' + name + '"]:checked');
        if (checked) {
            return String(checked.value);
        }
        var field = document.getElementById(name);
        if (!field) {
            return '';
        }
        return field.type === 'checkbox' ? (field.checked ? 'true' : 'false') : String(field.value || '');
    }

    function setVisible(id, visible) {
        var container = document.getElementById(id);
        if (!container) {
            return;
        }
        var displayValue = visible ? 'flex' : 'none';
        var displayAttribute = visible ? 'true' : 'false';
        if (container.getAttribute('display') !== displayAttribute) {
            container.setAttribute('display', displayAttribute);
        }
        if (container.style.display !== displayValue) {
            container.style.display = displayValue;
        }
    }

    function syncBackgroundFields() {
        var enabled = selectedValue('login_style') === 'true';
        var type = selectedValue('admin_bg_login_type');
        setVisible('container-admin_bg-0', enabled && type === 'image');
        setVisible('container-admin_bg_color-0', enabled && type === 'color');
    }

    var syncScheduled = false;
    function scheduleSync() {
        if (syncScheduled) {
            return;
        }
        syncScheduled = true;
        window.requestAnimationFrame(function () {
            syncScheduled = false;
            syncBackgroundFields();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        syncBackgroundFields();
        var settingsRoot = document.getElementById('optionino') || document.body;
        if (!window.MutationObserver || !settingsRoot) {
            return;
        }
        new window.MutationObserver(scheduleSync).observe(settingsRoot, {
            attributes: true,
            attributeFilter: ['style', 'display'],
            childList: true,
            subtree: true
        });
    });
    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!target || (target.name !== 'login_style' && target.name !== 'admin_bg_login_type' && target.id !== 'login_style')) {
            return;
        }
        window.setTimeout(scheduleSync, 0);
    });
}());
