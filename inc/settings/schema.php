<?php
/**
 * Admino settings schema.
 *
 * Tabs hold cards, cards hold field keys. Keys and stored value formats are
 * the same as every earlier Admino release, so existing sites keep their
 * settings untouched.
 *
 * Field: label, type, hint, if (rules, all must match), options, placeholder.
 * Rule:  "key" is true when a switch is on, "key=value" compares the value.
 */
defined( 'ABSPATH' ) || exit;

$admnl_roles = array(
    'all'        => 'همه کاربران',
    'non_admins' => 'همه به‌جز مدیران سایت',
);
foreach ( wp_roles()->roles as $admnl_role_key => $admnl_role ) {
    $admnl_roles[ 'role_' . $admnl_role_key ] = isset( $admnl_role['name'] ) ? translate_user_role( $admnl_role['name'] ) : $admnl_role_key;
}

$admnl_welcome = array( 'admino_custom_welcome_box' );
$admnl_login   = array( 'login_style' );

return array(
    'tabs'   => array(
        'appearance'  => array(
            'title' => 'ظاهر پیشخوان',
            'icon'  => 'palette',
            'cards' => array(
                array(
                    'title'  => 'طرح پیشخوان',
                    'text'   => 'ظاهر کلی پیشخوان و حالت رنگ آن را انتخاب کنید.',
                    'icon'   => 'layout',
                    'fields' => array( 'admin_style', 'admin_style_preset', 'admin_style_type' ),
                ),
                array(
                    'title'  => 'فونت و رنگ',
                    'text'   => 'فونت فارسی و رنگ اصلی که در بخش‌های مختلف پیشخوان دیده می‌شود.',
                    'icon'   => 'type',
                    'fields' => array( 'persian_font', 'admin_color' ),
                ),
                array(
                    'title'  => 'تجربه کاربری',
                    'text'   => 'امکانات کوچکی که کار روزمره در پیشخوان را راحت‌تر می‌کنند.',
                    'icon'   => 'cursor',
                    'fields' => array( 'admino_scroll_top', 'admino_mobile' ),
                ),
            ),
        ),
        'login'       => array(
            'title' => 'صفحه ورود',
            'icon'  => 'login',
            'cards' => array(
                array(
                    'title'  => 'قالب صفحه ورود',
                    'text'   => 'ساختار صفحه ورود وردپرس دست نمی‌خورد؛ فقط ظاهر آن عوض می‌شود.',
                    'icon'   => 'layout',
                    'fields' => array( 'login_style', 'login_preset' ),
                ),
                array(
                    'title'  => 'لوگو',
                    'text'   => 'لوگویی که بالای فرم ورود نمایش داده می‌شود و مقصد کلیک روی آن.',
                    'icon'   => 'image',
                    'fields' => array( 'admin_logo', 'login_logo_home_url' ),
                ),
                array(
                    'title'  => 'پس‌زمینه',
                    'text'   => 'تصویر یا رنگ ثابت پشت فرم ورود.',
                    'icon'   => 'droplet',
                    'if'     => $admnl_login,
                    'fields' => array( 'admin_bg_login_type', 'admin_bg', 'admin_bg_color' ),
                ),
                array(
                    'title'  => 'پیوندهای فرم ورود',
                    'text'   => 'روشن یعنی پیوند زیر فرم ورود نمایش داده می‌شود.',
                    'icon'   => 'link',
                    'if'     => $admnl_login,
                    'fields' => array( 'disable_backtoblog', 'disable_signup_lostpassword', 'disable_wp_language_switcher' ),
                ),
            ),
        ),
        'branding'    => array(
            'title' => 'برند و نوار ابزار',
            'icon'  => 'badge',
            'cards' => array(
                array(
                    'title'  => 'لوگوی نوار مدیریت',
                    'text'   => 'لوگوی وردپرس را بردارید و لوگوی برند خودتان را جایش بگذارید.',
                    'icon'   => 'badge',
                    'fields' => array( 'wl_hide_wp', 'wl_add_logo', 'wl_brand_16', 'wl_brand_url' ),
                ),
                array(
                    'title'  => 'سادگی پیشخوان',
                    'text'   => 'کلیدها و نوشته‌هایی که برای مشتری شما لازم نیستند را پنهان کنید.',
                    'icon'   => 'eye',
                    'fields' => array( 'wl_hide_help', 'wl_hide_screen_options', 'hide_wp_version' ),
                ),
            ),
        ),
        'workflow'    => array(
            'title' => 'ابزارهای کاری',
            'icon'  => 'bolt',
            'cards' => array(
                array(
                    'title'  => 'جستجوی سریع پیشخوان',
                    'text'   => 'صفحات، تنظیمات و افزونه‌ها را با یک میانبر پیدا و باز کنید.',
                    'icon'   => 'search',
                    'fields' => array( 'admino_dashboard_search', 'admino_search_shortcut' ),
                ),
                array(
                    'title'  => 'ویرایشگر',
                    'text'   => 'ویرایشگر نوشته‌ها، برگه‌ها و ابزارک‌ها.',
                    'icon'   => 'pen',
                    'fields' => array( 'classic_editor' ),
                ),
            ),
        ),
        'welcome'     => array(
            'title' => 'باکس خوش‌آمدگویی',
            'icon'  => 'sparkle',
            'cards' => array(
                array(
                    'id'     => 'welcome-toggle',
                    'title'  => 'باکس خوش‌آمدگویی اختصاصی',
                    'text'   => 'یک کارت برندشده بالای صفحه اصلی پیشخوان برای کاربران شما.',
                    'icon'   => 'sparkle',
                    'fields' => array( 'admino_custom_welcome_box' ),
                ),
                array(
                    'title'  => 'محتوا و برندینگ',
                    'text'   => 'متن‌ها، لوگو و هویت اصلی باکس خوش‌آمدگویی.',
                    'icon'   => 'type',
                    'if'     => $admnl_welcome,
                    'fields' => array( 'welcome_eyebrow', 'welcome_title', 'welcome_description', 'welcome_logo', 'welcome_logo_size', 'welcome_icon', 'welcome_custom_icon' ),
                ),
                array(
                    'title'  => 'دکمه‌ها',
                    'text'   => 'مسیرهای مهم را سریع در اختیار کاربر بگذارید.',
                    'icon'   => 'cursor',
                    'if'     => $admnl_welcome,
                    'fields' => array( 'welcome_primary_text', 'welcome_primary_url', 'welcome_primary_target', 'welcome_secondary_text', 'welcome_secondary_url', 'welcome_secondary_target' ),
                ),
                array(
                    'title'  => 'رنگ‌ها و کادر',
                    'text'   => 'رنگ کارت و دکمه‌ها را با هویت برندتان هماهنگ کنید.',
                    'icon'   => 'palette',
                    'if'     => $admnl_welcome,
                    'fields' => array( 'welcome_accent_color', 'welcome_bg_color', 'welcome_title_color', 'welcome_text_color', 'welcome_button_text_color', 'welcome_secondary_bg_color', 'welcome_secondary_text_color', 'welcome_border', 'welcome_border_color' ),
                ),
                array(
                    'title'  => 'نمایش و دسترسی',
                    'text'   => 'چه کسانی باکس را ببینند و آیا بتوانند آن را ببندند.',
                    'icon'   => 'users',
                    'if'     => $admnl_welcome,
                    'fields' => array( 'welcome_role_scope', 'welcome_hide_default_panel', 'welcome_allow_dismiss' ),
                ),
            ),
        ),
        'menu_editor' => array(
            'title' => 'ویرایشگر منو',
            'icon'  => 'menu',
            'panel' => ADMNL_INC . '/admino-menu-editor-ui.php',
        ),
        'roles'       => array(
            'title' => 'نقش‌ها و دسترسی‌ها',
            'icon'  => 'shield',
            'panel' => ADMNL_INC . '/admino-role-manager-ui.php',
        ),
        'custom_css'  => array(
            'title' => 'CSS سفارشی',
            'icon'  => 'code',
            'cards' => array(
                array(
                    'title'  => 'کد CSS سفارشی',
                    'text'   => 'روی سایت، پیشخوان و صفحه ورود اعمال می‌شود. فقط خود کد CSS را بنویسید؛ تگ style لازم نیست.',
                    'icon'   => 'code',
                    'fields' => array( 'admino_custom_css' ),
                ),
            ),
        ),
        'tools'       => array(
            'title' => 'پشتیبان و بازنشانی',
            'icon'  => 'tool',
            'cards' => array(),
        ),
    ),
    'fields' => array(
        // Dashboard.
        'admin_style'                  => array( 'label' => 'استایل اختصاصی پیشخوان', 'type' => 'switch', 'hint' => 'خاموش: پیشخوان با ظاهر پیش‌فرض وردپرس نمایش داده می‌شود.' ),
        'admin_style_preset'           => array( 'label' => 'طرح', 'type' => 'segment', 'if' => array( 'admin_style' ), 'options' => array( 'shokrino' => 'شکرینو', 'minimal' => 'مینیمال', 'glass' => 'شیشه‌ای' ) ),
        'admin_style_type'             => array( 'label' => 'حالت رنگ', 'type' => 'segment', 'hint' => 'در حالت خودکار، پیشخوان از ساعت ۷ تا ۱۹ روشن و از ۱۹ تا ۷ تاریک است؛ بر اساس ساعت دستگاه هر کاربر.', 'if' => array( 'admin_style' ), 'options' => array( 'shokrino' => 'روشن', 'dark' => 'تاریک', 'auto' => 'خودکار' ) ),
        'persian_font'                 => array( 'label' => 'فونت فارسی', 'type' => 'switch', 'hint' => 'فونت شبنم در پیشخوان، نوار مدیریت و صفحه ورود.' ),
        'admin_color'                  => array( 'label' => 'رنگ اصلی', 'type' => 'color', 'hint' => 'رنگ دکمه‌ها، پیوندها و بخش‌های فعال پیشخوان و صفحه ورود.' ),
        'admino_scroll_top'            => array( 'label' => 'دکمه بازگشت به بالا', 'type' => 'switch', 'hint' => 'در صفحه‌های طولانی پیشخوان، گوشه صفحه نمایش داده می‌شود.' ),
        'admino_mobile'                => array( 'label' => 'بهبود نمایش در موبایل', 'type' => 'switch', 'hint' => 'منوی همبرگری، فهرست‌ها و ویرایش محصول در صفحه‌های کوچک مرتب‌تر می‌شوند. نمایش دسکتاپ تغییر نمی‌کند.' ),

        // Login.
        'login_style'                  => array( 'label' => 'استایل اختصاصی صفحه ورود', 'type' => 'switch', 'hint' => 'خاموش: صفحه ورود پیش‌فرض وردپرس نمایش داده می‌شود.' ),
        'login_preset'                 => array( 'label' => 'قالب', 'type' => 'segment', 'if' => $admnl_login, 'options' => array( 'minimal' => 'مینیمال', 'glass' => 'شیشه‌ای', 'gradient' => 'گرادیان متحرک' ) ),
        'admin_logo'                   => array( 'label' => 'لوگوی صفحه ورود', 'type' => 'image', 'hint' => 'خالی بماند، لوگویی بالای فرم نمایش داده نمی‌شود.', 'if' => $admnl_login ),
        'login_logo_home_url'          => array( 'label' => 'کلیک روی لوگو به صفحه اصلی سایت برود', 'type' => 'switch', 'hint' => 'حتی اگر افزونه‌ای مثل پارسی‌دیت مقصد دیگری برای لوگو تعیین کرده باشد.' ),
        'admin_bg_login_type'          => array( 'label' => 'نوع پس‌زمینه', 'type' => 'segment', 'options' => array( 'image' => 'تصویر', 'color' => 'رنگ ثابت' ) ),
        'admin_bg'                     => array( 'label' => 'تصویر پس‌زمینه', 'type' => 'image', 'hint' => 'نسبت ۱۶:۹ و حجم کمتر از ۵۰۰ کیلوبایت پیشنهاد می‌شود.', 'if' => array( 'admin_bg_login_type=image' ) ),
        'admin_bg_color'               => array( 'label' => 'رنگ پس‌زمینه', 'type' => 'color', 'if' => array( 'admin_bg_login_type=color' ) ),
        'disable_backtoblog'           => array( 'label' => 'پیوند «بازگشت به سایت»', 'type' => 'switch' ),
        'disable_signup_lostpassword'  => array( 'label' => 'پیوند «رمز عبورتان را گم کرده‌اید؟»', 'type' => 'switch' ),
        'disable_wp_language_switcher' => array( 'label' => 'انتخاب زبان', 'type' => 'switch', 'hint' => 'فهرست تغییر زبان پایین صفحه ورود.' ),

        // Branding.
        'wl_hide_wp'                   => array( 'label' => 'حذف لوگوی وردپرس', 'type' => 'switch', 'hint' => 'لوگو و منوی وردپرس از گوشه نوار مدیریت برداشته می‌شود.' ),
        'wl_add_logo'                  => array( 'label' => 'لوگوی برند شما', 'type' => 'switch', 'hint' => 'یک آیکون کوچک با پیوند دلخواه به نوار مدیریت اضافه می‌شود.' ),
        'wl_brand_16'                  => array( 'label' => 'آیکون', 'type' => 'image', 'hint' => 'تصویر مربعی؛ در اندازه ۲۰ پیکسل نمایش داده می‌شود.', 'if' => array( 'wl_add_logo' ) ),
        'wl_brand_url'                 => array( 'label' => 'پیوند آیکون', 'type' => 'url', 'hint' => 'نشانی کامل با https؛ خالی بماند، به پیشخوان می‌رود.', 'if' => array( 'wl_add_logo' ) ),
        'wl_hide_help'                 => array( 'label' => 'پنهان کردن کلید «راهنما»', 'type' => 'switch', 'hint' => 'کلید Help بالای صفحه‌های پیشخوان.' ),
        'wl_hide_screen_options'       => array( 'label' => 'پنهان کردن کلید «تنظیمات صفحه»', 'type' => 'switch', 'hint' => 'کلید Screen Options بالای صفحه‌های پیشخوان.' ),
        'hide_wp_version'              => array( 'label' => 'پنهان کردن نسخه وردپرس', 'type' => 'switch', 'hint' => 'شماره نسخه پایین صفحه‌های پیشخوان.' ),

        // Workflow.
        'admino_dashboard_search'      => array( 'label' => 'جستجوی سریع', 'type' => 'switch', 'hint' => 'از نوار مدیریت یا با کلید میانبر باز می‌شود و فقط صفحه‌هایی را نشان می‌دهد که کاربر به آن‌ها دسترسی دارد.' ),
        'admino_search_shortcut'       => array( 'label' => 'کلید میانبر', 'type' => 'select', 'hint' => 'میانبری را انتخاب کنید که با میانبرهای وردپرس و مرورگر تداخل نداشته باشد.', 'if' => array( 'admino_dashboard_search' ), 'options' => array( 'ctrl_alt_k' => 'Ctrl/⌘ + Alt + K', 'ctrl_shift_k' => 'Ctrl/⌘ + Shift + K', 'alt_shift_k' => 'Alt + Shift + K', 'ctrl_k' => 'Ctrl/⌘ + K (میانبر وردپرس)', 'off' => 'بدون میانبر؛ فقط دکمه نوار مدیریت' ) ),
        'classic_editor'               => array( 'label' => 'ویرایشگر کلاسیک', 'type' => 'switch', 'hint' => 'به‌جای ویرایشگر بلوک (گوتنبرگ) برای نوشته‌ها، برگه‌ها و ابزارک‌ها.' ),

        // Welcome box.
        'admino_custom_welcome_box'    => array( 'label' => 'نمایش باکس خوش‌آمدگویی', 'type' => 'switch', 'hint' => 'پیش‌نمایش زنده کارت پایین همین بخش است.' ),
        'welcome_eyebrow'              => array( 'label' => 'متن کوچک بالای عنوان', 'type' => 'text', 'hint' => 'مثلاً نام برند یا استودیو. {site_name} هم پشتیبانی می‌شود.' ),
        'welcome_title'                => array( 'label' => 'عنوان', 'type' => 'text', 'hint' => '{first_name}، {user_name} و {site_name} با مقدار واقعی جایگزین می‌شوند.' ),
        'welcome_description'          => array( 'label' => 'توضیحات', 'type' => 'textarea', 'hint' => 'متن چندخطی کوتاه برای راهنمایی یا معرفی خدمات.' ),
        'welcome_logo'                 => array( 'label' => 'لوگوی برند', 'type' => 'image' ),
        'welcome_logo_size'            => array( 'label' => 'اندازه لوگو', 'type' => 'segment', 'options' => array( 'small' => 'کوچک', 'medium' => 'متوسط', 'large' => 'بزرگ' ) ),
        'welcome_icon'                 => array( 'label' => 'آیکون تزئینی', 'type' => 'select', 'options' => array( 'sparkles' => 'درخشش / خوش‌آمدگویی', 'rocket' => 'راکت', 'support' => 'پشتیبانی', 'website' => 'وب‌سایت', 'shield' => 'امنیت', 'code' => 'کدنویسی', 'heart' => 'قلب', 'user' => 'کاربر' ) ),
        'welcome_custom_icon'          => array( 'label' => 'آیکون سفارشی', 'type' => 'image', 'hint' => 'اختیاری؛ SVG، PNG یا WebP. انتخاب شود، جای آیکون بالا را می‌گیرد.' ),
        'welcome_primary_text'         => array( 'label' => 'متن دکمه اصلی', 'type' => 'text', 'hint' => 'خالی بماند، دکمه نمایش داده نمی‌شود.' ),
        'welcome_primary_url'          => array( 'label' => 'پیوند دکمه اصلی', 'type' => 'url' ),
        'welcome_primary_target'       => array( 'label' => 'باز شدن دکمه اصلی', 'type' => 'segment', 'options' => array( 'same' => 'همین صفحه', 'new' => 'تب جدید' ) ),
        'welcome_secondary_text'       => array( 'label' => 'متن دکمه دوم', 'type' => 'text', 'hint' => 'اختیاری؛ مثلاً «دریافت پشتیبانی».' ),
        'welcome_secondary_url'        => array( 'label' => 'پیوند دکمه دوم', 'type' => 'url', 'hint' => 'متن یا پیوند خالی بماند، دکمه نمایش داده نمی‌شود.' ),
        'welcome_secondary_target'     => array( 'label' => 'باز شدن دکمه دوم', 'type' => 'segment', 'options' => array( 'same' => 'همین صفحه', 'new' => 'تب جدید' ) ),
        'welcome_accent_color'         => array( 'label' => 'رنگ اصلی', 'type' => 'color', 'hint' => 'آیکون، متن بالای عنوان و دکمه اصلی.' ),
        'welcome_bg_color'             => array( 'label' => 'پس‌زمینه کارت', 'type' => 'color' ),
        'welcome_title_color'          => array( 'label' => 'رنگ عنوان', 'type' => 'color' ),
        'welcome_text_color'           => array( 'label' => 'رنگ توضیحات', 'type' => 'color' ),
        'welcome_button_text_color'    => array( 'label' => 'متن دکمه اصلی', 'type' => 'color' ),
        'welcome_secondary_bg_color'   => array( 'label' => 'پس‌زمینه دکمه دوم', 'type' => 'color' ),
        'welcome_secondary_text_color' => array( 'label' => 'متن دکمه دوم', 'type' => 'color' ),
        'welcome_border'               => array( 'label' => 'کادر ظریف دور کارت', 'type' => 'switch' ),
        'welcome_border_color'         => array( 'label' => 'رنگ کادر', 'type' => 'color', 'if' => array( 'welcome_border' ) ),
        'welcome_role_scope'           => array( 'label' => 'نمایش برای', 'type' => 'select', 'options' => $admnl_roles ),
        'welcome_hide_default_panel'   => array( 'label' => 'پنهان کردن خوش‌آمدگویی وردپرس', 'type' => 'switch', 'hint' => 'پنل «به وردپرس خوش آمدید» از صفحه اصلی پیشخوان برداشته می‌شود.' ),
        'welcome_allow_dismiss'        => array( 'label' => 'کاربر بتواند باکس را ببندد', 'type' => 'switch', 'hint' => 'فقط برای حساب خودش؛ با تغییر محتوای باکس دوباره نمایش داده می‌شود.' ),

        // Custom CSS.
        'admino_custom_css'            => array( 'label' => 'کد CSS', 'type' => 'code' ),
    ),
);
