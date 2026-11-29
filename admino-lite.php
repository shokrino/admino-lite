<?php
/*
Plugin Name: Admino Lite
Plugin URI:  https://shokrino.com/admino-plugin/
Description: The easiest , The best and fastest way to make WordPress admin panel and login page beautiful!
Author:      Shokrino
Author URI:  https://shokrino.com/admino-plugin/
Version:     1.2.0
Text Domain: admino-l
Requires at least: 5.3
Requires PHP: 7.2
آموزش برنامه نویسی مشابه همین پلاگین در سایت شکرینو
*/
defined('ABSPATH') || exit;

$plugin_data = get_file_data(__FILE__, array('Version' => 'Version'), false);
define('ADMNL_VERSION', $plugin_data['Version']);
define('ADMNL_PATH', plugin_dir_path(__FILE__));
define('ADMNL_URL', plugin_dir_url(__FILE__));
define('ADMNL_INC', ADMNL_PATH . '/inc');
define('ADMNL_ASSETS', ADMNL_URL . 'assets');
define('ADMNL_TEXTDOMAIN', 'admino-l');
define('ADMNL_DEFER_SETTINGS_CLASSES', true);

if (!class_exists('OPTNNO')) {
    require_once __DIR__ . '/inc/optionino-framework/optionino-framework.php';
}
if (class_exists('OPTNNO')) {

    require_once ADMNL_INC . '/admino-settings.php';
    register_activation_hook( __FILE__, 'admnl_initialize_options' );
    require_once ADMNL_INC . '/admino-role-manager.php';
    require_once ADMNL_INC . '/admino-login-presets.php';
    require_once ADMNL_INC . '/admino-auto-dark.php';
    if ( is_admin() ) {
        require_once ADMNL_INC . '/admino-mobile.php';
    }
    require_once ADMNL_INC . '/admino-menu-editor.php';
    require_once ADMNL_INC . '/admino-search.php';
    require_once ADMNL_INC . '/admino-scroll-top.php';
    require_once ADMNL_INC . '/admino-welcome-box.php';

    function adminol_load_textdomain()
    {
        load_plugin_textdomain('admino-l', false, basename(dirname(__FILE__)) . '/languages/');
    }
    add_action('init', 'adminol_load_textdomain');

    function adminol_font_dashboard()
    {
        wp_enqueue_style('general_admin_panel_font', ADMNL_ASSETS . '/css/admin-font-general.css', array(), ADMNL_VERSION . '-menu-icon-fonts-1');
        wp_enqueue_style('custom_admin_panel_font', ADMNL_ASSETS . '/css/font-shabnam.css');
    }

    function adminol_adminbar_css()
    {
        if (is_admin_bar_showing()) {
            wp_enqueue_style('custom_admin_panel_font', ADMNL_ASSETS . '/css/font-shabnam.css', array('admin-bar'));
        }
    }

    function adminol_style_dashboard_head()
    {
        $admin_style1_main_color = admnl_options('admin_color');
        $admin_style1_main_color = is_string($admin_style1_main_color) ? $admin_style1_main_color : '';
        if (!sanitize_hex_color($admin_style1_main_color) && !preg_match('/\A#[0-9a-fA-F]{8}\z/', $admin_style1_main_color)) {
            $admin_style1_main_color = '#8b70cd';
        }
        ?>
        <style>
            :root {
                --var-admino-lite-color-main:
                    <?php echo esc_html($admin_style1_main_color); ?>
                    !important;
                --optionino-main-color: #6f46bb !important;
            }
        </style>
        <?php
    }

    function admnl_login_headerurl()
    {
        return home_url();
    }

    function admnl_login_headertext()
    {
        return '';
    }

    function admnl_login_body_class($classes)
    {
        $classes[] = 'admino-login-page-plugin';
        return $classes;
    }

    function admnl_login_display_language_dropdown()
    {
        if (admnl_options('disable_wp_language_switcher') !== "false") {
            return true;
        } else {
            return false;
        }
    }

    function admnl_enable_login_autofocus()
    {
        return false;
    }

    if (admnl_options('persian_font') !== "false") {
        add_action('wp_enqueue_scripts', 'adminol_adminbar_css');
        add_action('admin_enqueue_scripts', 'adminol_font_dashboard');
        add_action('login_enqueue_scripts', 'adminol_font_dashboard');
    }

    if (admnl_options('admin_style') !== "false") {
        add_action('admin_head', 'adminol_style_dashboard_head');
    }

    if (admnl_options('login_style') !== "false") {
        add_action('login_head', 'adminol_style_dashboard_head');
        add_filter('login_headerurl', 'admnl_login_headerurl', 100);
        add_filter('login_headertext', 'admnl_login_headertext');
        add_filter('login_body_class', 'admnl_login_body_class');
        add_filter('login_display_language_dropdown', 'admnl_login_display_language_dropdown');
        add_filter('enable_login_autofocus', 'admnl_enable_login_autofocus');
    }
    if (admino_auto_dark_dashboard_enabled() && 'dark' === admino_auto_dark_selected_theme()) {
        add_action('admin_init', function () {
            add_editor_style(plugin_dir_url(__FILE__) . 'assets/css/editor-dark.css');
        });
    }


    add_action('admin_bar_menu', function ($wp_admin_bar) {
        if (admnl_options('wl_hide_wp') !== "false") {
            $wp_admin_bar->remove_node('wp-logo');
        }
    }, 100);


    add_action('admin_bar_menu', function ($wp_admin_bar) {
        if (admnl_options('wl_add_logo') !== "false") {
            $logo = esc_url(admnl_options('wl_brand_16'));
            $url = esc_url(admnl_options('wl_brand_url'));
            if (!empty($logo)) {
                $wp_admin_bar->add_node([
                    'id' => 'admino-brand',
                    'title' => '<img src="' . $logo . '" style="height:20px;width:20px;vertical-align:middle;" alt="brand"/>',
                    'href' => !empty($url) ? $url : admin_url(),
                    'meta' => ['title' => 'Admino']
                ]);
            }
        }
    }, 1);

    add_action('admin_head', function () {
        $css = '';
        if (admnl_options('wl_hide_help') !== "false") {
            $css .= '#contextual-help-link-wrap{display:none !important;}';
        }
        if (admnl_options('wl_hide_screen_options') !== "false") {
            $css .= '#screen-options-link-wrap{display:none !important;}';
        }
        if (admnl_options('hide_wp_version') === true || admnl_options('hide_wp_version') === 'true') {
            $css .= '#footer-upgrade{display:none !important;}';
        }
        if ($css)
            echo '<style>' . $css . '</style>';
    });

    if (admnl_options('classic_editor') !== "false") {
        add_filter('use_block_editor_for_post_type', '__return_false', 100);
        add_filter('use_widgets_block_editor', '__return_false');
    }

    /**
     * Print the user's CSS through WordPress' style system. The value is kept
     * in the existing admnl_option option and is never written to plugin files.
     */
    function admnl_custom_css_output()
    {
        $css = admnl_options('admino_custom_css');
        if (!is_string($css) || trim($css) === '') {
            return;
        }
        // CSS escapes preserve string contents without allowing HTML end tags.
        // Apply this at output too, so previously stored values are protected.
        $css = str_ireplace('</style', '\\3C /style', $css);
        wp_register_style('admino-custom-css', false, array(), ADMNL_VERSION);
        wp_enqueue_style('admino-custom-css');
        wp_add_inline_style('admino-custom-css', $css);
    }

    add_action('wp_enqueue_scripts', 'admnl_custom_css_output', 100);
    add_action('admin_enqueue_scripts', 'admnl_custom_css_output', 100);
    add_action('login_enqueue_scripts', 'admnl_custom_css_output', 100);

    function admnl_custom_css_settings_assets($hook)
    {
        if (isset($_GET['page']) && sanitize_key($_GET['page']) === 'admnl_option_settings') {
            wp_enqueue_style('admino-custom-css-settings', ADMNL_ASSETS . '/css/admino-custom-css.css', array(), ADMNL_VERSION);
        }
    }
    add_action('admin_enqueue_scripts', 'admnl_custom_css_settings_assets', 20);

}
