<?php
/**
 * Admino Lite - Branded dashboard welcome box.
 */
defined( 'ABSPATH' ) || exit;

function admino_welcome_bool( $key, $default = false ) {
    $value = admnl_options( $key );
    if ( null === $value || '' === $value ) {
        return (bool) $default;
    }
    if ( is_bool( $value ) ) {
        return $value;
    }
    return in_array( (string) $value, array( 'true', '1', 'on', 'yes' ), true );
}

function admino_welcome_option( $key, $default = '' ) {
    $value = admnl_options( $key );
    // An empty value can be intentional (for example hiding the eyebrow or a button).
    return null === $value ? $default : $value;
}

function admino_welcome_revision() {
    $options = get_option( 'admnl_option', array() );
    $relevant = array();
    foreach ( is_array( $options ) ? $options : array() as $key => $value ) {
        if ( 0 === strpos( (string) $key, 'welcome_' ) || in_array( $key, array( 'admino_custom_welcome_box', 'admin_style_type' ), true ) ) {
            $relevant[ $key ] = $value;
        }
    }
    ksort( $relevant );
    return md5( wp_json_encode( $relevant ) );
}

function admino_welcome_is_dashboard() {
    global $pagenow;
    return is_admin() && 'index.php' === $pagenow;
}

function admino_welcome_user_allowed() {
    if ( ! is_user_logged_in() ) {
        return false;
    }

    $scope = sanitize_key( (string) admino_welcome_option( 'welcome_role_scope', 'all' ) );
    $user  = wp_get_current_user();

    if ( 'all' === $scope || '' === $scope ) {
        return true;
    }

    if ( 'non_admins' === $scope ) {
        return ! user_can( $user, 'manage_options' );
    }

    if ( 0 === strpos( $scope, 'role_' ) ) {
        $role = substr( $scope, 5 );
        return in_array( $role, (array) $user->roles, true );
    }

    // Unknown or removed roles must never broaden visibility to every user.
    return false;
}

function admino_welcome_should_render() {
    if ( ! admino_welcome_bool( 'admino_custom_welcome_box', false ) ) {
        return false;
    }

    if ( ! admino_welcome_is_dashboard() || ! admino_welcome_user_allowed() ) {
        return false;
    }

    if ( admino_welcome_bool( 'welcome_allow_dismiss', false ) ) {
        $dismissed = get_user_meta( get_current_user_id(), 'admino_welcome_dismissed', true );
        if ( '1' === (string) $dismissed ) {
            update_user_meta( get_current_user_id(), 'admino_welcome_dismissed', admino_welcome_revision() );
            return false;
        }
        if ( hash_equals( admino_welcome_revision(), (string) $dismissed ) ) {
            return false;
        }
    }

    return true;
}

function admino_welcome_parse_placeholders( $text ) {
    $user = wp_get_current_user();
    $first_name = trim( (string) $user->first_name );
    if ( '' === $first_name ) {
        $first_name = $user->display_name;
    }

    $placeholders = array(
        '{user_name}'  => $user->display_name,
        '{first_name}' => $first_name,
        '{site_name}'  => get_bloginfo( 'name' ),
    );

    /**
     * Filter the safe, literal placeholders available to the welcome box.
     * Values are inserted as plain text before output escaping.
     */
    $placeholders = apply_filters( 'admino_welcome_placeholders', $placeholders, $user );

    foreach ( $placeholders as $placeholder => $replacement ) {
        if ( ! is_scalar( $replacement ) ) {
            continue;
        }
        $text = str_replace( (string) $placeholder, (string) $replacement, (string) $text );
    }

    return $text;
}

function admino_welcome_sanitize_hex( $value, $fallback ) {
    $value = sanitize_hex_color( (string) $value );
    return $value ? $value : $fallback;
}

function admino_welcome_dark_default( $value, $light_default, $dark_default, $dark ) {
    if ( ! $dark ) {
        return $value;
    }
    return strtolower( trim( (string) $value ) ) === strtolower( $light_default ) ? $dark_default : $value;
}

function admino_welcome_preset( $value, $allowed, $fallback ) {
    $value = sanitize_key( (string) $value );
    return in_array( $value, $allowed, true ) ? $value : $fallback;
}

function admino_welcome_icon_svg( $icon ) {
    $icons = array(
        'sparkles' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.25 3.75L17 8l-3.75 1.25L12 13l-1.25-3.75L7 8l3.75-1.25L12 3Zm6 8 .8 2.2L21 14l-2.2.8L18 17l-.8-2.2L15 14l2.2-.8L18 11ZM6 13l1.2 3.3L10.5 17l-3.3 1.2L6 21.5l-1.2-3.3L1.5 17l3.3-.7L6 13Z"/></svg>',
        'rocket'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.7 5.3c2.4-2.4 5.3-2.3 5.3-2.3s.1 2.9-2.3 5.3l-4.2 4.2-4-4 5.2-3.2Z"/><path d="m9.5 8.5-3.4.6-2.6 2.6 4.2.8M13.5 12.5l-.6 3.4-2.6 2.6-.8-4.2M7.5 16.5c-2.5.5-3.5 1.5-4 4 2.5-.5 3.5-1.5 4-4Z"/></svg>',
        'support'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13v-2a8 8 0 0 1 16 0v2"/><path d="M5 13h2a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H6a2 2 0 0 1-2-2v-2a2 2 0 0 1 1-2ZM19 13h-2a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h1c1.1 0 2-.9 2-2v-2a2 2 0 0 0-1-2ZM16 19c-.8 1.3-2 2-4 2"/></svg>',
        'website'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 9h17M3.5 15h17M12 3c2.1 2.4 3.2 5.4 3.2 9S14.1 18.6 12 21c-2.1-2.4-3.2-5.4-3.2-9S9.9 5.4 12 3Z"/></svg>',
        'shield'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 5 6v5c0 4.8 2.9 8.4 7 10 4.1-1.6 7-5.2 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>',
        'code'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8 9-3 3 3 3M16 9l3 3-3 3M14 5l-4 14"/></svg>',
        'heart'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 5.8a5.5 5.5 0 0 0-7.8 0L12 6.9l-1.1-1.1a5.5 5.5 0 1 0-7.8 7.8L12 22l8.9-8.4a5.5 5.5 0 0 0-.1-7.8Z"/></svg>',
        'user'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
    );

    return isset( $icons[ $icon ] ) ? $icons[ $icon ] : $icons['sparkles'];
}

function admino_welcome_remove_core_panel() {
    if ( admino_welcome_bool( 'admino_custom_welcome_box', false ) && admino_welcome_bool( 'welcome_hide_default_panel', true ) && admino_welcome_is_dashboard() && admino_welcome_user_allowed() ) {
        remove_action( 'welcome_panel', 'wp_welcome_panel' );
    }
}
add_action( 'admin_init', 'admino_welcome_remove_core_panel', 50 );

function admino_welcome_render() {
    if ( ! admino_welcome_should_render() ) {
        return;
    }

    $eyebrow     = admino_welcome_parse_placeholders( (string) admino_welcome_option( 'welcome_eyebrow', 'ADMINO' ) );
    $title       = admino_welcome_parse_placeholders( (string) admino_welcome_option( 'welcome_title', 'سلام {first_name}، خوش آمدید' ) );
    $description = admino_welcome_parse_placeholders( (string) admino_welcome_option( 'welcome_description', 'از این بخش می‌توانید قسمت‌های مختلف {site_name} را مدیریت کنید. در صورت نیاز، از دکمه‌های زیر برای دسترسی سریع استفاده کنید.' ) );
    $logo        = esc_url( html_entity_decode( (string) admino_welcome_option( 'welcome_logo', '' ) ) );
    $icon        = sanitize_key( (string) admino_welcome_option( 'welcome_icon', 'sparkles' ) );
    $custom_icon = esc_url( html_entity_decode( (string) admino_welcome_option( 'welcome_custom_icon', '' ) ) );

    $primary_text   = (string) admino_welcome_option( 'welcome_primary_text', 'مشاهده سایت' );
    $primary_url    = esc_url( html_entity_decode( (string) admino_welcome_option( 'welcome_primary_url', home_url( '/' ) ) ) );
    $primary_target = 'new' === admino_welcome_option( 'welcome_primary_target', 'same' ) ? '_blank' : '_self';
    $secondary_text = (string) admino_welcome_option( 'welcome_secondary_text', '' );
    $secondary_url  = esc_url( html_entity_decode( (string) admino_welcome_option( 'welcome_secondary_url', '' ) ) );
    $secondary_target = 'new' === admino_welcome_option( 'welcome_secondary_target', 'same' ) ? '_blank' : '_self';

    $dark = 'dark' === admnl_options( 'admin_style_type' );
    $accent = admino_welcome_sanitize_hex( admino_welcome_option( 'welcome_accent_color', '#6f46bb' ), '#6f46bb' );

    $background = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_bg_color', '#FFFFFF' ), '#FFFFFF', '#171A21', $dark ), $dark ? '#171A21' : '#FFFFFF' );
    $title_color = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_title_color', '#101828' ), '#101828', '#F5F7FB', $dark ), $dark ? '#F5F7FB' : '#101828' );
    $text_color = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_text_color', '#667085' ), '#667085', '#AEB6C5', $dark ), $dark ? '#AEB6C5' : '#667085' );
    $border_color = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_border_color', '#E4E9F1' ), '#E4E9F1', '#2A303B', $dark ), $dark ? '#2A303B' : '#E4E9F1' );
    $button_text = admino_welcome_sanitize_hex( admino_welcome_option( 'welcome_button_text_color', '#FFFFFF' ), '#FFFFFF' );
    $secondary_background = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_secondary_bg_color', '#FFFFFF' ), '#FFFFFF', '#252A34', $dark ), $dark ? '#252A34' : '#FFFFFF' );
    $secondary_text_color = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_secondary_text_color', '#344054' ), '#344054', '#F5F7FB', $dark ), $dark ? '#F5F7FB' : '#344054' );

    // These layout values are intentionally stable; advanced overrides remain possible through CSS.
    $radius = '16px';
    $shadow = $dark ? '0 10px 32px rgba(0,0,0,.18)' : '0 10px 30px rgba(24,39,75,.07)';
    $border = admino_welcome_bool( 'welcome_border', true ) ? '1px solid ' . $border_color : '0 solid transparent';
    $logo_size = admino_welcome_preset( admino_welcome_option( 'welcome_logo_size', 'medium' ), array( 'small', 'medium', 'large' ), 'medium' );

    $classes = array( 'admino-welcome-card', 'admino-welcome-bg-minimal', 'admino-welcome-align-right', 'admino-welcome-logo-' . $logo_size );
    if ( $dark ) {
        $classes[] = 'admino-welcome-is-dark';
    }

    $style = sprintf(
        '--admino-welcome-bg:%1$s;--admino-welcome-accent:%2$s;--admino-welcome-title:%3$s;--admino-welcome-text:%4$s;--admino-welcome-border:%5$s;--admino-welcome-radius:%6$s;--admino-welcome-shadow:%7$s;--admino-welcome-button-text:%8$s;--admino-welcome-secondary-bg:%9$s;--admino-welcome-secondary-text:%10$s;',
        esc_attr( $background ), esc_attr( $accent ), esc_attr( $title_color ), esc_attr( $text_color ), esc_attr( $border ), esc_attr( $radius ), esc_attr( $shadow ), esc_attr( $button_text ), esc_attr( $secondary_background ), esc_attr( $secondary_text_color )
    );

    if ( 'auto' === admnl_options( 'admin_style_type' ) ) {
        $night = array(
            'bg'             => array( 'welcome_bg_color', '#FFFFFF', '#171A21' ),
            'title'          => array( 'welcome_title_color', '#101828', '#F5F7FB' ),
            'text'           => array( 'welcome_text_color', '#667085', '#AEB6C5' ),
            'secondary-bg'   => array( 'welcome_secondary_bg_color', '#FFFFFF', '#252A34' ),
            'secondary-text' => array( 'welcome_secondary_text_color', '#344054', '#F5F7FB' ),
        );
        foreach ( $night as $var => $spec ) {
            $value  = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( $spec[0], $spec[1] ), $spec[1], $spec[2], true ), $spec[2] );
            $style .= '--admino-welcome-' . $var . '-dark:' . $value . ';';
        }
        $night_border = admino_welcome_sanitize_hex( admino_welcome_dark_default( admino_welcome_option( 'welcome_border_color', '#E4E9F1' ), '#E4E9F1', '#2A303B', true ), '#2A303B' );
        $style       .= '--admino-welcome-border-dark:' . ( admino_welcome_bool( 'welcome_border', true ) ? '1px solid ' . $night_border : '0 solid transparent' ) . ';';
        $style       .= '--admino-welcome-shadow-dark:0 10px 32px rgba(0,0,0,.18);';
        $classes[]    = 'admino-welcome-auto';
    }
    ?>
    <section class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $style ); ?>" aria-label="<?php echo esc_attr__( 'Welcome', 'admino-l' ); ?>" data-admino-welcome-pending>
        <div class="admino-welcome-decoration admino-welcome-decoration-one" aria-hidden="true"></div>
        <div class="admino-welcome-decoration admino-welcome-decoration-two" aria-hidden="true"></div>

        <div class="admino-welcome-content">
            <?php if ( $logo ) : ?>
                <div class="admino-welcome-brand"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></div>
            <?php endif; ?>

            <?php if ( '' !== trim( $eyebrow ) ) : ?>
                <div class="admino-welcome-eyebrow"><span></span><?php echo esc_html( $eyebrow ); ?></div>
            <?php endif; ?>

            <?php if ( '' !== trim( $title ) ) : ?>
                <h2 class="admino-welcome-title"><?php echo esc_html( $title ); ?></h2>
            <?php endif; ?>

            <?php if ( '' !== trim( $description ) ) : ?>
                <div class="admino-welcome-description"><?php echo wp_kses_post( nl2br( esc_html( $description ) ) ); ?></div>
            <?php endif; ?>

            <?php if ( ( $primary_text && $primary_url ) || ( $secondary_text && $secondary_url ) ) : ?>
                <div class="admino-welcome-actions">
                    <?php if ( $primary_text && $primary_url ) : ?>
                        <a class="admino-welcome-button admino-welcome-button-primary" href="<?php echo esc_url( $primary_url ); ?>" target="<?php echo esc_attr( $primary_target ); ?>"<?php echo '_blank' === $primary_target ? ' rel="noopener noreferrer"' : ''; ?>>
                            <span><?php echo esc_html( $primary_text ); ?></span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    <?php endif; ?>
                    <?php if ( $secondary_text && $secondary_url ) : ?>
                        <a class="admino-welcome-button admino-welcome-button-secondary" href="<?php echo esc_url( $secondary_url ); ?>" target="<?php echo esc_attr( $secondary_target ); ?>"<?php echo '_blank' === $secondary_target ? ' rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $secondary_text ); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="admino-welcome-visual" aria-hidden="true">
            <div class="admino-welcome-visual-ring admino-welcome-visual-ring-one"></div>
            <div class="admino-welcome-visual-ring admino-welcome-visual-ring-two"></div>
            <div class="admino-welcome-icon<?php echo $custom_icon ? ' has-custom-icon' : ''; ?>">
                <?php if ( $custom_icon ) : ?>
                    <img src="<?php echo esc_url( $custom_icon ); ?>" alt="">
                <?php else : ?>
                    <?php echo admino_welcome_icon_svg( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if ( admino_welcome_bool( 'welcome_allow_dismiss', false ) ) : ?>
            <button type="button" class="admino-welcome-dismiss" aria-label="<?php echo esc_attr__( 'Dismiss welcome box', 'admino-l' ); ?>" title="<?php echo esc_attr__( 'Dismiss', 'admino-l' ); ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>
            </button>
        <?php endif; ?>
    </section>
    <?php
}
add_action( 'admin_notices', 'admino_welcome_render', PHP_INT_MAX );

function admino_welcome_enqueue_dashboard_assets( $hook ) {
    if ( 'index.php' !== $hook || ! admino_welcome_should_render() ) {
        return;
    }

    $asset_version = ADMNL_VERSION . '-welcome-full-width-2';
    wp_enqueue_style( 'admino-welcome-box', ADMNL_ASSETS . '/css/admino-welcome-box.css', array(), $asset_version );
    wp_enqueue_script( 'admino-welcome-box', ADMNL_ASSETS . '/js/admino-welcome-box.js', array(), $asset_version, true );

    if ( admino_welcome_bool( 'welcome_allow_dismiss', false ) ) {
        wp_localize_script( 'admino-welcome-box', 'adminoWelcomeBox', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'admino_welcome_dismiss' ),
            'errorMessage' => __( 'بستن پیام انجام نشد؛ اتصال را بررسی و دوباره تلاش کنید.', 'admino-l' ),
        ) );
    }
}
add_action( 'admin_enqueue_scripts', 'admino_welcome_enqueue_dashboard_assets', 35 );

function admino_welcome_enqueue_settings_assets( $hook ) {
    if ( false === strpos( (string) $hook, 'admnl_option_settings' ) ) {
        return;
    }

    $asset_version = ADMNL_VERSION . '-welcome-preview-events-2';
    wp_enqueue_style( 'admino-welcome-settings', ADMNL_ASSETS . '/css/admino-welcome-settings.css', array(), ADMNL_VERSION . '-welcome-hero-circle-3' );
    wp_enqueue_script( 'admino-welcome-settings', ADMNL_ASSETS . '/js/admino-welcome-settings.js', array(), $asset_version, true );
    wp_localize_script( 'admino-welcome-settings', 'adminoWelcomePreview', array(
        'displayName' => wp_get_current_user()->display_name,
        'firstName'   => wp_get_current_user()->first_name ? wp_get_current_user()->first_name : wp_get_current_user()->display_name,
        'siteName'    => get_bloginfo( 'name' ),
        'isDark'      => 'dark' === admnl_options( 'admin_style_type' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'admino_welcome_enqueue_settings_assets', 40 );

function admino_welcome_dismiss_ajax() {
    check_ajax_referer( 'admino_welcome_dismiss', 'nonce' );
    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
    }
    update_user_meta( get_current_user_id(), 'admino_welcome_dismissed', admino_welcome_revision() );
    wp_send_json_success();
}
add_action( 'wp_ajax_admino_dismiss_welcome_box', 'admino_welcome_dismiss_ajax' );
