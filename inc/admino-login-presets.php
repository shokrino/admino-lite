<?php
defined( 'ABSPATH' ) || exit;

/**
 * Lightweight login presets.
 *
 * The native WordPress login markup is intentionally left untouched. Every
 * preset is implemented through a body class, one stylesheet and a small set
 * of sanitized CSS custom properties.
 */

function admino_login_presets_is_enabled() {
    $value = admnl_options( 'login_style' );
    return false !== $value && 'false' !== $value && 'off' !== $value && 0 !== $value && '0' !== $value;
}

function admino_login_presets_name() {
    $preset = sanitize_key( (string) admnl_options( 'login_preset' ) );
    return in_array( $preset, array( 'minimal', 'glass', 'gradient' ), true ) ? $preset : 'minimal';
}

function admino_login_presets_hex( $value, $fallback = '#8b70cd' ) {
    $color = sanitize_hex_color( (string) $value );
    return $color ? $color : $fallback;
}

function admino_login_presets_rgb( $hex ) {
    $hex = ltrim( admino_login_presets_hex( $hex ), '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    return array(
        hexdec( substr( $hex, 0, 2 ) ),
        hexdec( substr( $hex, 2, 2 ) ),
        hexdec( substr( $hex, 4, 2 ) ),
    );
}

function admino_login_presets_mix( $hex, $target, $amount ) {
    $source = admino_login_presets_rgb( $hex );
    $target = admino_login_presets_rgb( $target );
    $amount = max( 0, min( 1, (float) $amount ) );
    $result = array();
    foreach ( $source as $index => $channel ) {
        $result[] = (int) round( $channel + ( $target[ $index ] - $channel ) * $amount );
    }
    return sprintf( '#%02x%02x%02x', $result[0], $result[1], $result[2] );
}

function admino_login_presets_luminance( $hex ) {
    $channels = admino_login_presets_rgb( $hex );
    $channels = array_map(
        static function ( $channel ) {
            $channel = $channel / 255;
            return $channel <= 0.03928 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
        },
        $channels
    );
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function admino_login_presets_accessible_accent( $hex ) {
    $accent = admino_login_presets_hex( $hex );
    $white_contrast = 1.05 / ( admino_login_presets_luminance( $accent ) + 0.05 );
    if ( $white_contrast >= 4.5 ) {
        return $accent;
    }

    // Preserve the brand hue while making white button text readable.
    foreach ( array( 0.15, 0.25, 0.35, 0.45, 0.55 ) as $amount ) {
        $candidate = admino_login_presets_mix( $accent, '#000000', $amount );
        if ( 1.05 / ( admino_login_presets_luminance( $candidate ) + 0.05 ) >= 4.5 ) {
            return $candidate;
        }
    }
    return '#4b3a78';
}

function admino_login_presets_body_classes( $classes ) {
    if ( ! admino_login_presets_is_enabled() ) {
        return $classes;
    }

    $classes[] = 'admino-login-preset-' . admino_login_presets_name();
    $classes[] = 'image' === admnl_options( 'admin_bg_login_type' ) ? 'admino-login-has-image' : 'admino-login-has-color';
    return array_values( array_unique( $classes ) );
}

function admino_login_presets_enqueue() {
    if ( ! admino_login_presets_is_enabled() ) {
        return;
    }

    $accent    = admino_login_presets_accessible_accent( admnl_options( 'admin_color' ) );
    $background = admino_login_presets_hex( admnl_options( 'admin_bg_color' ), '#f3f1f8' );
    $accent_dark = admino_login_presets_mix( $accent, '#000000', 0.22 );
    $accent_light = admino_login_presets_mix( $accent, '#ffffff', 0.52 );
    $accent_cool = admino_login_presets_mix( $accent, '#00d4ff', 0.38 );
    $accent_warm = admino_login_presets_mix( $accent, '#ff3dcb', 0.34 );
    $accent_rgb = implode( ', ', admino_login_presets_rgb( $accent ) );
    $image = esc_url_raw( (string) admnl_options( 'admin_bg' ) );

    wp_enqueue_style(
        'admino-login-presets',
        ADMNL_ASSETS . '/css/admino-login-presets.css',
        array(),
        ADMNL_VERSION . '-login-presets-4'
    );

    $variables = sprintf(
        ':root{--admino-login-accent:%1$s;--admino-login-accent-dark:%2$s;--admino-login-accent-light:%3$s;--admino-login-background:%4$s;--admino-login-image:url(%5$s);--admino-login-accent-rgb:%6$s;--admino-login-accent-cool:%7$s;--admino-login-accent-warm:%8$s;}',
        esc_html( $accent ),
        esc_html( $accent_dark ),
        esc_html( $accent_light ),
        esc_html( $background ),
        wp_json_encode( $image ),
        esc_html( $accent_rgb ),
        esc_html( $accent_cool ),
        esc_html( $accent_warm )
    );

    $logo = esc_url_raw( (string) admnl_options( 'admin_logo' ) );
    if ( $logo ) {
        $variables .= '#login h1 a,.login h1 a{background-image:url(' . wp_json_encode( $logo ) . ');background-repeat:no-repeat;background-position:center;background-size:contain;width:100%;}';
    } else {
        $variables .= '#login>h1{display:none!important;}';
    }

    if ( 'false' === admnl_options( 'disable_signup_lostpassword' ) || false === admnl_options( 'disable_signup_lostpassword' ) ) {
        $variables .= 'body.login #nav{display:none!important;}';
    }
    if ( 'false' === admnl_options( 'disable_backtoblog' ) || false === admnl_options( 'disable_backtoblog' ) ) {
        $variables .= 'body.login #backtoblog{display:none!important;}';
    }

    wp_add_inline_style( 'admino-login-presets', $variables );
}

function admino_login_presets_register_styles() {
    add_action( 'login_enqueue_scripts', 'admino_login_presets_enqueue', 20 );
    add_filter( 'login_body_class', 'admino_login_presets_body_classes', 20 );
}
add_action( 'plugins_loaded', 'admino_login_presets_register_styles', 20 );

function admino_login_logo_home_url( $url ) {
    return home_url( '/' );
}

function admino_login_logo_home_text( $text ) {
    return get_bloginfo( 'name' );
}

function admino_login_logo_register_home_link() {
    if ( ! in_array( admnl_options( 'login_logo_home_url' ), array( true, 'true', 1, '1', 'on' ), true ) ) {
        return;
    }

    add_filter( 'login_headerurl', 'admino_login_logo_home_url', 99 );
    add_filter( 'login_headertext', 'admino_login_logo_home_text', 99 );
}
add_action( 'login_init', 'admino_login_logo_register_home_link' );

function admino_login_presets_settings_assets() {
    if ( ! isset( $_GET['page'] ) || 'admnl_option_settings' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
        return;
    }
    wp_enqueue_script(
        'admino-login-preset-settings',
        ADMNL_ASSETS . '/js/admino-login-preset-settings.js',
        array(),
        ADMNL_VERSION . '-login-preset-settings-1',
        true
    );
}
add_action( 'admin_enqueue_scripts', 'admino_login_presets_settings_assets', 30 );
