(function () {
    'use strict';
    var cfg = window.adminoRoleManager || {};
    var data = cfg.data || {};
    var root, currentRole = '', working = null, baseline = null, dirty = false, lastFocus = null;
    var nativeOptioninoSubmit = false, roleSaveInProgress = false;
    var busyButtons = [], busyTrigger = null, waitingForOptionino = false;

    function byId(id) { return document.getElementById(id); }
    function esc(value) { return String(value === undefined || value === null ? '' : value).replace(/[&<>'"]/g, function (char) { return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]; }); }
    function clone(value) { return JSON.parse(JSON.stringify(value)); }
    function roleList() { return Object.keys(data.roles || {}).map(function (key) { return data.roles[key]; }).sort(function (a, b) { if (a.protected !== b.protected) return a.protected ? -1 : 1; return a.name.localeCompare(b.name, 'fa'); }); }
    function includes(list, value) { return Array.isArray(list) && list.indexOf(value) !== -1; }
    function controlsLocked() { return !working || !!data.rescueMode || !!working.protected; }
    function rememberContext() {
        try {
            window.sessionStorage.setItem('adminoRmReturn', '1');
            if (currentRole) window.sessionStorage.setItem('adminoRmRole', currentRole);
        } catch (ignore) {}
    }
    function activateHostTab() {
        var host = byId('role_manager_tab');
        if (!host) return;
        document.querySelectorAll('.tabcontent').forEach(function (panel) { panel.style.display = panel === host ? 'block' : 'none'; });
        document.querySelectorAll('.tablinks').forEach(function (button) {
            var target = button.getAttribute('onclick') || '';
            button.classList.toggle('active', target.indexOf("'role_manager_tab'") !== -1 || target.indexOf('"role_manager_tab"') !== -1);
        });
        document.body.classList.add('admino-rm-host-active');
    }
    function hostTabIsActive() {
        var host = byId('role_manager_tab');
        return !!host && window.getComputedStyle(host).display !== 'none';
    }
    function setStatus(message, type) {
        var status = byId('admino-rm-save-status');
        status.textContent = message || '';
        status.className = type ? 'is-' + type : '';
    }
    function setRoleBusy(busy, button) {
        roleSaveInProgress = busy;
        root.setAttribute('aria-busy', busy ? 'true' : 'false');
        var layout = root.querySelector('.admino-rm-layout');
        if (layout) layout.inert = busy;
        var optionino = byId('optionino');
        if (optionino) optionino.classList.toggle('admino-rm-operation-active', busy);
        if (busy) {
            if (button) busyTrigger = button;
            if (busyTrigger) {
                busyTrigger.classList.add('admino-rm-pending-button');
                busyTrigger.setAttribute('aria-busy', 'true');
            }
            var buttons = Array.prototype.slice.call(root.querySelectorAll('button'));
            var form = byId('save-options-optionino');
            if (form) buttons = buttons.concat(Array.prototype.slice.call(form.querySelectorAll('button[type="submit"], input[type="submit"]')));
            buttons.forEach(function (el) {
                if (!busyButtons.some(function (record) { return record.element === el; })) busyButtons.push({element:el, disabled:el.disabled});
                el.disabled = true;
            });
        } else {
            waitingForOptionino = false;
            busyButtons.forEach(function (record) { record.element.disabled = record.disabled; });
            busyButtons = [];
            if (busyTrigger) {
                busyTrigger.classList.remove('admino-rm-pending-button');
                busyTrigger.removeAttribute('aria-busy');
            }
            busyTrigger = null;
            updateDirty();
        }
    }
    function request(action, payload) {
        var body = new URLSearchParams();
        body.append('action', action); body.append('security', cfg.nonce || '');
        Object.keys(payload || {}).forEach(function (key) { body.append(key, payload[key]); });
        return fetch(cfg.ajaxUrl, { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'}, body:body.toString() })
            .then(function (response) { return response.json().then(function (json) { if (!response.ok || !json.success) throw new Error(json && json.data && json.data.message ? json.data.message : 'خطای ناشناخته'); return json.data || {}; }); });
    }
    function resourceDiff(a, b) {
        var keys = {};
        Object.keys(a || {}).concat(Object.keys(b || {})).forEach(function (key) { keys[key] = true; });
        return Object.keys(keys).filter(function (key) { return (a || {})[key] !== (b || {})[key]; }).length;
    }
    function listDiff(a, b) {
        a = (a || []).slice().sort(); b = (b || []).slice().sort();
        var map = {};
        a.concat(b).forEach(function (key) { map[key] = true; });
        return Object.keys(map).filter(function (key) { return includes(a, key) !== includes(b, key); }).length;
    }
    function changeCount() {
        if (!working || !baseline) return 0;
        var count = working.name !== baseline.name ? 1 : 0;
        count += listDiff(working.capabilities, baseline.capabilities);
        count += resourceDiff(working.menus, baseline.menus);
        count += listDiff(working.plugins, baseline.plugins);
        return count;
    }
    function updateDirty() {
        var count = changeCount();
        dirty = count > 0;
        root.classList.toggle('has-unsaved-changes', dirty);
        byId('admino-rm-change-count').textContent = dirty ? count + ' تغییر ذخیره‌نشده' : 'بدون تغییر ذخیره‌نشده';
        byId('admino-rm-discard').disabled = roleSaveInProgress || !dirty;
        if (dirty) setStatus('تغییرات هنوز روی سایت اعمال نشده‌اند.', 'notice');
        else setStatus('', '');
    }
    function renderRoleList(filter) {
        filter = String(filter || '').toLowerCase();
        var roles = roleList().filter(function (role) { return (role.name + ' ' + role.slug).toLowerCase().indexOf(filter) !== -1; });
        byId('admino-rm-role-total').textContent = Object.keys(data.roles || {}).length + ' نقش';
        byId('admino-rm-role-list').innerHTML = roles.map(function (role) {
            var active = role.slug === currentRole;
            return '<button type="button" class="admino-rm-role-item' + (active ? ' is-active' : '') + '" data-role="' + esc(role.slug) + '" role="option" aria-selected="' + (active ? 'true' : 'false') + '">' +
                '<span class="admino-rm-role-mark"><span class="dashicons ' + (role.protected ? 'dashicons-shield' : 'dashicons-groups') + '"></span></span><span><strong>' + esc(role.name) + '</strong><small>' + esc(role.slug) + '</small></span><em>' + role.userCount + '</em></button>';
        }).join('') || '<div class="admino-rm-empty compact">نقشی پیدا نشد.</div>';
    }
    function selectRole(slug, force) {
        if (!data.roles[slug]) return;
        if (!force && dirty && !window.confirm('تغییرات ذخیره‌نشده از بین بروند و نقش دیگری باز شود؟')) return;
        currentRole = slug; baseline = clone(data.roles[slug]); working = clone(data.roles[slug]); dirty = false;
        try { window.sessionStorage.setItem('adminoRmRole', currentRole); } catch (ignore) {}
        renderRoleList(byId('admino-rm-role-search').value); renderAll();
    }
    function setRoleHeader() {
        byId('admino-rm-role-name').value = working.name;
        byId('admino-rm-role-slug').textContent = working.slug;
        byId('admino-rm-role-kind').textContent = working.protected ? 'محافظت‌شده' : (working.managed ? 'سفارشی Admino' : 'ثبت‌شده در وردپرس');
        byId('admino-rm-admin-lock').hidden = !working.protected;
        byId('admino-rm-role-name').disabled = controlsLocked();
        byId('admino-rm-delete-role').hidden = !working.managed || working.protected || includes(data.currentRoles, working.slug);
        byId('admino-rm-clone-role').disabled = !!data.rescueMode || !!working.protected;
    }
    function renderOverview() {
        var enabledCaps = working.capabilities.length;
        var hiddenMenus = Object.keys(working.menus || {}).filter(function (key) { return working.menus[key] === 'hide'; }).length;
        var deniedMenus = Object.keys(working.menus || {}).filter(function (key) { return working.menus[key] === 'deny'; }).length;
        var dangerous = (data.capabilities || []).filter(function (cap) { return cap.dangerous && includes(working.capabilities, cap.key); });
        var risk = dangerous.length > 5 ? 'بالا' : (dangerous.length ? 'متوسط' : 'کم');
        byId('admino-rm-overview').innerHTML = '<div class="admino-rm-summary-grid">' +
            summaryCard('dashicons-admin-users', working.userCount, 'کاربر دارای این نقش', '') +
            summaryCard('dashicons-yes-alt', enabledCaps, 'دسترسی فعال', '') +
            summaryCard('dashicons-hidden', hiddenMenus + deniedMenus, 'صفحه محدودشده', deniedMenus + ' مورد کاملاً مسدود') +
            summaryCard('dashicons-admin-plugins', working.plugins.length, 'افزونه مخفی', '') +
            summaryCard('dashicons-shield-alt', risk, 'سطح دسترسی حساس', dangerous.length + ' قابلیت حساس فعال') + '</div>' +
            '<div class="admino-rm-overview-grid"><article class="admino-rm-info-card"><div class="admino-rm-info-head"><span class="dashicons dashicons-info-outline"></span><div><h3>وضعیت نقش</h3><p>خلاصه قوانین مؤثر این نقش</p></div></div><dl><div><dt>نوع نقش</dt><dd>' + esc(working.protected ? 'سیستمی و محافظت‌شده' : (working.managed ? 'سفارشی ساخته‌شده با Admino' : 'ثبت‌شده توسط وردپرس یا افزونه')) + '</dd></div><div><dt>شناسه فنی</dt><dd><code>' + esc(working.slug) + '</code></dd></div><div><dt>قانون نقش‌های چندگانه</dt><dd>دسترسی مجاز بر محدودیت اولویت دارد</dd></div></dl></article>' +
            '<article class="admino-rm-info-card"><div class="admino-rm-info-head is-warning"><span class="dashicons dashicons-warning"></span><div><h3>دسترسی‌های حساس فعال</h3><p>قبل از واگذاری نقش بررسی شوند</p></div></div><div class="admino-rm-risk-list">' + (dangerous.length ? dangerous.slice(0, 8).map(function (cap) { return '<span>' + esc(cap.label) + '<code>' + esc(cap.key) + '</code></span>'; }).join('') : '<div class="admino-rm-empty compact">دسترسی حساس شناخته‌شده‌ای فعال نیست.</div>') + '</div></article></div>';
    }
    function summaryCard(icon, value, label, note) { return '<article class="admino-rm-summary"><span class="dashicons ' + icon + '"></span><div><strong>' + esc(value) + '</strong><p>' + esc(label) + '</p>' + (note ? '<small>' + esc(note) + '</small>' : '') + '</div></article>'; }
    function renderCapabilityGroups() {
        var query = byId('admino-rm-cap-search').value.toLowerCase();
        var groupFilter = byId('admino-rm-cap-group').value;
        var status = byId('admino-rm-cap-filter').value;
        var groups = {};
        (data.capabilities || []).forEach(function (cap) {
            var enabled = includes(working.capabilities, cap.key);
            if (groupFilter && cap.group !== groupFilter) return;
            if (query && (cap.label + ' ' + cap.key + ' ' + cap.description).toLowerCase().indexOf(query) === -1) return;
            if (status === 'enabled' && !enabled) return;
            if (status === 'disabled' && enabled) return;
            if (status === 'dangerous' && !cap.dangerous) return;
            (groups[cap.group] = groups[cap.group] || []).push(cap);
        });
        byId('admino-rm-cap-count').textContent = working.capabilities.length + ' فعال';
        byId('admino-rm-capabilities').innerHTML = Object.keys(groups).map(function (group) {
            var caps = groups[group];
            return '<section class="admino-rm-group"><header><div><h4>' + esc(group) + '</h4><span>' + caps.length + ' مورد</span></div><button type="button" class="button admino-rm-group-toggle" data-group="' + esc(group) + '"' + (controlsLocked() ? ' disabled' : '') + '>تغییر دسته‌جمعی</button></header><div>' + caps.map(capabilityRow).join('') + '</div></section>';
        }).join('') || '<div class="admino-rm-empty">دسترسی مطابق این فیلتر پیدا نشد.</div>';
    }
    function capabilityRow(cap) {
        var enabled = includes(working.capabilities, cap.key);
        var locked = !!cap.protected && !enabled;
        return '<label class="admino-rm-cap-row' + (cap.dangerous ? ' is-dangerous' : '') + (locked ? ' is-protected' : '') + '"><span class="admino-rm-cap-icon dashicons ' + (locked ? 'dashicons-lock' : (cap.dangerous ? 'dashicons-warning' : 'dashicons-yes-alt')) + '"></span><span class="admino-rm-cap-copy"><strong>' + esc(cap.label) + (locked ? '<em>فقط مدیر کل</em>' : (cap.dangerous ? '<em>حساس</em>' : '')) + '</strong><code>' + esc(cap.key) + '</code><small>' + esc(cap.description) + '</small></span>' + switchHtml('capability', cap.key, enabled, controlsLocked() || locked) + '</label>';
    }
    function switchHtml(type, key, checked, disabled) { return '<span class="admino-rm-switch"><input type="checkbox" data-type="' + type + '" data-key="' + esc(key) + '"' + (checked ? ' checked' : '') + (disabled ? ' disabled' : '') + '><span aria-hidden="true"></span></span>'; }
    function menuObservation(item) {
        return item && item.roleObservations && item.roleObservations[working.slug] ? item.roleObservations[working.slug] : null;
    }
    function menuCapability(item) {
        var observation = menuObservation(item);
        return observation && observation.capability ? observation.capability : (item.capability || 'read');
    }
    function nativeMenuAllowed(item) {
        var observation = menuObservation(item);
        if (observation && observation.present === false) return false;
        return !menuCapability(item) || includes(working.capabilities, menuCapability(item));
    }
    function menuDisplayState(item) {
        var explicit = working.menus[item.key] || 'inherit';
        if (explicit !== 'inherit') return explicit;
        return nativeMenuAllowed(item) ? 'native-allow' : 'native-deny';
    }
    function renderMenus() {
        var query = byId('admino-rm-menu-search').value.toLowerCase();
        var filter = byId('admino-rm-menu-filter').value;
        var items = (data.menus || []).filter(function (item) {
            var displayState = menuDisplayState(item);
            return (!query || (item.title + ' ' + item.slug + ' ' + (item.capability || '')).toLowerCase().indexOf(query) !== -1) && (filter === 'all' || displayState === filter);
        });
        var customRules = Object.keys(working.menus || {}).length;
        byId('admino-rm-menu-count').textContent = customRules + ' قانون سفارشی';
        byId('admino-rm-menus').innerHTML = items.map(function (item) {
            var state = working.menus[item.key] || 'inherit';
            var nativeAllowed = nativeMenuAllowed(item);
            var stateClass = state === 'inherit' ? (nativeAllowed ? 'native-allow' : 'native-deny') : state;
            var inheritLabel = nativeAllowed ? 'پیش‌فرض نقش: مجاز' : 'پیش‌فرض نقش: غیرمجاز';
            var grantLocked = menuCapability(item) === 'manage_options' && !includes(working.capabilities, 'manage_options');
            return '<article class="admino-rm-resource"><span class="admino-rm-resource-icon dashicons dashicons-menu-alt3"></span><div><strong>' + esc(item.title) + '</strong><small><code>' + esc(item.slug) + '</code><span class="admino-rm-menu-cap">' + esc(menuCapability(item)) + '</span></small></div><select data-menu="' + esc(item.key) + '" class="state-' + stateClass + '"' + (controlsLocked() ? ' disabled' : '') + ' aria-label="وضعیت دسترسی ' + esc(item.title) + '"><option value="inherit"' + (state === 'inherit' ? ' selected' : '') + '>' + inheritLabel + '</option><option value="grant"' + (state === 'grant' ? ' selected' : '') + (grantLocked ? ' disabled' : '') + '>مجازسازی</option><option value="hide"' + (state === 'hide' ? ' selected' : '') + '>مخفی</option><option value="deny"' + (state === 'deny' ? ' selected' : '') + '>مسدود</option></select></article>';
        }).join('') || '<div class="admino-rm-empty">صفحه‌ای مطابق این فیلتر پیدا نشد.</div>';
    }
    function renderPlugins() {
        var query = byId('admino-rm-plugin-search').value.toLowerCase();
        var plugins = (data.plugins || []).filter(function (plugin) { return !query || (plugin.name + ' ' + plugin.basename + ' ' + plugin.author).toLowerCase().indexOf(query) !== -1; });
        byId('admino-rm-plugin-count').textContent = working.plugins.length + ' مخفی';
        byId('admino-rm-plugins').innerHTML = plugins.map(function (plugin) {
            var hidden = includes(working.plugins, plugin.basename);
            return '<label class="admino-rm-plugin"><span class="admino-rm-plugin-icon dashicons dashicons-admin-plugins"></span><div><strong>' + esc(plugin.name) + '<em class="' + (plugin.active ? 'is-active' : '') + '">' + (plugin.active ? 'فعال' : 'غیرفعال') + '</em></strong><small>' + esc(plugin.author || 'بدون نام سازنده') + ' · نسخه ' + esc(plugin.version || '—') + '</small><code>' + esc(plugin.basename) + '</code></div><span class="admino-rm-resource-state">' + (hidden ? 'مخفی' : 'نمایش') + '</span>' + switchHtml('plugin', plugin.basename, hidden, controlsLocked()) + '</label>';
        }).join('') || '<div class="admino-rm-empty">افزونه‌ای مطابق جست‌وجو پیدا نشد.</div>';
    }
    function renderHistory() {
        var snapshots = (data.snapshots || []).filter(function (snapshot) { return snapshot.role === working.slug; });
        byId('admino-rm-history').innerHTML = snapshots.map(function (snapshot) {
            return '<article><span class="admino-rm-history-dot"></span><div><strong>' + esc(snapshot.action) + '</strong><p>' + esc(snapshot.date) + ' توسط ' + esc(snapshot.userName || 'مدیر') + '</p><small>' + Object.keys(snapshot.capabilities || {}).filter(function (cap) { return snapshot.capabilities[cap]; }).length + ' دسترسی در این نسخه</small></div><button type="button" class="button admino-rm-restore" data-snapshot="' + esc(snapshot.id) + '"' + (controlsLocked() ? ' disabled' : '') + '><span class="dashicons dashicons-undo"></span>بازیابی</button></article>';
        }).join('') || '<div class="admino-rm-empty">هنوز نسخه‌ای برای این نقش ثبت نشده است.</div>';
    }
    function renderAll() {
        setRoleHeader(); renderOverview(); renderCapabilityGroups(); renderMenus(); renderPlugins(); renderHistory(); updateDirty();
    }
    function toggleInList(list, key, enabled) {
        var index = list.indexOf(key);
        if (enabled && index === -1) list.push(key);
        if (!enabled && index !== -1) list.splice(index, 1);
    }
    function openModal(id) {
        var modal = byId(id); lastFocus = document.activeElement; modal.hidden = false; root.classList.add('has-modal');
        window.setTimeout(function () { var input = modal.querySelector('input,select,button'); if (input) input.focus(); }, 30);
    }
    function closeModal(modal) { modal.hidden = true; root.classList.remove('has-modal'); if (lastFocus) lastFocus.focus(); }
    function populateRoleSelects() {
        var roles = roleList();
        byId('admino-rm-new-base').innerHTML = roles.filter(function (role) { return !role.protected; }).map(function (role) { return '<option value="' + esc(role.slug) + '">' + esc(role.name) + '</option>'; }).join('');
        byId('admino-rm-delete-replacement').innerHTML = roles.map(function (role) { return '<option value="' + esc(role.slug) + '">' + esc(role.name) + '</option>'; }).join('');
    }
    function openCreate(cloneCurrent) {
        populateRoleSelects();
        byId('admino-rm-new-name').value = cloneCurrent && working ? 'کپی ' + working.name : '';
        byId('admino-rm-new-slug').value = '';
        if (working && !working.protected) byId('admino-rm-new-base').value = working.slug;
        openModal('admino-rm-create-modal');
    }
    function submitCreate() {
        var button = byId('admino-rm-create-submit');
        var name = byId('admino-rm-new-name').value.trim(); var slug = byId('admino-rm-new-slug').value.trim(); var base = byId('admino-rm-new-base').value;
        if (!name || !/^[a-z0-9_]+$/.test(slug)) { window.alert('نام نقش و شناسه فنی معتبر وارد کنید.'); return; }
        button.disabled = true; button.classList.add('is-busy');
        request('admino_rm_create_role', {name:name, role:slug, base:base}).then(function (response) { currentRole = response.role || slug; rememberContext(); window.location.reload(); })['catch'](function (error) { window.alert(error.message); button.disabled = false; button.classList.remove('is-busy'); });
    }
    function submitDelete() {
        var replacement = byId('admino-rm-delete-replacement').value;
        if (!window.confirm('کاربران منتقل و نقش «' + working.name + '» حذف شود؟')) return;
        var button = byId('admino-rm-delete-submit'); button.disabled = true;
        request('admino_rm_delete_role', {role:working.slug, replacement:replacement}).then(function () { currentRole = replacement; rememberContext(); window.location.reload(); })['catch'](function (error) { window.alert(error.message); button.disabled = false; });
    }
    function syncMenusFromDom() {
        root.querySelectorAll('[data-menu]').forEach(function (select) {
            var key = select.getAttribute('data-menu');
            if (select.value === 'inherit') delete working.menus[key];
            else working.menus[key] = select.value;
        });
    }
    function saveRole() {
        syncMenusFromDom();
        updateDirty();
        if (!dirty) return Promise.resolve({message:'بدون تغییر نقش'});
        if (controlsLocked()) return Promise.reject(new Error('این نقش قابل تغییر نیست.'));
        if (!working.name) return Promise.reject(new Error('نام نمایشی نقش نمی‌تواند خالی باشد.'));
        setStatus('در حال ذخیره نقش و محدودیت‌های منو…', 'loading');
        var menuRules = Object.keys(working.menus || {}).map(function (key) { return {key:key, state:working.menus[key]}; });
        var requestedMenus = clone(working.menus || {});
        var capabilityChanges = [];
        var capKeys = {};
        (baseline.capabilities || []).concat(working.capabilities || []).forEach(function (key) { capKeys[key] = true; });
        Object.keys(capKeys).forEach(function (key) {
            var before = includes(baseline.capabilities, key), after = includes(working.capabilities, key);
            if (before !== after) capabilityChanges.push({key:key, enabled:after});
        });
        var payload = {role:working.slug, name:working.name, capabilityHash:baseline.capabilityHash || '', capabilityChanges:capabilityChanges, menuRules:menuRules, plugins:working.plugins};
        return request('admino_rm_save_role', {settings:JSON.stringify(payload)}).then(function (response) {
            if (Number(response.menuRuleCount) !== menuRules.length) throw new Error('تعداد قوانین ذخیره‌شده با درخواست برابر نیست؛ انتخاب‌ها حفظ شدند.');
            working.menus = requestedMenus;
            if (Array.isArray(response.capabilities)) working.capabilities = clone(response.capabilities);
            if (response.capabilityHash) working.capabilityHash = response.capabilityHash;
            working.menuGrants = response.menuGrants && typeof response.menuGrants === 'object' ? clone(response.menuGrants) : {};
            if (Array.isArray(response.snapshots)) data.snapshots = clone(response.snapshots);
            baseline = clone(working);
            data.roles[currentRole] = clone(working);
            dirty = false;
            renderAll();
            setStatus(response.message || 'نقش ذخیره شد.', 'success');
            return response;
        });
    }
    function dispatchOptioninoSubmit(form) {
        var submitEvent;
        if (typeof window.Event === 'function') submitEvent = new Event('submit', {bubbles:true, cancelable:true});
        else { submitEvent = document.createEvent('Event'); submitEvent.initEvent('submit', true, true); }
        nativeOptioninoSubmit = true;
        form.dispatchEvent(submitEvent);
    }
    function bindOptioninoSave() {
        var form = byId('save-options-optionino');
        if (!form) return;
        var optionino = byId('optionino');
        if (optionino) {
            new MutationObserver(function () {
                if (waitingForOptionino && !optionino.classList.contains('loading')) setRoleBusy(false);
            }).observe(optionino, {attributes:true, attributeFilter:['class']});
        }
        form.addEventListener('submit', function (event) {
            if (nativeOptioninoSubmit) { nativeOptioninoSubmit = false; return; }
            if (roleSaveInProgress) { event.preventDefault(); event.stopImmediatePropagation(); return; }
            if (!hostTabIsActive()) return;
            syncMenusFromDom();
            updateDirty();
            var button = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
            if (!dirty) {
                waitingForOptionino = true;
                setRoleBusy(true, button);
                setStatus('در حال ذخیره نقش و محدودیت‌های منو…', 'loading');
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            setRoleBusy(true, button);
            var errorText = form.querySelector('.error-text');
            var successText = form.querySelector('.success-text');
            if (errorText) errorText.style.display = 'none';
            if (successText) successText.style.display = 'none';
            saveRole().then(function () {
                // renderAll() replaces history buttons; lock the fresh controls too.
                setRoleBusy(true);
                waitingForOptionino = true;
                dispatchOptioninoSubmit(form);
                if (!optionino || !optionino.classList.contains('loading')) setRoleBusy(false);
            })['catch'](function (error) {
                setRoleBusy(false);
                setStatus(error.message, 'error');
                if (errorText) { errorText.textContent = error.message; errorText.style.display = 'block'; }
            });
        }, true);
    }
    function restoreSnapshot(id, button) {
        if (roleSaveInProgress || controlsLocked()) return;
        if (!window.confirm('دسترسی‌ها و محدودیت‌های این نقش به نسخه انتخاب‌شده بازگردند؟')) return;
        setRoleBusy(true, button);
        setStatus('در حال بازیابی نسخه…', 'loading');
        request('admino_rm_restore_snapshot', {snapshot:id}).then(function (response) {
            // Refresh every role panel from the verified restore response.
            if (!response.restoredRole || response.role !== currentRole || response.restoredRole.slug !== currentRole) throw new Error('بازیابی نقش انجام نشد.');
            data.roles[currentRole] = clone(response.restoredRole);
            if (Array.isArray(response.snapshots)) data.snapshots = clone(response.snapshots);
            selectRole(currentRole, true);
            setRoleBusy(false);
            setStatus(response.message, 'success');
        })['catch'](function (error) { setRoleBusy(false); setStatus(error.message, 'error'); });
    }
    function initFilters() {
        var groups = {};
        (data.capabilities || []).forEach(function (cap) { groups[cap.group] = true; });
        byId('admino-rm-cap-group').innerHTML += Object.keys(groups).sort().map(function (group) { return '<option value="' + esc(group) + '">' + esc(group) + '</option>'; }).join('');
    }
    function bindEvents() {
        root.addEventListener('click', function (event) {
            var roleButton = event.target.closest('.admino-rm-role-item'); if (roleButton) { selectRole(roleButton.getAttribute('data-role')); return; }
            var tab = event.target.closest('.admino-rm-tabs button'); if (tab) { root.querySelectorAll('.admino-rm-tabs button').forEach(function (el) { el.classList.toggle('is-active', el === tab); }); root.querySelectorAll('.admino-rm-panel').forEach(function (el) { el.classList.toggle('is-active', el.getAttribute('data-panel') === tab.getAttribute('data-panel')); }); return; }
            if (event.target.closest('.admino-rm-create-open')) { openCreate(false); return; }
            if (event.target.closest('#admino-rm-clone-role')) { openCreate(true); return; }
            var modalClose = event.target.closest('.admino-rm-modal-close,.admino-rm-modal-cancel'); if (modalClose) { closeModal(modalClose.closest('.admino-rm-modal')); return; }
            var groupButton = event.target.closest('.admino-rm-group-toggle'); if (groupButton && !controlsLocked()) { var group = groupButton.getAttribute('data-group'); var caps = (data.capabilities || []).filter(function (cap) { return cap.group === group && (!cap.protected || includes(working.capabilities, cap.key)); }); var allEnabled = caps.length && caps.every(function (cap) { return includes(working.capabilities, cap.key); }); caps.forEach(function (cap) { toggleInList(working.capabilities, cap.key, !allEnabled); }); renderCapabilityGroups(); updateDirty(); return; }
            var restore = event.target.closest('.admino-rm-restore'); if (restore) { restoreSnapshot(restore.getAttribute('data-snapshot'), restore); }
        });
        root.addEventListener('change', function (event) {
            var input = event.target;
            if (input.matches('[data-type="capability"]')) { toggleInList(working.capabilities, input.getAttribute('data-key'), input.checked); renderOverview(); updateDirty(); }
            if (input.matches('[data-type="plugin"]')) { toggleInList(working.plugins, input.getAttribute('data-key'), input.checked); renderPlugins(); renderOverview(); updateDirty(); }
            if (input.matches('[data-menu]')) { var key=input.getAttribute('data-menu'); if(input.value==='inherit') delete working.menus[key]; else working.menus[key]=input.value; renderMenus(); renderOverview(); updateDirty(); }
        });
        byId('admino-rm-role-name').addEventListener('input', function () { working.name=this.value.trim(); updateDirty(); });
        byId('admino-rm-role-search').addEventListener('input', function () { renderRoleList(this.value); });
        ['admino-rm-cap-search','admino-rm-cap-group','admino-rm-cap-filter'].forEach(function (id) { byId(id).addEventListener(id.indexOf('search')>-1?'input':'change', renderCapabilityGroups); });
        ['admino-rm-menu-search','admino-rm-menu-filter'].forEach(function (id) { byId(id).addEventListener(id.indexOf('search')>-1?'input':'change', renderMenus); });
        byId('admino-rm-plugin-search').addEventListener('input', renderPlugins);
        byId('admino-rm-discard').addEventListener('click', function () { selectRole(currentRole, true); });
        byId('admino-rm-create-submit').addEventListener('click', submitCreate);
        byId('admino-rm-delete-role').addEventListener('click', function () { populateRoleSelects(); Array.prototype.forEach.call(byId('admino-rm-delete-replacement').options, function (option) { option.disabled = option.value === working.slug; }); byId('admino-rm-delete-replacement').value = roleList().filter(function (role) { return role.slug !== working.slug; })[0].slug; openModal('admino-rm-delete-modal'); });
        byId('admino-rm-delete-submit').addEventListener('click', submitDelete);
        root.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.target.closest('.admino-rm-modal') && event.target.tagName !== 'TEXTAREA') event.preventDefault();
        });
        document.addEventListener('click', function (event) {
            var hostTab = event.target.closest('.tablinks');
            if (!hostTab) return;
            var target = hostTab.getAttribute('onclick') || '';
            document.body.classList.toggle('admino-rm-host-active', target.indexOf('role_manager_tab') !== -1);
        });
        document.addEventListener('keydown', function (event) { if(event.key==='Escape'){ var modal=root.querySelector('.admino-rm-modal:not([hidden])'); if(modal) closeModal(modal); } });
        window.addEventListener('beforeunload', function (event) { if(dirty){ event.preventDefault(); event.returnValue=''; } });
    }
    document.addEventListener('DOMContentLoaded', function () {
        root = byId('admino-role-manager'); if (!root || !data.roles) return;
        initFilters(); bindEvents(); bindOptioninoSave(); populateRoleSelects();
        var storedRole = '';
        try {
            storedRole = window.sessionStorage.getItem('adminoRmRole') || '';
            if (window.sessionStorage.getItem('adminoRmReturn') === '1') {
                activateHostTab();
                window.sessionStorage.removeItem('adminoRmReturn');
            }
        } catch (ignore) {}
        var first = data.roles[storedRole] || roleList().filter(function (role) { return !role.protected; })[0] || roleList()[0]; if (first) selectRole(first.slug, true);
        else root.innerHTML = '<div class="admino-rm-empty">هیچ نقش کاربری در وردپرس پیدا نشد.</div>';
    });
}());
