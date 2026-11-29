<?php
/**
 * Admino settings page: menu, rendering, saving, backup and reset.
 *
 * Loaded only in wp-admin. The schema is built on demand, so ordinary admin
 * requests pay nothing beyond registering a few hooks.
 */
defined( 'ABSPATH' ) || exit;

final class ADMNL_Settings {
    const SLUG       = 'admnl_option_settings';
    const HOOK       = 'toplevel_page_admnl_option_settings';
    const OPTION     = 'admnl_option';
    const CAP        = 'manage_options';
    const SAVE       = 'admnl_save_settings';
    const EXPORT     = 'admnl_export_settings';
    const IMPORT     = 'admnl_import_settings';
    const RESET      = 'admnl_reset_settings';
    const MAX_IMPORT = 1048576;
    const MAX_CSS    = 262144;

    private static $schema = null;

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 5 );
        add_action( 'admin_post_' . self::SAVE, array( __CLASS__, 'save' ) );
        add_action( 'admin_post_' . self::EXPORT, array( __CLASS__, 'export' ) );
        add_action( 'admin_post_' . self::IMPORT, array( __CLASS__, 'import' ) );
        add_action( 'admin_post_' . self::RESET, array( __CLASS__, 'reset' ) );
    }

    public static function is_page() {
        return isset( $_GET['page'] ) && is_string( $_GET['page'] ) && self::SLUG === $_GET['page']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    }

    public static function page_url( $tab = '' ) {
        $url = admin_url( 'admin.php?page=' . self::SLUG );
        return $tab ? add_query_arg( 'tab', $tab, $url ) : $url;
    }

    public static function menu() {
        add_menu_page( 'تنظیمات ادمینو', 'ادمینو لایت', self::CAP, self::SLUG, array( __CLASS__, 'render' ), ADMNL_ASSETS . '/img/admino-19px.png', 99 );
    }

    public static function assets( $hook ) {
        if ( self::HOOK !== $hook ) {
            return;
        }
        wp_enqueue_media();
        $editor = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
        wp_enqueue_style( 'admnl-settings', ADMNL_ASSETS . '/css/admino-settings.css', array(), ADMNL_VERSION );
        wp_enqueue_script( 'admnl-settings', ADMNL_ASSETS . '/js/admino-settings.js', $editor ? array( 'code-editor' ) : array(), ADMNL_VERSION, true );
        wp_localize_script( 'admnl-settings', 'AdminoSettingsConfig', array(
            'codeEditor' => $editor ? $editor : false,
        ) );
    }

    /** @return array{tabs: array, fields: array} */
    public static function schema() {
        if ( null === self::$schema ) {
            self::$schema = require __DIR__ . '/schema.php';
        }
        return self::$schema;
    }

    public static function fields() {
        return self::schema()['fields'];
    }

    public static function tabs() {
        return self::schema()['tabs'];
    }

    private static function saved() {
        $saved = get_option( self::OPTION, array() );
        return is_array( $saved ) ? $saved : array();
    }

    /**
     * Current values for the form. Text saved by older releases was stored
     * HTML-escaped, so it is decoded here for editing; outputs escape again.
     */
    public static function values() {
        $saved    = self::saved();
        $defaults = admnl_settings_defaults();
        $values   = array();
        foreach ( self::fields() as $key => $field ) {
            $value = array_key_exists( $key, $saved ) ? $saved[ $key ] : ( isset( $defaults[ $key ] ) ? $defaults[ $key ] : '' );
            if ( 'switch' === $field['type'] ) {
                $value = self::enabled( $value );
            } elseif ( in_array( $field['type'], array( 'text', 'textarea', 'url', 'image' ), true ) ) {
                $value = wp_specialchars_decode( is_scalar( $value ) ? (string) $value : '', ENT_QUOTES );
            } else {
                $value = is_scalar( $value ) ? (string) $value : '';
            }
            $values[ $key ] = $value;
        }
        return $values;
    }

    public static function enabled( $value ) {
        return ! in_array( $value, array( false, 'false', 'off', 0, '0', '', null ), true );
    }

    /** Short overview for the side panel: what is switched on right now. */
    public static function summary() {
        $values = self::values();
        $label  = static function ( $key ) use ( $values ) {
            $options = self::fields()[ $key ]['options'];
            return isset( $options[ $values[ $key ] ] ) ? $options[ $values[ $key ] ] : '';
        };
        $css = trim( $values['admino_custom_css'] );
        return array(
            'dashboard' => array( 'طرح پیشخوان', $values['admin_style'] ? $label( 'admin_style_preset' ) . ' · ' . $label( 'admin_style_type' ) : 'پیش‌فرض وردپرس', $values['admin_style'], 'appearance' ),
            'login'     => array( 'صفحه ورود', $values['login_style'] ? $label( 'login_preset' ) : 'پیش‌فرض وردپرس', $values['login_style'], 'login' ),
            'font'      => array( 'فونت فارسی', $values['persian_font'] ? 'روشن' : 'خاموش', $values['persian_font'], 'appearance' ),
            'search'    => array( 'جستجوی سریع', $values['admino_dashboard_search'] ? 'روشن' : 'خاموش', $values['admino_dashboard_search'], 'workflow' ),
            'welcome'   => array( 'باکس خوش‌آمدگویی', $values['admino_custom_welcome_box'] ? 'روشن' : 'خاموش', $values['admino_custom_welcome_box'], 'welcome' ),
            'menu'      => array( 'ویرایشگر منو', function_exists( 'admino_menu_editor_enabled' ) && admino_menu_editor_enabled() ? 'فعال' : 'غیرفعال', function_exists( 'admino_menu_editor_enabled' ) && admino_menu_editor_enabled(), 'menu_editor' ),
            'css'       => array( 'CSS سفارشی', '' === $css ? 'خالی' : 'فعال', '' !== $css, 'custom_css' ),
        );
    }

    public static function render() {
        if ( ! current_user_can( self::CAP ) ) {
            return;
        }
        $tabs    = self::tabs();
        $tab     = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) && isset( $tabs[ $_GET['tab'] ] ) ? sanitize_key( $_GET['tab'] ) : 'appearance'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $fields  = self::fields();
        $values  = self::values();
        $summary = self::summary();
        $notice  = isset( $_GET['admnl_notice'] ) ? sanitize_key( $_GET['admnl_notice'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $counts  = array(
            'applied' => isset( $_GET['applied'] ) ? absint( $_GET['applied'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            'skipped' => isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        );
        include __DIR__ . '/views/page.php';
    }

    public static function save() {
        if ( ! current_user_can( self::CAP ) ) {
            wp_die( 'دسترسی کافی ندارید.', '', array( 'response' => 403 ) );
        }
        check_admin_referer( self::SAVE );
        $async  = isset( $_POST['admnl_async'] ) && '1' === $_POST['admnl_async'];
        $input  = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned per field below.
        $tab    = isset( $_POST['tab'] ) && is_string( $_POST['tab'] ) && isset( self::tabs()[ $_POST['tab'] ] ) ? sanitize_key( $_POST['tab'] ) : '';
        $merged = self::merge( $input );
        $error  = null;
        if ( $merged['invalid'] ) {
            $key   = $merged['invalid'][0];
            $error = array( 'message' => self::error_message( $key ), 'field' => 'settings[' . $key . ']' );
        } else {
            update_option( self::OPTION, $merged['settings'] ); // No-op when nothing changed.
        }
        if ( $async ) {
            if ( $error ) {
                wp_send_json_error( $error, 422 );
            }
            wp_send_json_success( array(
                'message' => 'تنظیمات ذخیره شد.',
                'summary' => self::summary(),
            ) );
        }
        wp_safe_redirect( add_query_arg( 'admnl_notice', $error ? 'error' : 'saved', self::page_url( $tab ) ), 303 );
        exit;
    }

    /**
     * Apply submitted values over the stored option. Keys the form did not
     * send keep their stored value, and keys outside the schema (menu editor
     * data, values from other releases) are never touched.
     */
    private static function merge( array $input ) {
        $settings = self::saved();
        $result   = array( 'settings' => $settings, 'invalid' => array(), 'applied' => 0 );
        foreach ( self::fields() as $key => $field ) {
            if ( ! array_key_exists( $key, $input ) ) {
                continue;
            }
            $current = array_key_exists( $key, $settings ) ? $settings[ $key ] : null;
            $value   = self::clean( $field, $input[ $key ], $current );
            if ( null === $value ) {
                $result['invalid'][] = $key;
                continue;
            }
            $result['settings'][ $key ] = $value;
            $result['applied']++;
        }
        return $result;
    }

    /** @return string|null Clean value, or null when the input is invalid. */
    private static function clean( $field, $raw, $current ) {
        $type = $field['type'];
        if ( 'switch' === $type ) {
            return in_array( $raw, array( '1', 1, true, 'true', 'on' ), true ) ? 'true' : 'false';
        }
        if ( ! is_scalar( $raw ) ) {
            return null;
        }
        $raw = (string) $raw;
        if ( 'code' === $type ) {
            if ( strlen( $raw ) > self::MAX_CSS ) {
                return null;
            }
            // CSS stays code; only a raw-text terminator is neutralized.
            return str_ireplace( '</style', '\\3C /style', $raw );
        }
        $raw = trim( $raw );
        if ( strlen( $raw ) > ( 'textarea' === $type ? 5000 : 1000 ) ) {
            return null;
        }
        switch ( $type ) {
            case 'segment':
            case 'select':
                // A stored value that is no longer listed (e.g. a deleted role) is kept as-is.
                return isset( $field['options'][ $raw ] ) || ( is_scalar( $current ) && $raw === (string) $current ) ? $raw : null;
            case 'textarea':
                return sanitize_textarea_field( $raw );
            case 'color':
                return self::hex( $raw );
            case 'url':
            case 'image':
                if ( '' === $raw ) {
                    return '';
                }
                $url = esc_url_raw( $raw, array( 'http', 'https' ) );
                return '' !== $url ? $url : null;
            default:
                return sanitize_text_field( $raw );
        }
    }

    /** #rgb, #rrggbb or #rrggbbaa (the alpha form older releases accepted). */
    private static function hex( $raw ) {
        $raw = '#' . ltrim( $raw, '#' );
        if ( sanitize_hex_color( $raw ) ) {
            return strtolower( $raw );
        }
        return preg_match( '/\A#[0-9a-fA-F]{8}\z/', $raw ) ? strtolower( $raw ) : null;
    }

    private static function error_message( $key ) {
        $field    = self::fields()[ $key ];
        $messages = array(
            'color' => 'یک رنگ معتبر مثل #6f46bb وارد کنید.',
            'url'   => 'نشانی باید با http یا https شروع شود.',
            'image' => 'نشانی تصویر معتبر نیست؛ تصویر را دوباره از کتابخانه رسانه انتخاب کنید.',
            'code'  => 'حجم کد CSS بیشتر از حد مجاز (۲۵۶ کیلوبایت) است.',
        );
        return isset( $messages[ $field['type'] ] ) ? '«' . $field['label'] . '»: ' . $messages[ $field['type'] ] : 'مقدار «' . $field['label'] . '» را بررسی کنید.';
    }

    private static function guard( $action ) {
        if ( ! current_user_can( self::CAP ) ) {
            wp_send_json_error( array( 'message' => 'دسترسی کافی ندارید.' ), 403 );
        }
        if ( ! check_ajax_referer( $action, '_wpnonce', false ) ) {
            wp_send_json_error( array( 'message' => 'نشست منقضی شده است؛ صفحه را تازه کنید.' ), 403 );
        }
    }

    public static function export() {
        if ( ! current_user_can( self::CAP ) ) {
            wp_die( 'دسترسی کافی ندارید.', '', array( 'response' => 403 ) );
        }
        check_admin_referer( self::EXPORT );
        $saved   = self::saved();
        $payload = array(
            'plugin'   => 'admino-lite',
            'version'  => ADMNL_VERSION,
            'exported' => gmdate( 'c' ),
            'site'     => home_url( '/' ),
            'settings' => self::values(),
        );
        if ( isset( $saved['admino_menu_editor'] ) && is_array( $saved['admino_menu_editor'] ) ) {
            $payload['menu_editor'] = $saved['admino_menu_editor'];
        }
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="admino-settings-' . sanitize_file_name( $host ) . '-' . gmdate( 'Y-m-d' ) . '.json"' );
        echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        exit;
    }

    public static function import() {
        self::guard( self::IMPORT );
        $raw  = isset( $_POST['payload'] ) && is_string( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and cleaned below.
        $file = strlen( $raw ) <= self::MAX_IMPORT ? json_decode( $raw, true ) : null;
        if ( ! is_array( $file ) || 'admino-lite' !== ( isset( $file['plugin'] ) ? $file['plugin'] : '' ) || ! isset( $file['settings'] ) || ! is_array( $file['settings'] ) ) {
            wp_send_json_error( array( 'message' => 'این فایل، فایل پشتیبان تنظیمات ادمینو نیست.' ), 422 );
        }
        $input = array();
        foreach ( self::fields() as $key => $field ) {
            if ( array_key_exists( $key, $file['settings'] ) && is_scalar( $file['settings'][ $key ] ) ) {
                $value         = $file['settings'][ $key ];
                $input[ $key ] = 'switch' === $field['type'] ? ( self::enabled( $value ) ? '1' : '0' ) : (string) $value;
            }
        }
        if ( ! $input ) {
            wp_send_json_error( array( 'message' => 'در این فایل تنظیمی برای بازگردانی پیدا نشد.' ), 422 );
        }
        $merged = self::merge( $input );
        if ( isset( $file['menu_editor'] ) && is_array( $file['menu_editor'] ) && function_exists( 'admino_menu_editor_clean' ) ) {
            $merged['settings']['admino_menu_editor'] = admino_menu_editor_clean( $file['menu_editor'] );
        }
        update_option( self::OPTION, $merged['settings'] );
        wp_send_json_success( array(
            'redirect' => add_query_arg( array( 'admnl_notice' => 'imported', 'applied' => $merged['applied'], 'skipped' => count( $merged['invalid'] ) ), self::page_url( 'tools' ) ),
        ) );
    }

    /** Restore every schema field to its default; menu editor data is left alone. */
    public static function reset() {
        self::guard( self::RESET );
        $settings = self::saved();
        $defaults = admnl_settings_defaults();
        foreach ( array_keys( self::fields() ) as $key ) {
            if ( array_key_exists( $key, $defaults ) ) {
                $settings[ $key ] = is_bool( $defaults[ $key ] ) ? ( $defaults[ $key ] ? 'true' : 'false' ) : $defaults[ $key ];
            }
        }
        update_option( self::OPTION, $settings );
        wp_send_json_success( array( 'redirect' => add_query_arg( 'admnl_notice', 'reset', self::page_url( 'tools' ) ) ) );
    }

    /** Inline SVG icon (static markup). */
    public static function icon( $name ) {
        static $paths = array(
            'palette' => '<path d="M12 3a9 9 0 1 0 0 18c.9 0 1.5-.7 1.5-1.5 0-.4-.2-.8-.4-1.1a1.6 1.6 0 0 1 1.2-2.7H16a5 5 0 0 0 5-5C21 6.3 17 3 12 3z"/><circle cx="7.5" cy="11.5" r="1"/><circle cx="10" cy="7.5" r="1"/><circle cx="14.5" cy="7.5" r="1"/>',
            'layout'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
            'type'    => '<path d="M4 7V5h16v2M9 19h6M12 5v14"/>',
            'cursor'  => '<path d="m5 3 14 7-6 2-2 6z"/>',
            'login'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H4"/>',
            'image'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-8 8"/>',
            'droplet' => '<path d="M12 3s6 6.4 6 11a6 6 0 0 1-12 0c0-4.6 6-11 6-11z"/>',
            'link'    => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
            'badge'   => '<path d="M12 3 4 7v5c0 4.4 3.4 8 8 9 4.6-1 8-4.6 8-9V7z"/><path d="m9 12 2 2 4-4"/>',
            'eye'     => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'bolt'    => '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
            'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
            'pen'     => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
            'sparkle' => '<path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6z"/><path d="M19 15l.7 1.8 1.8.7-1.8.7L19 20l-.7-1.8-1.8-.7 1.8-.7z"/>',
            'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
            'menu'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 4v16M12 9h5M12 13h5M12 17h3"/>',
            'shield'  => '<path d="M12 3l7 3v5c0 4.6-2.8 8.1-7 10-4.2-1.9-7-5.4-7-10V6z"/><circle cx="12" cy="10" r="2.2"/><path d="M8.5 16c.7-1.7 2-2.6 3.5-2.6s2.8.9 3.5 2.6"/>',
            'code'    => '<path d="m8 9-3 3 3 3M16 9l3 3-3 3M13.5 6l-3 12"/>',
            'tool'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>',
            'save'    => '<path d="M5 3h11l4 4v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a1 1 0 0 1 1-1z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/>',
            'trash'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
            'check'   => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
            'download'=> '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
            'upload'  => '<path d="M12 20V9M7 14l5-5 5 5M5 4h14"/>',
            'reset'   => '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.7"/><path d="M4 4v4.7h4.7"/>',
            'heart'   => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
        );
        return '<svg class="admnl-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
    }
}
