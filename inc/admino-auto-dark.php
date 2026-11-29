<?php
defined( 'ABSPATH' ) || exit;

/**
 * Automatic dashboard dark mode.
 *
 * The existing light and dark stylesheets remain the single source of truth.
 * Auto mode only selects the correct asset from 19:00 until 07:00, based on
 * the visitor's local browser clock.
 */

function admino_auto_dark_dashboard_enabled() {
    $value = admnl_options( 'admin_style' );
    return false !== $value && 'false' !== $value && 'off' !== $value && 0 !== $value && '0' !== $value;
}

function admino_auto_dark_stylesheet_version() {
    return ADMNL_VERSION . '-glassmorphism-22';
}

function admino_auto_dark_selected_theme() {
    $theme = sanitize_key( (string) admnl_options( 'admin_style_type' ) );
    return in_array( $theme, array( 'shokrino', 'dark', 'auto' ), true ) ? $theme : 'shokrino';
}

function admino_dashboard_selected_preset() {
    $preset = sanitize_key( (string) admnl_options( 'admin_style_preset' ) );
    return in_array( $preset, array( 'shokrino', 'minimal', 'glass' ), true ) ? $preset : 'shokrino';
}

function admino_dashboard_stylesheet_file( $preset, $theme ) {
    if ( 'minimal' === $preset ) {
        return 'style-minimal.css';
    }

    if ( 'glass' === $preset ) {
        return 'style-glass.css';
    }

    return 'dark' === $theme ? 'style2.css' : 'style1.css';
}

function admino_dashboard_body_classes( $classes ) {
    if ( ! admino_auto_dark_dashboard_enabled() ) {
        return $classes;
    }

    $preset = admino_dashboard_selected_preset();
    $theme  = admino_auto_dark_selected_theme();
    return trim( $classes . ' admino-preset-' . $preset . ' admino-color-' . $theme );
}
add_filter( 'admin_body_class', 'admino_dashboard_body_classes' );

function admino_auto_dark_is_settings_page() {
    return isset( $_GET['page'] ) && 'admnl_option_settings' === sanitize_key( wp_unslash( $_GET['page'] ) );
}

function admino_auto_dark_enqueue_assets() {
    if ( admino_auto_dark_is_settings_page() ) {
        wp_enqueue_style(
            'admino-settings',
            ADMNL_ASSETS . '/css/admino-settings.css',
            array(),
            ADMNL_VERSION . '-settings-boundary-1'
        );
    }
    if ( ! admino_auto_dark_dashboard_enabled() ) {
        return;
    }

    $theme = admino_auto_dark_selected_theme();
    $preset = admino_dashboard_selected_preset();
    $stylesheet_version = admino_auto_dark_stylesheet_version();
    if ( 'auto' !== $theme ) {
        wp_enqueue_style(
            'custom_admin_panel_style',
            ADMNL_ASSETS . '/css/' . admino_dashboard_stylesheet_file( $preset, $theme ),
            array(),
            $stylesheet_version
        );
    }

    if ( 'auto' !== $theme ) {
        return;
    }

    wp_enqueue_script(
        'admino-auto-dark',
        ADMNL_ASSETS . '/js/admino-auto-dark.js',
        array(),
        ADMNL_VERSION . '-auto-dark-2',
        true
    );
    wp_localize_script(
        'admino-auto-dark',
        'AdminoAutoDark',
        array(
            'enabled'       => 'auto' === $theme,
            'preset'        => $preset,
            'lightUrl'      => esc_url_raw( add_query_arg( 'ver', $stylesheet_version, ADMNL_ASSETS . '/css/' . admino_dashboard_stylesheet_file( $preset, 'shokrino' ) ) ),
            'darkUrl'       => esc_url_raw( add_query_arg( 'ver', $stylesheet_version, ADMNL_ASSETS . '/css/' . admino_dashboard_stylesheet_file( $preset, 'dark' ) ) ),
            'editorDarkUrl' => esc_url_raw( add_query_arg( 'ver', $stylesheet_version, ADMNL_ASSETS . '/css/editor-dark.css' ) ),
            'startHour'     => 19,
            'endHour'       => 7,
        )
    );

}

function admino_auto_dark_print_initial_stylesheet() {
    if ( ! admino_auto_dark_dashboard_enabled() || 'auto' !== admino_auto_dark_selected_theme() ) {
        return;
    }

    $stylesheet_version = admino_auto_dark_stylesheet_version();
    $preset    = admino_dashboard_selected_preset();
    $light_url = esc_url_raw( add_query_arg( 'ver', $stylesheet_version, ADMNL_ASSETS . '/css/' . admino_dashboard_stylesheet_file( $preset, 'shokrino' ) ) );
    $dark_url  = esc_url_raw( add_query_arg( 'ver', $stylesheet_version, ADMNL_ASSETS . '/css/' . admino_dashboard_stylesheet_file( $preset, 'dark' ) ) );
    ?>
    <style id="admino-auto-dark-guard">html.admino-auto-dark-loading body{visibility:hidden}</style>
    <script id="admino-auto-dark-bootstrap">
    (function(){
        var root=document.documentElement;
        var hour=(new Date()).getHours();
        var dark=hour>=19||hour<7;
        var link=document.createElement('link');
        var released=false;
        function release(){
            if(released){return;}
            released=true;
            root.classList.remove('admino-auto-dark-loading');
            var guard=document.getElementById('admino-auto-dark-guard');
            if(guard){guard.remove();}
        }
        root.classList.add('admino-auto-dark-loading',dark?'admino-theme-dark':'admino-theme-light');
        link.id='admino-auto-theme-stylesheet';
        link.rel='stylesheet';
        link.href=dark?<?php echo wp_json_encode( $dark_url ); ?>:<?php echo wp_json_encode( $light_url ); ?>;
        link.onload=release;
        link.onerror=release;
        document.head.appendChild(link);
        window.AdminoAutoDarkInitial=dark?'dark':'light';
        window.setTimeout(release,1200);
    }());
    </script>
    <noscript><link rel="stylesheet" href="<?php echo esc_url( $light_url ); ?>"></noscript>
    <?php
}

function admino_auto_dark_register_assets() {
    add_action( 'admin_enqueue_scripts', 'admino_auto_dark_enqueue_assets', 20 );
    add_action( 'admin_print_styles', 'admino_auto_dark_print_initial_stylesheet', 1 );
}
add_action( 'plugins_loaded', 'admino_auto_dark_register_assets', 25 );
