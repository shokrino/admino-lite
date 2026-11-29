<?php
defined( 'ABSPATH' ) || exit;

function admino_mobile_enabled() {
    return in_array( admnl_options( 'admino_mobile' ), array( true, 'true', 1, '1', 'on' ), true );
}

function admino_mobile_body_classes( $classes ) {
    if ( ! admino_mobile_enabled() ) {
        return $classes;
    }

    $classes .= ' admino-mobile-enabled';
    $screen = get_current_screen();
    if ( function_exists( 'WC' ) && $screen && 'product' === $screen->post_type && 'post' === $screen->base ) {
        $classes .= ' admino-mobile-product';
    }
    return trim( $classes );
}
add_filter( 'admin_body_class', 'admino_mobile_body_classes' );

function admino_mobile_enqueue_assets() {
    if ( ! admino_mobile_enabled() ) {
        return;
    }

    wp_enqueue_style(
        'admino-mobile',
        ADMNL_ASSETS . '/css/admino-mobile.css',
        array(),
        ADMNL_VERSION . '-mobile-6',
        'screen'
    );
}
add_action( 'admin_enqueue_scripts', 'admino_mobile_enqueue_assets', 90 );
