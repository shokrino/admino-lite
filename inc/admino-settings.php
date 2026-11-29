<?php
/**
 * Settings access and versioned defaults for Admino Lite.
 *
 * Every release reads and writes the same `admnl_option` array, so updates
 * never move or rename stored settings.
 */
defined( 'ABSPATH' ) || exit;

function admnl_options( $field ) {
    $options = get_option( 'admnl_option', array() );
    return is_array( $options ) && ( is_string( $field ) || is_int( $field ) ) && array_key_exists( $field, $options ) ? $options[ $field ] : null;
}

function admnl_settings_defaults() {
    static $defaults = null;
    if ( null === $defaults ) {
        $defaults = require __DIR__ . '/admino-settings-defaults.php';
    }
    return $defaults;
}

/**
 * Add defaults for keys a site has never saved. Existing values are never
 * overwritten; the version flag keeps this to one check per release.
 */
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
            $saved[ $key ] = is_bool( $default ) ? ( $default ? 'true' : 'false' ) : $default;
            $changed = true;
        }
    }
    if ( $changed && ! update_option( 'admnl_option', $saved ) ) {
        return;
    }
    update_option( 'admnl_defaults_version', $version, true );
}

admnl_initialize_options();

if ( is_admin() ) {
    require_once __DIR__ . '/settings/class-admnl-settings.php';
    ADMNL_Settings::init();
}
