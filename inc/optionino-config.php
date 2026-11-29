<?php defined( 'OPTNNO_PATH' ) || exit;
/**
 * Config OPTNNO framework
 * آموزش برنامه نویسی مشابه همین پلاگین در سایت شکرینو
 */
$admino_settings_defaults = admnl_settings_defaults();

OPTNNO::set_tab('admnl_option',array(
    'id' => 'general_settings',
    'title' => 'تنظیمات عمومی',
    'desc' => 'آپشن هایی که در تمامی بخش ها مشترک هستند',
    'svg_logo' => '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15.2a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4z"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.86 2.86-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1.1V21H9.55v-.1A1.7 1.7 0 0 0 8.4 19.4a1.7 1.7 0 0 0-1.88.34l-.06.06-2.86-2.86.06-.06A1.7 1.7 0 0 0 4 15a1.7 1.7 0 0 0-1.5-1H2V10h.5A1.7 1.7 0 0 0 4 9a1.7 1.7 0 0 0-.34-1.88l-.06-.06L6.46 4.2l.06.06A1.7 1.7 0 0 0 8.4 4a1.7 1.7 0 0 0 1-1.5V2h4v.5a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.88-.34l.06-.06 2.86 2.86-.06.06A1.7 1.7 0 0 0 19 8.4a1.7 1.7 0 0 0 1.5 1h.5v4h-.5a1.7 1.7 0 0 0-1.1 1.6z"/></svg>',
    'fields' => array(
        array(
            'id' => 'persian_font',
            'type' => 'switcher',
            'title' => 'نمایش فونت فارسی',
            'desc' => 'فونت های فارسی در پیشخوان نمایش داده شوند یا غیرفعال باشد',
            'default' => $admino_settings_defaults['persian_font'],
        ),
        array(
            'id'      => 'admin_style',
            'type'    => 'switcher',
            'title'   => 'نمایش استایل جذاب پیشخوان',
            'desc'    => 'استایل جدید در پیشخوان نمایش داده شود یا غیرفعال باشد',
            'default' => $admino_settings_defaults['admin_style'],
        ),
        array(
            'id'      => 'admin_style_preset',
            'type'    => 'buttonset',
            'title'   => 'طرح پیشخوان',
            'desc'    => 'ظاهر کلی پیشخوان را انتخاب کنید',
            'options' => array(
                'shokrino' => 'شکرینو',
                'minimal'  => 'مینیمال',
                'glass'    => 'شیشه‌ای',
            ),
            'default' => $admino_settings_defaults['admin_style_preset'],
            'require' => array(
                array('admin_style', '=', true),
            ),
        ),
        array(
            'id'      => 'admin_style_type',
            'type'    => 'buttonset',
            'title'   => 'حالت رنگ',
            'desc'    => 'نحوه نمایش رنگ‌های پیشخوان را انتخاب کنید. در حالت خودکار، پیشخوان از ساعت ۷ تا ۱۹ روشن و از ساعت ۱۹ تا ۷ تاریک می‌شود؛ بر اساس ساعت دستگاه شما.',
            'options' => array(
                'shokrino' => 'روشن',
                'dark'     => 'تاریک',
                'auto'     => 'خودکار',
            ),
            'default' => $admino_settings_defaults['admin_style_type'],
            'require' => array(
                array('admin_style', '=', true),
            ),
        ),
        array(
            'id'      => 'admino_scroll_top',
            'type'    => 'switcher',
            'title'   => 'دکمه بازگشت به بالا',
            'desc'    => 'نمایش دکمه بازگشت به بالای صفحه در تمام صفحات پیشخوان',
            'default' => $admino_settings_defaults['admino_scroll_top'],
        ),
        array(
            'id'      => 'admino_mobile',
            'type'    => 'switcher',
            'title'   => 'بهبود نمایش پیشخوان در موبایل',
            'desc'    => 'بهبود منوی همبرگری، تنظیمات ادمینو، فهرست‌ها و ویرایش محصول در صفحه‌های کوچک. نمایش دسکتاپ تغییر نمی‌کند.',
            'default' => $admino_settings_defaults['admino_mobile'],
        ),
        array(
            'id' => 'login_style',
            'type' => 'switcher',
            'title' => 'نمایش استایل جذاب در صفحه ورود',
            'desc' => 'استایل جدید در صفحه ورود نمایش داده شود یا غیرفعال باشد',
            'default' => $admino_settings_defaults['login_style'],
        ),
        array(
            'id'      => 'login_preset',
            'type'    => 'buttonset',
            'title'   => 'قالب صفحه ورود',
            'desc'    => 'یکی از قالب‌های آماده را برای صفحه ورود وردپرس انتخاب کنید',
            'options' => array(
                'minimal'  => 'مینیمال',
                'glass'    => 'شیشه‌ای',
                'gradient' => 'گرادیان متحرک',
            ),
            'default' => $admino_settings_defaults['login_preset'],
            'require' => array(
                array('login_style', '=', true),
            ),
        ),
        array(
            'id' => 'admin_logo',
            'type' => 'image',
            'title' => 'لوگوی صفحه ورود',
            'desc' => 'لوگویی که در بخش ورود به پیشخوان نمایش داده میشود را انتخاب کنید',
            'default' => $admino_settings_defaults['admin_logo'],
            'require' => array(
                array('login_style', '=', true),
            ),
        ),
        array(
            'id'      => 'login_logo_home_url',
            'type'    => 'switcher',
            'title'   => 'هدایت لوگوی ورود به صفحه اصلی سایت',
            'desc'    => 'با فعال کردن این گزینه، کلیک روی لوگوی صفحه ورود به صفحه اصلی همین سایت هدایت می‌شود؛ حتی اگر افزونه‌ای مانند پارسی‌دیت لینک دیگری تعیین کرده باشد.',
            'default' => $admino_settings_defaults['login_logo_home_url'],
        ),
        array(
            'id'      => 'admin_bg_login_type',
            'type'    => 'buttonset',
            'title'   => 'نوع بک گراند صفحه ورود',
            'desc'    => 'کدام استایل برای بک گراند لود شود',
            'options' => array(
                'image' => 'عکس بک گراند',
                'color'     => 'رنگ ثابت',
            ),
            'default' => $admino_settings_defaults['admin_bg_login_type'],
            'require' => array(
                array('login_style', '=', true),
            ),
        ),
        array(
            'id' => 'admin_bg',
            'type' => 'image',
            'title' => 'عکس زمینه صفحه ورود',
            'desc' => 'زمینه ای که در بخش ورود به پیشخوان نمایش داده میشود را انتخاب کنید. نسبت تصویر 16:9 هست و لطفا از تصاویر با حجم کمتر از 500 کیلوبایت استفاده نمایید',
            'default' => $admino_settings_defaults['admin_bg'],
            'require' => array('admin_bg_login_type', '=', 'image'),
        ),
        array(
            'id' => 'admin_bg_color',
            'type' => 'color',
            'title' => 'رنگ زمینه صفحه ورود',
            'desc' => 'زمینه صفحه ورود بصورت یکپارچه به این رنگ خواهد بود',
            'default' => $admino_settings_defaults['admin_bg_color'],
            'require' => array('admin_bg_login_type', '=', 'color'),
        ),
        array(
            'id' => 'disable_backtoblog',
            'type' => 'switcher',
            'title' => 'نمایش کلید بازگشت به صفحه اصلی',
            'desc' => 'با خاموش کردن این گزینه کلید مورد نظر حذف خواهد شد',
            'default' => $admino_settings_defaults['disable_backtoblog'],
            'require' => array(
                array('login_style', '=', true),
            ),
        ),
        array(
            'id' => 'disable_signup_lostpassword',
            'type' => 'switcher',
            'title' => 'نمایش کلید فراموشی رمزعبور',
            'desc' => 'با خاموش کردن این گزینه کلید مورد نظر حذف خواهد شد',
            'default' => $admino_settings_defaults['disable_signup_lostpassword'],
            'require' => array(
                array('login_style', '=', true),
            ),
        ),
        array(
            'id' => 'disable_wp_language_switcher',
            'type' => 'switcher',
            'title' => 'نمایش کلید تغییر زبان',
            'desc' => 'با خاموش کردن این گزینه کلید مورد نظر حذف خواهد شد',
            'default' => $admino_settings_defaults['disable_wp_language_switcher'],
            'require' => array(
                array('login_style', '=', true),
            ),
        ),
        array(
            'id' => 'admin_color',
            'type' => 'color',
            'title' => 'رنگ اصلی',
            'desc' => 'از این رنگ در بخش های مختلف پنل پیشخوان استفاده خواهد شد',
            'default' => $admino_settings_defaults['admin_color'],
        ),
    ),
));
OPTNNO::set_tab('admnl_option', array(
  'id'    => 'branding_tab',
  'title' => 'شخصی‌سازی عملکرد',
  'desc'  => 'تغییر ویرایشگر و مخفی سازی لوگو ها و کلید های پیشخوان',
  'svg_logo' => '<svg
    xmlns="http://www.w3.org/2000/svg"
    width="32"
    height="32"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.5"
    stroke-linecap="round"
    stroke-linejoin="round"
    >
    <path d="M9.785 6l8.215 8.215l-2.054 2.054a5.81 5.81 0 1 1 -8.215 -8.215l2.054 -2.054z" />
    <path d="M4 20l3.5 -3.5" />
    <path d="M15 4l-3.5 3.5" />
    <path d="M20 9l-3.5 3.5" />
    </svg>',
  'fields'=> array(
    array(
      'id'      => 'classic_editor',
      'type'    => 'switcher',
      'title'   => 'نمایش ویرایشگر کلاسیک',
      'desc'    => 'بجای ویرایشگر بلوک از ویرایشگر کلاسیک برای نوشتن توضیحات و سایر موارد برای نوشته ها و برگه ها و ... استفاده شود.',
      'default' => $admino_settings_defaults['classic_editor'],
    ),
    array(
      'id'      => 'wl_hide_wp',
      'type'    => 'switcher',
      'title'   => 'حذف لوگوی وردپرس از نوار بالا',
      'desc'    => 'wp-logo در admin bar حذف می‌شود.',
      'default' => $admino_settings_defaults['wl_hide_wp'],
    ),
    array(
      'id'      => 'wl_add_logo',
      'type'    => 'switcher',
      'title'   => 'اضافه کردن لوگو شما به نوار بالا',
      'desc'    => 'میتوانید لوگو خودتون به همراه لینک دلخواه به نوار ادمین اضافه کنید',
      'default' => $admino_settings_defaults['wl_add_logo'],
    ),
    array(
      'id'      => 'wl_brand_16',
      'type'    => 'image',
      'title'   => 'آیکن کوچک نوار بالا (16x16)',
      'desc'    => 'در admin bar نمایش داده می‌شود.',
      'default' => $admino_settings_defaults['wl_brand_16'],
      'require' => array(
            array('wl_add_logo', '=', true),
        ),
    ),
    array(
      'id'      => 'wl_brand_url',
      'type'    => 'text',
      'title'   => 'لینک آیکون شما در نوار بالا',
      'desc'    => 'لطفا لینک کامل با https وارد کنید',
      'default' => $admino_settings_defaults['wl_brand_url'],
      'require' => array(
            array('wl_add_logo', '=', true),
        ),
    ),
    array(
      'id'      => 'wl_hide_help',
      'type'    => 'switcher',
      'title'   => 'مخفی‌کردن کلید "راهنما"',
      'desc'    => 'دکمه‌ی Help در بالای صفحات ادمین (گوشه سمت چپ) مخفی می‌شود.',
      'default' => $admino_settings_defaults['wl_hide_help'],
    ),
    array(
      'id'      => 'wl_hide_screen_options',
      'type'    => 'switcher',
      'title'   => 'مخفی‌کردن کلید "تنظیمات صفحه"',
      'desc'    => 'دکمه‌ی Screen Options  در بالای صفحات ادمین (گوشه بالا سمت چپ) مخفی می‌شود.',
      'default' => $admino_settings_defaults['wl_hide_screen_options'],
    ),
    array(
      'id'      => 'hide_wp_version',
      'type'    => 'switcher',
      'title'   => 'حذف نسخه وردپرس از فوتر',
      'desc'    => 'شماره نسخه وردپرس از پایین پیشخوان مخفی می‌شود.',
      'default' => $admino_settings_defaults['hide_wp_version'],
    ),
    array(
      'id'      => 'admino_dashboard_search',
      'type'    => 'switcher',
      'title'   => 'جستجوی سریع پیشخوان',
      'desc'    => 'با فعال‌سازی این گزینه می‌توانید از طریق نوار مدیریت یا کلید میانبر، صفحات و بخش‌های مختلف پیشخوان را سریع جستجو کنید.',
      'default' => $admino_settings_defaults['admino_dashboard_search'],
    ),
    array(
      'id'      => 'admino_search_shortcut',
      'type'    => 'select',
      'title'   => 'میانبر جستجوی پیشخوان',
      'desc'    => 'میانبر جستجوی ادمینو را انتخاب کنید تا با میانبر جستجوی وردپرس تداخل نداشته باشد. پس از ذخیره، صفحه را بازخوانی کنید.',
      'options' => array(
        'ctrl_shift_k' => 'Ctrl/⌘ + Shift + K',
        'ctrl_alt_k'   => 'Ctrl/⌘ + Alt + K',
        'alt_shift_k'  => 'Alt + Shift + K',
        'ctrl_k'       => 'Ctrl/⌘ + K (میانبر وردپرس)',
        'off'          => 'بدون میانبر (فقط دکمه نوار مدیریت)',
      ),
      'default' => $admino_settings_defaults['admino_search_shortcut'],
      'require' => array(
        array('admino_dashboard_search', '=', true),
      ),
    ),
  ),
));

$admino_welcome_role_options = array(
    'all'        => 'همه کاربران',
    'non_admins' => 'همه به‌جز مدیران سایت',
);
if ( function_exists( 'wp_roles' ) ) {
    foreach ( wp_roles()->roles as $role_key => $role_data ) {
        $role_name = isset( $role_data['name'] ) ? translate_user_role( $role_data['name'] ) : $role_key;
        $admino_welcome_role_options[ 'role_' . $role_key ] = $role_name;
    }
}

OPTNNO::set_tab('admnl_option', array(
    'id'    => 'custom_welcome_tab',
    'title' => 'باکس خوش‌آمدگویی',
    'desc'  => 'ساخت باکس خوش‌آمدگویی مدرن و اختصاصی برای صفحه اصلی پیشخوان',
    'svg_logo' => '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.25 3.75L17 8l-3.75 1.25L12 13l-1.25-3.75L7 8l3.75-1.25L12 3z"/><path d="M19 13l.75 2.25L22 16l-2.25.75L19 19l-.75-2.25L16 16l2.25-.75L19 13z"/><path d="M5 14l1 3 3 1-3 1-1 3-1-3-3-1 3-1 1-3z"/></svg>',
    'fields'=> array(
        array(
            'id'      => 'admino_custom_welcome_box',
            'type'    => 'switcher',
            'title'   => 'باکس سفارشی خوش‌آمدگویی',
            'desc'    => 'با فعال‌سازی این گزینه یک باکس خوش‌آمدگویی اختصاصی و برندشده در صفحه اصلی پیشخوان نمایش داده می‌شود.',
            'default' => $admino_settings_defaults['admino_custom_welcome_box'],
        ),
        array(
            'id'      => 'welcome_eyebrow',
            'type'    => 'text',
            'title'   => 'متن کوچک بالای عنوان',
            'desc'    => 'مثلاً نام برند، استودیو یا عنوان کوتاه. از {site_name} نیز می‌توانید استفاده کنید.',
            'default' => $admino_settings_defaults['welcome_eyebrow'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_title',
            'type'    => 'text',
            'title'   => 'عنوان خوش‌آمدگویی',
            'desc'    => 'Placeholderهای مجاز: {first_name}، {user_name} و {site_name}',
            'default' => $admino_settings_defaults['welcome_title'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_description',
            'type'    => 'textarea',
            'title'   => 'متن توضیحات',
            'desc'    => 'متن کوتاهی برای راهنمایی یا معرفی خدمات خود بنویسید. چند خطی بودن متن پشتیبانی می‌شود.',
            'default' => $admino_settings_defaults['welcome_description'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_logo',
            'type'    => 'image',
            'title'   => 'لوگوی برند',
            'desc'    => 'لوگوی برند یا آژانس خود را از کتابخانه رسانه وردپرس انتخاب کنید.',
            'default' => $admino_settings_defaults['welcome_logo'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_logo_size',
            'type'    => 'buttonset',
            'title'   => 'اندازه لوگو',
            'desc'    => 'اندازه نمایش لوگو در باکس.',
            'options' => array('small'=>'کوچک','medium'=>'متوسط','large'=>'بزرگ'),
            'default' => $admino_settings_defaults['welcome_logo_size'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_icon',
            'type'    => 'select',
            'title'   => 'آیکون بخش بصری',
            'desc'    => 'آیکونی که در قسمت تزئینی Welcome Card نمایش داده می‌شود.',
            'options' => array(
                'sparkles'=>'درخشش / خوش‌آمدگویی', 'rocket'=>'راکت', 'support'=>'پشتیبانی', 'website'=>'وب‌سایت',
                'shield'=>'امنیت', 'code'=>'کدنویسی', 'heart'=>'قلب', 'user'=>'کاربر'
            ),
            'default' => $admino_settings_defaults['welcome_icon'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_custom_icon',
            'type'    => 'image',
            'title'   => 'آیکون سفارشی بخش بصری',
            'desc'    => 'اختیاری؛ یک SVG، PNG یا WebP از کتابخانه رسانه انتخاب کنید. در صورت انتخاب، جایگزین آیکون ثابت بالا می‌شود.',
            'default' => $admino_settings_defaults['welcome_custom_icon'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_primary_text',
            'type'    => 'text',
            'title'   => 'متن دکمه اصلی',
            'desc'    => 'اگر خالی باشد دکمه نمایش داده نمی‌شود.',
            'default' => $admino_settings_defaults['welcome_primary_text'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_primary_url',
            'type'    => 'text',
            'title'   => 'لینک دکمه اصلی',
            'desc'    => 'آدرس کامل مقصد دکمه را وارد کنید.',
            'default' => $admino_settings_defaults['welcome_primary_url'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_primary_target',
            'type'    => 'buttonset',
            'title'   => 'نحوه باز شدن دکمه اصلی',
            'desc'    => 'لینک در همان صفحه یا تب جدید باز شود.',
            'options' => array('same'=>'همان صفحه','new'=>'تب جدید'),
            'default' => $admino_settings_defaults['welcome_primary_target'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_secondary_text',
            'type'    => 'text',
            'title'   => 'متن دکمه ثانویه',
            'desc'    => 'اختیاری؛ مثلاً دریافت پشتیبانی یا مشاهده آموزش‌ها.',
            'default' => $admino_settings_defaults['welcome_secondary_text'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_secondary_url',
            'type'    => 'text',
            'title'   => 'لینک دکمه ثانویه',
            'desc'    => 'در صورت خالی بودن متن یا لینک، دکمه نمایش داده نمی‌شود.',
            'default' => $admino_settings_defaults['welcome_secondary_url'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_secondary_target',
            'type'    => 'buttonset',
            'title'   => 'نحوه باز شدن دکمه ثانویه',
            'desc'    => 'لینک در همان صفحه یا تب جدید باز شود.',
            'options' => array('same'=>'همان صفحه','new'=>'تب جدید'),
            'default' => $admino_settings_defaults['welcome_secondary_target'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_secondary_bg_color',
            'type'    => 'color',
            'title'   => 'رنگ پس‌زمینه دکمه ثانویه',
            'desc'    => 'رنگ سطح دکمه ثانویه را مشخص کنید.',
            'default' => $admino_settings_defaults['welcome_secondary_bg_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_secondary_text_color',
            'type'    => 'color',
            'title'   => 'رنگ متن دکمه ثانویه',
            'desc'    => 'رنگ نوشته داخل دکمه ثانویه را مشخص کنید.',
            'default' => $admino_settings_defaults['welcome_secondary_text_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_accent_color',
            'type'    => 'color',
            'title'   => 'رنگ اصلی طراحی',
            'desc'    => 'رنگ اصلی آیکون، متن بالای عنوان و دکمه اصلی.',
            'default' => $admino_settings_defaults['welcome_accent_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_bg_color',
            'type'    => 'color',
            'title'   => 'رنگ پس‌زمینه',
            'desc'    => 'رنگ پایه کارت خوش‌آمدگویی.',
            'default' => $admino_settings_defaults['welcome_bg_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_title_color',
            'type'    => 'color',
            'title'   => 'رنگ عنوان',
            'desc'    => 'رنگ عنوان اصلی کارت.',
            'default' => $admino_settings_defaults['welcome_title_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_text_color',
            'type'    => 'color',
            'title'   => 'رنگ متن توضیحات',
            'desc'    => 'رنگ متن‌های توضیحی و کم‌اهمیت‌تر.',
            'default' => $admino_settings_defaults['welcome_text_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_button_text_color',
            'type'    => 'color',
            'title'   => 'رنگ متن دکمه اصلی',
            'desc'    => 'رنگ نوشته داخل دکمه اصلی.',
            'default' => $admino_settings_defaults['welcome_button_text_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_border_color',
            'type'    => 'color',
            'title'   => 'رنگ کادر',
            'desc'    => 'رنگ Border ظریف اطراف کارت.',
            'default' => $admino_settings_defaults['welcome_border_color'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_border',
            'type'    => 'switcher',
            'title'   => 'نمایش کادر ظریف',
            'desc'    => 'Border بسیار ظریف اطراف کارت نمایش داده شود.',
            'default' => $admino_settings_defaults['welcome_border'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_role_scope',
            'type'    => 'select',
            'title'   => 'نمایش برای کاربران',
            'desc'    => 'باکس را برای همه، همه به‌جز مدیران، یا یک نقش مشخص نمایش دهید.',
            'options' => $admino_welcome_role_options,
            'default' => $admino_settings_defaults['welcome_role_scope'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_hide_default_panel',
            'type'    => 'switcher',
            'title'   => 'مخفی کردن پنل خوش‌آمدگویی پیش‌فرض وردپرس',
            'desc'    => 'Welcome Panel قدیمی وردپرس حذف شود تا صفحه داشبورد تمیزتر باقی بماند.',
            'default' => $admino_settings_defaults['welcome_hide_default_panel'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
        array(
            'id'      => 'welcome_allow_dismiss',
            'type'    => 'switcher',
            'title'   => 'اجازه بستن باکس توسط کاربر',
            'desc'    => 'در صورت فعال بودن، هر کاربر می‌تواند باکس را فقط برای حساب خودش مخفی کند.',
            'default' => $admino_settings_defaults['welcome_allow_dismiss'],
            'require' => array( array('admino_custom_welcome_box', '=', true) ),
        ),
    ),
));

OPTNNO::set_tab('admnl_option', array(
    'id'    => 'menu_editor_tab',
    'title' => 'ویرایشگر منوی پیشخوان',
    'desc'  => 'مرتب‌سازی، تغییر عنوان و آیکون، ساخت پوشه و مدیریت دسترسی منوها بر اساس نقش کاربری',
    'svg_logo' => '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 4v16M12 9h5M12 13h5M12 17h3"/><circle cx="5.5" cy="8" r=".6" fill="currentColor" stroke="none"/></svg>',
    'file'  => ADMNL_PATH . 'inc/admino-menu-editor-ui.php',
));

OPTNNO::set_tab('admnl_option', array(
    'id'    => 'role_manager_tab',
    'title' => 'مدیریت نقش‌ها و دسترسی‌ها',
    'desc'  => 'ویرایش نقش‌ها، دسترسی‌های وردپرس، منوهای اصلی پیشخوان و نمایش افزونه‌ها',
    'svg_logo' => '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.6-2.8 8.1-7 10-4.2-1.9-7-5.4-7-10V6l7-3z"/><circle cx="12" cy="10" r="2.2"/><path d="M8.5 16c.7-1.7 2-2.6 3.5-2.6s2.8.9 3.5 2.6"/></svg>',
    'file'  => ADMNL_PATH . 'inc/admino-role-manager-ui.php',
));

OPTNNO::set_tab('admnl_option', array(
    'id'       => 'custom_css_tab',
    'title'    => 'CSS سفارشی',
    'desc'     => 'نوشتن و اعمال کد CSS دلخواه در سایت',
    'svg_logo' => '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 9l3 3l-3 3"/><path d="M13 15h3"/><path d="M3 5a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v14a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z"/></svg>',
    'fields'   => array(
        array(
            'id'      => 'admino_custom_css',
            'type'    => 'code_editor',
            'title'   => 'کد CSS سفارشی',
            'desc'    => 'کدهای CSS شما پس از ذخیره در سایت، پیشخوان و صفحه ورود اعمال می‌شوند. فقط خود کد CSS را وارد کنید و نیازی به نوشتن تگ style نیست.',
            'default' => $admino_settings_defaults['admino_custom_css'],
        ),
    ),
));


function admnl_add_admin_notice() {
    if (isset($_GET['page']) && $_GET['page'] === 'admnl_option_settings') {
        ?>
        <div class="notice notice-info">
            <h2>آپدیت ادمینو</h2>
            <p>پیشنهادات خودتون برای ارتقا ادمینو را در پیج اعلام کنید تا در آپدیت ها اضافه شود</p>
            <p>برای دریافت نسخه های جدیدتر این افزونه پیج اینستاگرام شکرینو را فالو داشته باشید (@shokrino.wp)</p>
        </div>
        <?php
    }
}
add_action('admin_notices', 'admnl_add_admin_notice');

function admnl_add_admin_notice2() {
    if (isset($_GET['page']) && $_GET['page'] === 'admnl_option_settings') {
        ?>
        <div class="notice notice-info is-dismissible">
            <h2>آموزش رایگان طراحی سایت و برنامه نویسی قالب و افزونه وردپرسی </h2>
            <a href="https://shokrino.com">در شکرینو آکادمی</a>
        </div>
        <?php
    }
}
add_action('admin_notices', 'admnl_add_admin_notice2');
