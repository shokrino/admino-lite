<?php
defined( 'ABSPATH' ) || exit;

function admino_scroll_top_enabled() {
    return ! in_array( admnl_options( 'admino_scroll_top' ), array( false, 'false', 'off', 0, '0' ), true );
}

function admino_scroll_top_enqueue_assets() {
    if ( ! admino_scroll_top_enabled() ) return;
    $version = ADMNL_VERSION . '-scroll-top-2';
    wp_enqueue_style( 'admino-scroll-top', ADMNL_ASSETS . '/css/admino-scroll-top.css', array(), $version );
    wp_enqueue_script( 'admino-scroll-top', ADMNL_ASSETS . '/js/admino-scroll-top.js', array(), $version, true );
}
add_action( 'admin_enqueue_scripts', 'admino_scroll_top_enqueue_assets', 35 );

function admino_scroll_top_render() {
    if ( ! admino_scroll_top_enabled() ) return;
    ?>
    <button type="button" id="admino-scroll-top" hidden aria-label="<?php echo esc_attr__( 'بازگشت به بالا', ADMNL_TEXTDOMAIN ); ?>" title="<?php echo esc_attr__( 'بازگشت به بالا', ADMNL_TEXTDOMAIN ); ?>">
        <?php // Uxercon Duocolor arrow-up; theme-aware strokes retain the two tones. ?>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <path d="M12 5V19" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M19 12L12 5L5 12" stroke="currentColor" stroke-opacity=".65" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>
    <?php
}
add_action( 'admin_footer', 'admino_scroll_top_render' );
