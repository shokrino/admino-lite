<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admino Menu Editor.
 *
 * The editor stores its data under the `admino_menu_editor` key of the
 * `admnl_option` option and saves through its own endpoint, which the
 * settings page calls from its single save button.
 */

function admino_menu_editor_data() {
    $options = get_option( 'admnl_option', array() );
    $data    = is_array( $options ) && isset( $options['admino_menu_editor'] ) ? $options['admino_menu_editor'] : array();

    return is_array( $data ) ? $data : array();
}

function admino_menu_editor_enabled() {
    $data = admino_menu_editor_data();
    return isset( $data['enabled'] ) && ( $data['enabled'] === true || $data['enabled'] === 'true' || $data['enabled'] === '1' );
}

function admino_menu_editor_item_key( $type, $parent, $slug ) {
    $slug = is_string( $slug ) ? trim( $slug ) : '';
    $parent = is_string( $parent ) ? trim( $parent ) : '';
    return $type . ':' . $parent . ':' . $slug;
}

function admino_menu_editor_clean_custom_icon( $icon ) {
    $icon = is_string( $icon ) ? trim( wp_unslash( $icon ) ) : '';
    return filter_var( $icon, FILTER_VALIDATE_URL ) ? esc_url_raw( $icon ) : '';
}

/**
 * Match WordPress' numeric menu-position order instead of PHP insertion order.
 * Plugin positions may be integers or numeric strings such as 65.5.
 */
function admino_menu_editor_sort_menu_by_position( $menu ) {
    if ( ! is_array( $menu ) ) {
        return array();
    }

    uksort( $menu, function( $a, $b ) {
        $a_position = is_numeric( $a ) ? (float) $a : PHP_INT_MAX;
        $b_position = is_numeric( $b ) ? (float) $b : PHP_INT_MAX;
        return $a_position <=> $b_position;
    } );

    return $menu;
}

function admino_menu_editor_capture_menus() {
    global $menu, $submenu;
    $GLOBALS['admino_menu_editor_original_menu']    = admino_menu_editor_sort_menu_by_position( $menu );
    $GLOBALS['admino_menu_editor_original_submenu'] = is_array( $submenu ) ? $submenu : array();
}

/**
 * Store the final order produced by WordPress and every menu-order filter.
 * The settings UI is rendered later in the same request and can therefore
 * mirror the menu users actually see instead of the raw registration order.
 */
function admino_menu_editor_capture_runtime_order( $order ) {
    if ( is_array( $order ) ) {
        $GLOBALS['admino_menu_editor_runtime_order'] = $order;
    }
    return $order;
}

function admino_menu_editor_available_items() {
    $menu    = isset( $GLOBALS['admino_menu_editor_original_menu'] ) ? $GLOBALS['admino_menu_editor_original_menu'] : array();
    $submenu = isset( $GLOBALS['admino_menu_editor_original_submenu'] ) ? $GLOBALS['admino_menu_editor_original_submenu'] : array();
    $items   = array();

    $runtime_order = isset( $GLOBALS['admino_menu_editor_runtime_order'] ) && is_array( $GLOBALS['admino_menu_editor_runtime_order'] )
        ? $GLOBALS['admino_menu_editor_runtime_order']
        : array();

    if ( $runtime_order ) {
        $menu_by_slug = array();
        foreach ( $menu as $position => $item ) {
            if ( is_array( $item ) && isset( $item[2] ) ) {
                $menu_by_slug[ (string) $item[2] ] = array( 'position' => $position, 'item' => $item );
            }
        }

        $ordered_menu = array();
        foreach ( $runtime_order as $slug ) {
            $slug = (string) $slug;
            if ( isset( $menu_by_slug[ $slug ] ) ) {
                $ordered_menu[ $menu_by_slug[ $slug ]['position'] ] = $menu_by_slug[ $slug ]['item'];
                unset( $menu_by_slug[ $slug ] );
            }
        }
        foreach ( $menu_by_slug as $registered ) {
            $ordered_menu[ $registered['position'] ] = $registered['item'];
        }
        $menu = $ordered_menu;
    }

    foreach ( $menu as $position => $item ) {
        if ( ! is_array( $item ) || empty( $item[2] ) ) {
            continue;
        }
        if ( preg_match( '/^separator(?:\d+)?$/i', (string) $item[2] ) ) {
            continue;
        }
        $key = admino_menu_editor_item_key( 'top', '', $item[2] );
        $items[] = array(
            'key'      => $key,
            'type'     => 'top',
            'parent'   => '',
            'slug'     => (string) $item[2],
            'title'    => wp_strip_all_tags( isset( $item[0] ) ? $item[0] : $item[2] ),
            'icon'     => isset( $item[6] ) ? (string) $item[6] : '',
            'position' => (string) $position,
        );
    }

    foreach ( $submenu as $parent => $children ) {
        if ( ! is_array( $children ) ) {
            continue;
        }
        foreach ( $children as $child ) {
            if ( ! is_array( $child ) || empty( $child[2] ) ) {
                continue;
            }
            if ( preg_match( '/^separator(?:\d+)?$/i', (string) $child[2] ) ) {
                continue;
            }
            $key = admino_menu_editor_item_key( 'sub', $parent, $child[2] );
            $items[] = array(
                'key'      => $key,
                'type'     => 'sub',
                'parent'   => (string) $parent,
                'slug'     => (string) $child[2],
                'title'    => wp_strip_all_tags( isset( $child[0] ) ? $child[0] : $child[2] ),
                'icon'     => '',
                'position' => '',
            );
        }
    }
    return $items;
}

function admino_menu_editor_item_config( $data, $key ) {
    return isset( $data['items'][ $key ] ) && is_array( $data['items'][ $key ] ) ? $data['items'][ $key ] : array();
}

function admino_menu_editor_apply_item_config( &$item, $config, $is_top ) {
    $saved_title  = isset( $config['title'] ) ? sanitize_text_field( $config['title'] ) : '';
    $default_title = wp_strip_all_tags( isset( $item[0] ) ? $item[0] : '' );
    // A title is a customization only when it differs from WordPress' current title.
    // This prevents enabling the editor from rewriting localized/default labels.
    if ( $saved_title !== '' && $saved_title !== $default_title ) {
        $item[0] = $saved_title;
    }
    if ( $is_top && array_key_exists( 'icon', $config ) ) {
        $icon = admino_menu_editor_clean_custom_icon( $config['icon'] );
        if ( $icon !== '' ) {
            $item[6] = $icon;
        }
    }
}

function admino_menu_editor_sort_submenus( &$children, $parent, $data ) {
    $submenu_flags = isset( $data['submenu_order_saved'] ) && is_array( $data['submenu_order_saved'] ) ? $data['submenu_order_saved'] : array();
    if ( empty( $submenu_flags[ $parent ] ) ) {
        return;
    }
    $saved = isset( $data['submenu_order'][ $parent ] ) && is_array( $data['submenu_order'][ $parent ] ) ? $data['submenu_order'][ $parent ] : array();
    if ( empty( $saved ) ) {
        return;
    }
    $rank = array_flip( $saved );
    $ranked_children = array();
    foreach ( $children as $child ) {
        $key = admino_menu_editor_item_key( 'sub', $parent, isset( $child[2] ) ? $child[2] : '' );
        if ( isset( $rank[ $key ] ) ) {
            $ranked_children[] = $child;
        }
    }
    usort( $ranked_children, function( $a, $b ) use ( $parent, $rank ) {
        $a_key = admino_menu_editor_item_key( 'sub', $parent, isset( $a[2] ) ? $a[2] : '' );
        $b_key = admino_menu_editor_item_key( 'sub', $parent, isset( $b[2] ) ? $b[2] : '' );
        return $rank[ $a_key ] <=> $rank[ $b_key ];
    } );

    // Preserve the slots of new or unknown submenu items.
    $cursor = 0;
    foreach ( $children as $index => $child ) {
        $key = admino_menu_editor_item_key( 'sub', $parent, isset( $child[2] ) ? $child[2] : '' );
        if ( isset( $rank[ $key ] ) && isset( $ranked_children[ $cursor ] ) ) {
            $children[ $index ] = $ranked_children[ $cursor ];
            $cursor++;
        }
    }
}

function admino_menu_editor_apply() {
    if ( ! admino_menu_editor_enabled() ) {
        return;
    }

    global $menu, $submenu;
    $data = admino_menu_editor_data();
    $folders = isset( $data['folders'] ) && is_array( $data['folders'] ) ? $data['folders'] : array();
    $folder_items = array();
    $moved_parents = array();

    foreach ( $menu as $position => &$item ) {
        if ( ! is_array( $item ) || empty( $item[2] ) ) {
            continue;
        }
        $key = admino_menu_editor_item_key( 'top', '', $item[2] );
        $config = admino_menu_editor_item_config( $data, $key );
        admino_menu_editor_apply_item_config( $item, $config, true );
        if ( ! empty( $config['folder'] ) && isset( $folders[ sanitize_key( $config['folder'] ) ] ) ) {
            $folder_id = sanitize_key( $config['folder'] );
            $folder_items[ $folder_id ][] = array( $item[0], $item[1], $item[2] );
            $moved_parents[ $item[2] ] = $folder_id;
            unset( $menu[ $position ] );
        }
    }
    unset( $item );

    foreach ( $submenu as $parent => &$children ) {
        if ( ! is_array( $children ) ) {
            continue;
        }
        foreach ( $children as $index => &$child ) {
            if ( ! is_array( $child ) || empty( $child[2] ) ) {
                continue;
            }
            $key = admino_menu_editor_item_key( 'sub', $parent, $child[2] );
            $config = admino_menu_editor_item_config( $data, $key );
            admino_menu_editor_apply_item_config( $child, $config, false );
            $folder_id = ! empty( $config['folder'] ) ? sanitize_key( $config['folder'] ) : ( isset( $moved_parents[ $parent ] ) ? $moved_parents[ $parent ] : '' );
            if ( $folder_id && isset( $folders[ $folder_id ] ) ) {
                $folder_items[ $folder_id ][] = array( $child[0], $child[1], $child[2] );
                unset( $children[ $index ] );
            }
        }
        unset( $child );
        $children = array_values( $children );
        admino_menu_editor_sort_submenus( $children, $parent, $data );
    }
    unset( $children );

    foreach ( $folders as $folder_id => $folder ) {
        $folder_id = sanitize_key( $folder_id );
        if ( ! $folder_id ) {
            continue;
        }
        if ( empty( $folder_items[ $folder_id ] ) ) {
            continue;
        }
        $slug = 'admino-folder-' . $folder_id;
        $title = ! empty( $folder['title'] ) ? sanitize_text_field( $folder['title'] ) : __( 'گروه منو', ADMNL_TEXTDOMAIN );
        $icon = admino_menu_editor_clean_custom_icon( isset( $folder['icon'] ) ? $folder['icon'] : '' );
        $menu[] = array( $title, 'read', $slug, $title, 'menu-top', '', $icon ? $icon : 'dashicons-folder' );
        $submenu[ $slug ] = $folder_items[ $folder_id ];
    }
}

function admino_menu_editor_menu_order( $order ) {
    if ( ! admino_menu_editor_enabled() || ! is_array( $order ) ) {
        return $order;
    }

    $data = admino_menu_editor_data();

    $top_order_saved = ! empty( $data['top_order_saved'] );
    $folder_order_saved = ! empty( $data['folder_order_saved'] );

    if ( $top_order_saved ) {
        $saved = isset( $data['order'] ) && is_array( $data['order'] ) ? $data['order'] : array();
        $rank  = array_flip( $saved );
        $ranked_slugs = array();

        foreach ( $order as $slug ) {
            $key = admino_menu_editor_item_key( 'top', '', $slug );
            if ( isset( $rank[ $key ] ) ) {
                $ranked_slugs[] = $slug;
            }
        }

        usort( $ranked_slugs, function( $a, $b ) use ( $rank ) {
            return $rank[ admino_menu_editor_item_key( 'top', '', $a ) ] <=> $rank[ admino_menu_editor_item_key( 'top', '', $b ) ];
        } );

        // Replace only slots belonging to saved menu items. Separators and
        // newly registered plugin items remain exactly where WordPress put them.
        $cursor = 0;
        foreach ( $order as $index => $slug ) {
            $key = admino_menu_editor_item_key( 'top', '', $slug );
            if ( isset( $rank[ $key ] ) && isset( $ranked_slugs[ $cursor ] ) ) {
                $order[ $index ] = $ranked_slugs[ $cursor ];
                $cursor++;
            }
        }
    }

    if ( $folder_order_saved && ! empty( $data['folder_order'] ) && is_array( $data['folder_order'] ) ) {
        $folder_slugs = array();
        foreach ( $data['folder_order'] as $folder_id ) {
            $folder_slugs[] = 'admino-folder-' . sanitize_key( $folder_id );
        }

        $present_folders = array_values( array_intersect( $folder_slugs, $order ) );
        if ( $present_folders ) {
            // Reorder only Admino's synthetic folders. Native/plugin menu items
            // keep the exact order WordPress and other plugins provided.
            $order = array_values( array_diff( $order, $present_folders ) );
            $order = array_merge( $order, $present_folders );
        }
    }

    return $order;
}

/**
 * Sanitize a menu editor structure (from the editor or a settings backup).
 */
function admino_menu_editor_clean( $raw ) {
    $raw = is_array( $raw ) ? $raw : array();
    $clean = array(
        'enabled' => ! empty( $raw['enabled'] ) ? 'true' : 'false',
        'schema_version' => 2,
        'top_order_saved' => ! empty( $raw['top_order_saved'] ),
        'folder_order_saved' => ! empty( $raw['folder_order_saved'] ),
        'submenu_order_saved' => array(),
        'order' => array(),
        'submenu_order' => array(),
        'folder_order' => array(),
        'items' => array(),
        'folders' => array(),
    );
    if ( isset( $raw['order'] ) && is_array( $raw['order'] ) ) {
        foreach ( $raw['order'] as $key ) {
            $clean['order'][] = sanitize_text_field( $key );
        }
    }
    if ( isset( $raw['submenu_order'] ) && is_array( $raw['submenu_order'] ) ) {
        foreach ( $raw['submenu_order'] as $parent => $keys ) {
            if ( ! is_array( $keys ) ) continue;
            $clean['submenu_order'][ sanitize_text_field( $parent ) ] = array_map( 'sanitize_text_field', $keys );
        }
    }
    if ( isset( $raw['submenu_order_saved'] ) && is_array( $raw['submenu_order_saved'] ) ) {
        foreach ( $raw['submenu_order_saved'] as $parent => $is_saved ) {
            $clean['submenu_order_saved'][ sanitize_text_field( $parent ) ] = ! empty( $is_saved );
        }
    }
    if ( isset( $raw['folder_order'] ) && is_array( $raw['folder_order'] ) ) {
        foreach ( $raw['folder_order'] as $folder_id ) {
            $clean['folder_order'][] = sanitize_key( $folder_id );
        }
    }
    if ( isset( $raw['items'] ) && is_array( $raw['items'] ) ) {
        foreach ( $raw['items'] as $key => $item ) {
            if ( ! is_array( $item ) ) continue;
            $clean['items'][ sanitize_text_field( $key ) ] = array(
                'title'  => isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '',
                'icon'   => admino_menu_editor_clean_custom_icon( isset( $item['icon'] ) ? $item['icon'] : '' ),
                'folder' => isset( $item['folder'] ) ? sanitize_key( $item['folder'] ) : '',
            );
        }
    }
    if ( isset( $raw['folders'] ) && is_array( $raw['folders'] ) ) {
        foreach ( $raw['folders'] as $id => $folder ) {
            if ( ! is_array( $folder ) ) continue;
            $folder_id = sanitize_key( $id );
            if ( ! $folder_id ) continue;
            $clean['folders'][ $folder_id ] = array(
                'title' => isset( $folder['title'] ) ? sanitize_text_field( $folder['title'] ) : '',
                'icon'  => admino_menu_editor_clean_custom_icon( isset( $folder['icon'] ) ? $folder['icon'] : '' ),
            );
        }
    }
    return $clean;
}

function admino_menu_editor_save() {
    check_ajax_referer( 'admino_menu_editor_nonce', 'security' );
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'شما اجازه تغییر منوی پیشخوان را ندارید.', ADMNL_TEXTDOMAIN ) ), 403 );
    }

    $raw = isset( $_POST['settings'] ) && is_string( $_POST['settings'] ) ? json_decode( wp_unslash( $_POST['settings'] ), true ) : null;
    if ( ! is_array( $raw ) ) {
        wp_send_json_error( array( 'message' => __( 'داده‌های منو معتبر نیستند.', ADMNL_TEXTDOMAIN ) ), 400 );
    }
    $clean = admino_menu_editor_clean( $raw );

    $options = get_option( 'admnl_option', array() );
    if ( ! is_array( $options ) ) $options = array();
    $options['admino_menu_editor'] = $clean;
    update_option( 'admnl_option', $options );
    wp_send_json_success( array( 'message' => __( 'تنظیمات منوی پیشخوان با موفقیت ذخیره شد.', ADMNL_TEXTDOMAIN ) ) );
}

/**
 * Remove only Menu Editor data while leaving every other Admino option intact.
 */
function admino_menu_editor_reset() {
    check_ajax_referer( 'admino_menu_editor_nonce', 'security' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => __( 'شما اجازه بازنشانی منوی پیشخوان را ندارید.', ADMNL_TEXTDOMAIN ) ), 403 );
    }

    $options = get_option( 'admnl_option', array() );
    if ( ! is_array( $options ) ) {
        $options = array();
    }

    unset( $options['admino_menu_editor'] );
    update_option( 'admnl_option', $options );

    wp_send_json_success( array( 'message' => __( 'تنظیمات منو به حالت اولیه بازنشانی شد.', ADMNL_TEXTDOMAIN ) ) );
}

function admino_menu_editor_enqueue( $hook ) {
    if ( 'toplevel_page_admnl_option_settings' !== $hook ) return;
    wp_enqueue_style( 'admino-menu-editor', ADMNL_ASSETS . '/css/admino-menu-editor.css', array(), ADMNL_VERSION . '-save-state-1' );
    wp_enqueue_script( 'admino-menu-editor', ADMNL_ASSETS . '/js/admino-menu-editor.js', array(), ADMNL_VERSION . '-save-state-1', true );
    wp_localize_script( 'admino-menu-editor', 'adminoMenuEditor', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'admino_menu_editor_nonce' ),
        'saved' => admino_menu_editor_data(),
        'defaultIcon' => 'dashicons dashicons-menu',
    ) );
}

add_action( 'admin_menu', 'admino_menu_editor_capture_menus', 9998 );
add_action( 'admin_menu', 'admino_menu_editor_apply', 9999 );
function admino_menu_editor_custom_menu_order( $enabled ) {
    $data = admino_menu_editor_data();
    $admino_needs_order = admino_menu_editor_enabled() && ( ! empty( $data['top_order_saved'] ) || ! empty( $data['folder_order_saved'] ) );
    return $enabled || $admino_needs_order;
}
add_filter( 'custom_menu_order', 'admino_menu_editor_custom_menu_order' );
add_filter( 'menu_order', 'admino_menu_editor_menu_order', 9999 );
add_filter( 'menu_order', 'admino_menu_editor_capture_runtime_order', PHP_INT_MAX );
add_action( 'wp_ajax_admino_save_menu_editor', 'admino_menu_editor_save' );
add_action( 'wp_ajax_admino_reset_menu_editor', 'admino_menu_editor_reset' );
add_action( 'admin_enqueue_scripts', 'admino_menu_editor_enqueue' );
