<?php
/**
 * Lightweight settings access and versioned defaults for Admino Lite.
 */
defined( 'ABSPATH' ) || exit;

function admnl_options( $field ) {
    return optionino_get( 'admnl_option', $field );
}

function admnl_settings_defaults() {
    static $defaults = null;
    if ( null === $defaults ) {
        $defaults = require __DIR__ . '/admino-settings-defaults.php';
    }
    return $defaults;
}

function admnl_initialize_options() {
    $version = ADMNL_VERSION . '-defaults-3';
    if ( $version === get_option( 'admnl_defaults_version', '' ) ) {
        return;
    }

    $saved = get_option( 'admnl_option', array() );
    $saved = is_array( $saved ) ? $saved : array();
    $changed = false;
    foreach ( admnl_settings_defaults() as $key => $default ) {
        if ( ! array_key_exists( $key, $saved ) ) {
            $saved[$key] = is_bool( $default ) ? ( $default ? 'true' : 'false' ) : $default;
            $changed = true;
        }
    }
    if ( $changed && ! update_option( 'admnl_option', $saved ) ) {
        return;
    }
    update_option( 'admnl_defaults_version', $version, true );
}

function admnl_maybe_load_settings() {
    if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    if ( wp_doing_ajax() ) {
        $action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? wp_unslash( $_REQUEST['action'] ) : '';
        $dev_name = isset( $_POST['dev_name'] ) && is_string( $_POST['dev_name'] ) ? wp_unslash( $_POST['dev_name'] ) : '';
        if ( 'save_optionino_data' !== $action || 'admnl_option' !== $dev_name ) {
            return;
        }
    } elseif ( ! isset( $_GET['page'] ) || ! is_string( $_GET['page'] ) || 'admnl_option_settings' !== wp_unslash( $_GET['page'] ) ) {
        return;
    }
    require_once __DIR__ . '/optionino-config.php';
}

admnl_initialize_options();
OPTNNO::set_config('admnl_option',array(
    'defaults_managed_externally' => true,
    'dev_title' => 'تنظیمات ادمینو',
    'dev_version' => ADMNL_VERSION,
    'logo_url' => ADMNL_ASSETS.'/img/admino-type.png',
    'dev_textdomain' => ADMNL_TEXTDOMAIN,
    'menu_type' => 'menu',
    'menu_title' => 'ادمینو لایت',
    'page_title' => 'ادمینو',
    'page_capability' => 'manage_options',
    'page_slug' => 'admnl_option'.'_settings',
    'icon_url' => admnl_options('admin_style') !== "off" ? ADMNL_ASSETS.'/img/admino-19px.png' : '',
    'menu_priority' => 99,
    'admin_bar' => false,
    'admin_bar_priority' => null,
    'admin_bar_icon' => 'dashicons-menu',
));

add_action( 'init', 'admnl_maybe_load_settings', 5 );
