(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('admino-menu-editor');
        if (!root) return;
        var saved = (window.adminoMenuEditor && window.adminoMenuEditor.saved) || {};
        var folders = root.querySelector('#admino-me-folders');
        var top = root.querySelector('#admino-me-top-list');
        var saveButton = root.querySelector('#admino-me-save');
        var savedSnapshot = '';
        var saveInProgress = false;
        var dragged = null;
        var dropTarget = null;
        var dropPosition = '';

        function setStatus(message, type) {
            var status = root.querySelector('#admino-me-status');
            status.textContent = message || '';
            status.className = 'admino-me-status' + (type ? ' is-' + type : '');
        }

        function setEditorState(enabled) {
            root.classList.toggle('admino-me-disabled', !enabled);
            root.setAttribute('data-editor-enabled', enabled ? 'true' : 'false');
        }

        function moveSaved(container, order) {
            if (!container || !Array.isArray(order)) return;
            var map = {};
            Array.prototype.forEach.call(container.children, function (el) { map[el.getAttribute('data-key')] = el; });
            order.forEach(function (key) { if (map[key]) container.appendChild(map[key]); });
        }
        // Legacy versions used one global order flag. That made a harmless title edit
        // reapply stale menu positions. Only schema-v2, explicitly saved lists move here.
        if (saved.top_order_saved) moveSaved(top, saved.order);
        Array.prototype.forEach.call(root.querySelectorAll('.admino-me-sub-list'), function (list) {
            var parent = list.getAttribute('data-parent');
            if ((saved.submenu_order_saved || {})[parent]) moveSaved(list, (saved.submenu_order || {})[parent]);
        });
        function keys(container) { return container ? Array.prototype.map.call(container.children, function (el) { return el.getAttribute('data-key') || el.getAttribute('data-folder-id'); }) : []; }
        var initialTopOrder = keys(top);
        var initialFolderOrder = keys(folders);
        var initialSubOrders = {};
        Array.prototype.forEach.call(root.querySelectorAll('.admino-me-sub-list'), function (list) { initialSubOrders[list.getAttribute('data-parent')] = keys(list); });
        function sameOrder(a, b) { return a.length === b.length && a.every(function (value, index) { return value === b[index]; }); }

        function clearDropIndicator() {
            if (dropTarget) dropTarget.classList.remove('is-drop-before', 'is-drop-after');
            dropTarget = null;
            dropPosition = '';
        }

        function showTopDropIndicator(clientY) {
            var items = Array.prototype.filter.call(top.children, function (item) { return item !== dragged; });
            var reference = null;
            for (var i = 0; i < items.length; i++) {
                var box = items[i].getBoundingClientRect();
                if (clientY < box.top + box.height / 2) {
                    reference = items[i];
                    break;
                }
            }
            var target = reference || items[items.length - 1];
            var position = reference ? 'before' : 'after';
            if (target === dropTarget && position === dropPosition) return;
            clearDropIndicator();
            if (!target) return;
            dropTarget = target;
            dropPosition = position;
            target.classList.add('is-drop-' + position);
        }

        function announceTopMove(item) {
            var name = item.querySelector('.admino-me-item-name strong');
            var position = Array.prototype.indexOf.call(top.children, item) + 1;
            item.classList.add('is-reordered');
            window.setTimeout(function () { item.classList.remove('is-reordered'); }, 1400);
            setStatus('«' + (name ? name.textContent.trim() : 'آیتم') + '» به جایگاه ' + position + ' منتقل شد؛ برای ثبت نهایی ذخیره کنید.', 'notice');
        }

        // Only the handle is draggable. Inputs remain completely normal and selectable with the mouse.
        root.addEventListener('dragstart', function (event) {
            var handle = event.target.closest('.admino-me-drag');
            if (!handle) return;
            dragged = handle.closest('.admino-me-item, .admino-me-folder');
            if (!dragged) return;
            clearDropIndicator();
            dragged.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', dragged.getAttribute('data-key') || dragged.getAttribute('data-folder-id') || '');
        });
        root.addEventListener('dragend', function () {
            clearDropIndicator();
            if (dragged) dragged.classList.remove('is-dragging');
            dragged = null;
        });
        root.addEventListener('dragover', function (event) {
            var list = event.target.closest('.admino-me-list, #admino-me-folders');
            if (!list || !dragged || dragged.parentNode !== list) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'move';
            if (list === top) showTopDropIndicator(event.clientY);
        });
        root.addEventListener('dragleave', function (event) {
            if (event.target === top && !top.contains(event.relatedTarget)) clearDropIndicator();
        });
        root.addEventListener('drop', function (event) {
            var target = event.target.closest('.admino-me-item, .admino-me-folder');
            var list = event.target.closest('.admino-me-list, #admino-me-folders');
            if (!dragged || !list || dragged.parentNode !== list) return;
            event.preventDefault();
            var previousOrder = keys(list);
            if (list === top) {
                showTopDropIndicator(event.clientY);
                if (dropTarget) list.insertBefore(dragged, dropPosition === 'before' ? dropTarget : dropTarget.nextSibling);
                clearDropIndicator();
            } else if (target && target !== dragged && target.parentNode === list) {
                var box = target.getBoundingClientRect();
                list.insertBefore(dragged, event.clientY < box.top + box.height / 2 ? target : target.nextSibling);
            } else list.appendChild(dragged);
            if (!sameOrder(previousOrder, keys(list))) {
                if (list === top) announceTopMove(dragged);
                else setStatus('ترتیب تغییر کرد؛ برای ثبت نهایی ذخیره کنید.', 'notice');
                updateSaveButton();
            }
        });

        // A keyboard alternative to drag-and-drop: focus a handle and press Alt + ↑/↓.
        root.addEventListener('keydown', function (event) {
            var handle = event.target.closest('.admino-me-drag');
            if (!handle || !event.altKey || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) return;
            var item = handle.closest('.admino-me-item, .admino-me-folder');
            if (!item) return;
            var sibling = event.key === 'ArrowUp' ? item.previousElementSibling : item.nextElementSibling;
            if (!sibling) return;
            event.preventDefault();
            if (event.key === 'ArrowUp') item.parentNode.insertBefore(item, sibling);
            else item.parentNode.insertBefore(sibling, item);
            handle.focus();
            if (item.parentNode === top) announceTopMove(item);
            else setStatus('جایگاه آیتم تغییر کرد؛ برای ثبت نهایی ذخیره کنید.', 'notice');
            updateSaveButton();
        });

        function escapeHtml(value) { return String(value || '').replace(/[&<>"']/g, function (char) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]; }); }
        function folderOptions(selected) {
            var html = '<option value="">بدون پوشه</option>';
            Array.prototype.forEach.call(folders.children, function (folder) {
                var id = folder.getAttribute('data-folder-id');
                var title = folder.querySelector('.admino-me-folder-title').value || 'پوشه جدید';
                html += '<option value="' + escapeHtml(id) + '" ' + (id === selected ? 'selected' : '') + '>' + escapeHtml(title) + '</option>';
            });
            return html;
        }
        function refreshFolderOptions() {
            Array.prototype.forEach.call(root.querySelectorAll('.admino-me-item select.admino-me-folder'), function (select) {
                var selected = select.value;
                var rootLabel = select.closest('.admino-me-sub-list') ? 'زیرمنوی اصلی' : 'منوی اصلی';
                select.innerHTML = '<option value="">' + rootLabel + '</option>' + folderOptions(selected).replace('<option value="">بدون پوشه</option>', '');
                if (select.querySelector('option[value="' + selected.replace(/"/g, '\\"') + '"]')) select.value = selected;
            });
        }
        function imageControlHtml() {
            return '<div class="admino-me-image-control"><input type="hidden" class="admino-me-folder-icon-url" value=""><span class="admino-me-image-preview"><span class="dashicons dashicons-folder"></span></span><button type="button" class="button admino-me-upload-icon">انتخاب آیکون</button><button type="button" class="button admino-me-remove-icon">حذف آیکون</button></div>';
        }
        function defaultIconHtml(control) {
            return '<span class="dashicons ' + (control.closest('.admino-me-folder') ? 'dashicons-folder' : 'dashicons-menu') + '"></span>';
        }
        root.querySelector('#admino-me-add-folder').addEventListener('click', function () {
            var id = 'folder-' + Date.now().toString(36);
            var el = document.createElement('div');
            el.className = 'admino-me-folder';
            el.setAttribute('data-folder-id', id);
            el.innerHTML = '<button type="button" class="admino-me-drag" draggable="true" title="برای جابه‌جایی بکشید؛ برای جابه‌جایی با صفحه‌کلید Alt و جهت بالا یا پایین را بزنید" aria-label="جابه‌جایی پوشه">☷</button><div class="admino-me-folder-main"><input class="admino-me-folder-title" type="text" value="پوشه جدید" placeholder="عنوان پوشه"><small>نام پوشه</small></div>' + imageControlHtml() + '<button type="button" class="button admino-me-delete-folder">حذف پوشه</button>';
            folders.appendChild(el);
            refreshFolderOptions();
            el.querySelector('.admino-me-folder-title').focus();
            setStatus('پوشه جدید اضافه شد؛ برای ثبت نهایی ذخیره کنید.', 'notice');
            updateSaveButton();
        });
        root.addEventListener('click', function (event) {
            if (event.target.classList.contains('admino-me-delete-folder')) {
                var folder = event.target.closest('.admino-me-folder');
                var id = folder.getAttribute('data-folder-id');
                if (!window.confirm('این پوشه حذف شود؟ آیتم‌های داخل آن به محل اصلی خود بازمی‌گردند.')) return;
                Array.prototype.forEach.call(root.querySelectorAll('.admino-me-item select.admino-me-folder'), function (select) { if (select.value === id) select.value = ''; });
                folder.remove();
                refreshFolderOptions();
                setStatus('پوشه حذف شد؛ برای ثبت نهایی ذخیره کنید.', 'notice');
                updateSaveButton();
            }
            if (event.target.classList.contains('admino-me-upload-icon')) {
                var control = event.target.closest('.admino-me-image-control');
                var frame = wp.media({ title: 'انتخاب آیکون منو', button: { text: 'استفاده از این آیکون' }, multiple: false, library: { type: 'image' } });
                frame.on('select', function () {
                    var attachment = frame.state().get('selection').first().toJSON();
                    control.querySelector('input[type="hidden"]').value = attachment.url || '';
                    control.querySelector('.admino-me-image-preview').innerHTML = attachment.url ? '<img src="' + escapeHtml(attachment.url) + '" alt="">' : '<span class="dashicons dashicons-menu"></span>';
                    control.querySelector('.admino-me-image-preview').classList.toggle('has-image', !!attachment.url);
                    updateSaveButton();
                });
                frame.open();
            }
            if (event.target.classList.contains('admino-me-remove-icon')) {
                var removeControl = event.target.closest('.admino-me-image-control');
                removeControl.querySelector('input[type="hidden"]').value = '';
                removeControl.querySelector('.admino-me-image-preview').classList.remove('has-image');
                removeControl.querySelector('.admino-me-image-preview').innerHTML = defaultIconHtml(removeControl);
                updateSaveButton();
            }
        });
        root.addEventListener('input', function (event) {
            if (event.target.classList.contains('admino-me-folder-title')) refreshFolderOptions();
            updateSaveButton();
        });
        root.addEventListener('change', updateSaveButton);
        function collect() {
            var output = { enabled: root.querySelector('#admino-me-enabled').checked, schema_version: 2, top_order_saved: false, folder_order_saved: false, submenu_order_saved: {}, order: [], submenu_order: {}, folder_order: [], items: {}, folders: {} };
            Array.prototype.forEach.call(top.children, function (el) { output.order.push(el.getAttribute('data-key')); });
            Array.prototype.forEach.call(folders.children, function (el) { output.folder_order.push(el.getAttribute('data-folder-id')); });
            Array.prototype.forEach.call(root.querySelectorAll('.admino-me-sub-list'), function (list) {
                var parent = list.getAttribute('data-parent'); output.submenu_order[parent] = [];
                Array.prototype.forEach.call(list.children, function (el) { output.submenu_order[parent].push(el.getAttribute('data-key')); });
            });
            output.top_order_saved = !!saved.top_order_saved || !sameOrder(output.order, initialTopOrder);
            output.folder_order_saved = !!saved.folder_order_saved || !sameOrder(output.folder_order, initialFolderOrder);
            Object.keys(output.submenu_order).forEach(function (parent) {
                output.submenu_order_saved[parent] = !!(saved.submenu_order_saved || {})[parent] || !sameOrder(output.submenu_order[parent], initialSubOrders[parent] || []);
            });
            Array.prototype.forEach.call(root.querySelectorAll('.admino-me-item'), function (el) {
                var title = el.querySelector('.admino-me-title').value.trim();
                if (title === (el.getAttribute('data-default-title') || '')) title = '';
                var icon = el.querySelector('.admino-me-icon-url');
                output.items[el.getAttribute('data-key')] = { title: title, icon: icon ? icon.value : '', folder: (el.querySelector('.admino-me-folder') || {}).value || '' };
            });
            Array.prototype.forEach.call(folders.children, function (el) {
                output.folders[el.getAttribute('data-folder-id')] = { title: el.querySelector('.admino-me-folder-title').value.trim(), icon: el.querySelector('.admino-me-folder-icon-url').value };
            });
            return output;
        }
        function updateSaveButton() {
            saveButton.disabled = saveInProgress || JSON.stringify(collect()) === savedSnapshot;
        }
        saveButton.addEventListener('click', function () {
            if (saveInProgress || saveButton.disabled) return;
            var snapshot = JSON.stringify(collect());
            saveInProgress = true;
            updateSaveButton();
            saveButton.classList.add('is-loading');
            setStatus('در حال ذخیره تنظیمات...', 'loading');
            var body = new URLSearchParams(); body.append('action', 'admino_save_menu_editor'); body.append('security', (window.adminoMenuEditor || {}).nonce || ''); body.append('settings', snapshot);
            fetch((window.adminoMenuEditor || {}).ajaxUrl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString(), credentials: 'same-origin' }).then(function (response) { if (!response.ok) throw new Error('http'); return response.json(); }).then(function (response) {
                if (response.success) savedSnapshot = snapshot;
                setStatus(response.success ? (response.data.message || 'ذخیره شد') : (response.data && response.data.message || 'خطا در ذخیره‌سازی'), response.success ? 'success' : 'error');
            }).catch(function () { setStatus('ارتباط با سرور برقرار نشد؛ دوباره تلاش کنید.', 'error'); }).finally(function () {
                saveInProgress = false;
                saveButton.classList.remove('is-loading');
                updateSaveButton();
            });
        });
        root.querySelector('#admino-me-reset').addEventListener('click', function () {
            if (!window.confirm('همه تغییرات ذخیره‌شده منو حذف و ساختار پیش‌فرض وردپرس بازیابی شود؟')) return;
            var button = this;
            button.disabled = true;
            setStatus('در حال بازنشانی تنظیمات منو...', 'loading');
            var body = new URLSearchParams();
            body.append('action', 'admino_reset_menu_editor');
            body.append('security', (window.adminoMenuEditor || {}).nonce || '');
            fetch((window.adminoMenuEditor || {}).ajaxUrl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString(), credentials: 'same-origin' }).then(function (response) { if (!response.ok) throw new Error('http'); return response.json(); }).then(function (response) {
                if (!response.success) throw new Error('reset');
                setStatus(response.data.message || 'تنظیمات بازنشانی شد.', 'success');
                window.setTimeout(function () { window.location.reload(); }, 500);
            }).catch(function () { setStatus('بازنشانی انجام نشد؛ دوباره تلاش کنید.', 'error'); button.disabled = false; });
        });
        root.querySelector('#admino-me-enabled').addEventListener('change', function () {
            setEditorState(this.checked);
            setStatus('وضعیت ویرایشگر تغییر کرد؛ برای ثبت نهایی ذخیره کنید.', 'notice');
        });
        setEditorState(root.querySelector('#admino-me-enabled').checked);
        refreshFolderOptions();
        savedSnapshot = JSON.stringify(collect());
        updateSaveButton();
    });
}());
