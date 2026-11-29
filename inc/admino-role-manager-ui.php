<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="admino-rm<?php echo 'dark' === admnl_options( 'admin_style_type' ) ? ' is-dark' : ''; ?>" id="admino-role-manager" dir="rtl">
    <header class="admino-rm-hero">
        <div class="admino-rm-hero-icon" aria-hidden="true"><span class="dashicons dashicons-shield-alt"></span></div>
        <div class="admino-rm-hero-copy">
            <span class="admino-rm-kicker">ROLE MANAGER</span>
            <h2>مدیریت نقش‌ها و دسترسی‌ها</h2>
            <p>دسترسی‌های وردپرس، منوهای اصلی پیشخوان و نمایش افزونه‌ها را برای هر نقش در یک محیط امن مدیریت کنید.</p>
        </div>
        <button type="button" class="button button-primary admino-rm-create-open"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>ساخت نقش جدید</button>
    </header>

    <?php if ( admino_rm_disabled() ) : ?>
        <div class="admino-rm-rescue" role="alert"><span class="dashicons dashicons-warning"></span><div><strong>Rescue Mode فعال است</strong><p>تمام محدودیت‌های Role Manager موقتاً غیرفعال‌اند. برای فعال‌سازی مجدد، ثابت <code>ADMINO_DISABLE_ROLE_MANAGER</code> را از wp-config.php حذف یا false کنید.</p></div></div>
    <?php endif; ?>

    <div class="admino-rm-layout">
        <aside class="admino-rm-sidebar" aria-label="نقش‌های کاربری">
            <div class="admino-rm-sidebar-head"><div><strong>نقش‌ها</strong><span id="admino-rm-role-total"></span></div><button type="button" class="admino-rm-icon-button admino-rm-create-open" aria-label="افزودن نقش"><span class="dashicons dashicons-plus-alt2"></span></button></div>
            <label class="admino-rm-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" id="admino-rm-role-search" placeholder="جست‌وجوی نقش…" autocomplete="off"></label>
            <div class="admino-rm-role-list" id="admino-rm-role-list" role="listbox" aria-label="انتخاب نقش"></div>
        </aside>

        <main class="admino-rm-main">
            <div class="admino-rm-role-header">
                <div class="admino-rm-role-avatar" aria-hidden="true"><span class="dashicons dashicons-groups"></span></div>
                <div class="admino-rm-role-identity"><label for="admino-rm-role-name">نام نمایشی نقش</label><input type="text" id="admino-rm-role-name" maxlength="80"><div><code id="admino-rm-role-slug"></code><span id="admino-rm-role-kind" class="admino-rm-badge"></span></div></div>
                <div class="admino-rm-role-actions"><button type="button" class="button" id="admino-rm-clone-role"><span class="dashicons dashicons-admin-page"></span>کپی نقش</button><button type="button" class="button admino-rm-danger-button" id="admino-rm-delete-role"><span class="dashicons dashicons-trash"></span>حذف</button></div>
            </div>

            <div class="admino-rm-admin-lock" id="admino-rm-admin-lock" hidden>
                <div><span class="dashicons dashicons-lock"></span><strong>نقش مدیر کل فقط قابل مشاهده است</strong><p>برای محافظت از دسترسی مدیریت سایت، هیچ‌یک از اطلاعات، دسترسی‌ها یا محدودیت‌های این نقش از طریق Admino قابل تغییر یا بازیابی نیست.</p></div>
            </div>

            <nav class="admino-rm-tabs" aria-label="بخش‌های مدیریت نقش">
                <button type="button" class="is-active" data-panel="overview"><span class="dashicons dashicons-chart-bar"></span>نمای کلی</button>
                <button type="button" data-panel="capabilities"><span class="dashicons dashicons-yes-alt"></span>دسترسی‌ها</button>
                <button type="button" data-panel="menus"><span class="dashicons dashicons-menu"></span>پیشخوان و صفحات</button>
                <button type="button" data-panel="plugins"><span class="dashicons dashicons-admin-plugins"></span>افزونه‌ها</button>
                <button type="button" data-panel="history"><span class="dashicons dashicons-backup"></span>تاریخچه</button>
            </nav>

            <section class="admino-rm-panel is-active" data-panel="overview" aria-label="نمای کلی نقش"><div id="admino-rm-overview"></div></section>

            <section class="admino-rm-panel" data-panel="capabilities" aria-label="دسترسی‌های وردپرس">
                <div class="admino-rm-panel-heading"><div><h3>دسترسی‌های وردپرس</h3><p>قابلیت‌های نقش را با عنوان فارسی و نام فنی مدیریت کنید. موارد حساس با هشدار مشخص شده‌اند.</p></div><span class="admino-rm-count" id="admino-rm-cap-count"></span></div>
                <div class="admino-rm-filterbar"><label class="admino-rm-search"><span class="dashicons dashicons-search"></span><input type="search" id="admino-rm-cap-search" placeholder="جست‌وجوی دسترسی…"></label><select id="admino-rm-cap-group" aria-label="گروه دسترسی"><option value="">همه گروه‌ها</option></select><select id="admino-rm-cap-filter" aria-label="وضعیت دسترسی"><option value="all">همه موارد</option><option value="enabled">فقط فعال</option><option value="disabled">فقط غیرفعال</option><option value="dangerous">فقط حساس</option></select></div>
                <div id="admino-rm-capabilities" class="admino-rm-groups"></div>
            </section>

            <section class="admino-rm-panel" data-panel="menus" aria-label="پیشخوان و صفحات">
                <div class="admino-rm-panel-heading"><div><h3>منوهای اصلی پیشخوان</h3></div><span class="admino-rm-count" id="admino-rm-menu-count"></span></div>
                <div class="admino-rm-filterbar"><label class="admino-rm-search"><span class="dashicons dashicons-search"></span><input type="search" id="admino-rm-menu-search" placeholder="جست‌وجوی صفحه یا دسترسی…"></label><select id="admino-rm-menu-filter"><option value="all">همه وضعیت‌ها</option><option value="native-allow">پیش‌فرض مجاز</option><option value="native-deny">پیش‌فرض غیرمجاز</option><option value="grant">مجازشده</option><option value="hide">مخفی</option><option value="deny">مسدود</option></select></div>
                <div id="admino-rm-menus" class="admino-rm-resource-list"></div>
            </section>

            <section class="admino-rm-panel" data-panel="plugins" aria-label="نمایش افزونه‌ها">
                <div class="admino-rm-panel-heading"><div><h3>مخفی‌سازی افزونه‌ها</h3><p>این تنظیم منوها و زیرمنوهای ثبت‌شده توسط افزونه و ردیف آن در فهرست افزونه‌ها را مخفی می‌کند. حالت نمایش، مجوز لازم برای دیدن منوی افزونه را اعطا نمی‌کند؛ افزونه نیز غیرفعال یا دسترسی مستقیم به صفحاتش مسدود نمی‌شود.</p></div><span class="admino-rm-count" id="admino-rm-plugin-count"></span></div>
                <label class="admino-rm-search admino-rm-wide-search"><span class="dashicons dashicons-search"></span><input type="search" id="admino-rm-plugin-search" placeholder="جست‌وجوی افزونه…"></label>
                <div id="admino-rm-plugins" class="admino-rm-plugin-list"></div>
            </section>

            <section class="admino-rm-panel" data-panel="history" aria-label="تاریخچه تغییرات">
                <div class="admino-rm-panel-heading"><div><h3>تاریخچه و بازیابی</h3><p>قبل از هر ذخیره یا حذف، نسخه پشتیبان خودکار ساخته می‌شود. حداکثر ۱۰ نسخه اخیر نگه‌داری می‌شود.</p></div></div>
                <div id="admino-rm-history" class="admino-rm-history"></div>
            </section>
        </main>
    </div>

    <div class="admino-rm-savebar" id="admino-rm-savebar" aria-live="polite">
        <div><span class="admino-rm-save-dot"></span><strong id="admino-rm-change-count">بدون تغییر ذخیره‌نشده</strong><small id="admino-rm-save-status"></small></div>
        <div><span class="admino-rm-save-hint"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span>برای ثبت این نقش از دکمه «ذخیره تغییرات» افزونه استفاده کنید.</span><button type="button" class="button" id="admino-rm-discard">انصراف از تغییرات</button></div>
    </div>

    <div class="admino-rm-modal" id="admino-rm-create-modal" hidden role="dialog" aria-modal="true" aria-labelledby="admino-rm-create-title">
        <div class="admino-rm-modal-card"><button type="button" class="admino-rm-modal-close" aria-label="بستن">×</button><span class="admino-rm-modal-icon dashicons dashicons-groups"></span><h3 id="admino-rm-create-title">ساخت نقش جدید</h3><p>نقش پایه را انتخاب کنید؛ دسترسی‌های آن کپی می‌شود و سپس می‌توانید جزئیات را تغییر دهید.</p><label>نام نمایشی<input type="text" id="admino-rm-new-name" placeholder="مثلاً پشتیبان سایت"></label><label>شناسه فنی<input type="text" id="admino-rm-new-slug" dir="ltr" placeholder="site_support"><small>فقط حروف انگلیسی کوچک، عدد و زیرخط</small></label><label>نقش پایه<select id="admino-rm-new-base"></select></label><div class="admino-rm-modal-actions"><button type="button" class="button admino-rm-modal-cancel">انصراف</button><button type="button" class="button button-primary" id="admino-rm-create-submit">ساخت نقش</button></div></div>
    </div>

    <div class="admino-rm-modal" id="admino-rm-delete-modal" hidden role="dialog" aria-modal="true" aria-labelledby="admino-rm-delete-title">
        <div class="admino-rm-modal-card"><button type="button" class="admino-rm-modal-close" aria-label="بستن">×</button><span class="admino-rm-modal-icon is-danger dashicons dashicons-warning"></span><h3 id="admino-rm-delete-title">حذف نقش سفارشی</h3><p>تمام کاربران این نقش قبل از حذف به نقش جایگزین منتقل می‌شوند. این عملیات در تاریخچه ثبت می‌شود.</p><label>نقش جایگزین<select id="admino-rm-delete-replacement"></select></label><div class="admino-rm-modal-actions"><button type="button" class="button admino-rm-modal-cancel">انصراف</button><button type="button" class="button admino-rm-danger-button" id="admino-rm-delete-submit">انتقال کاربران و حذف</button></div></div>
    </div>

    <noscript><div class="notice notice-error"><p>برای استفاده از مدیریت نقش‌ها، JavaScript باید فعال باشد.</p></div></noscript>
</div>
