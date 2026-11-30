<?php
/**
 * Admino Lite - Role Manager.
 *
 * Complex role data is kept outside the autoloaded admnl_option array while the
 * interface itself remains an Admino settings tab.
 */
defined( 'ABSPATH' ) || exit;

function admino_rm_disabled() {
    return defined( 'ADMINO_DISABLE_ROLE_MANAGER' ) && ADMINO_DISABLE_ROLE_MANAGER;
}

function admino_rm_default_data() {
    return array(
        'version'         => 4,
        'roles'           => array(),
        'menu_grants'     => array(),
        'managed_roles'   => array(),
        'snapshots'       => array(),
    );
}

function admino_rm_data() {
    $saved = get_option( 'admino_role_manager', array() );
    $saved = is_array( $saved ) ? $saved : array();
    $data  = admino_rm_default_data();
    foreach ( array( 'roles', 'menu_grants', 'managed_roles', 'snapshots' ) as $key ) {
        if ( isset( $saved[ $key ] ) ) {
            $data[ $key ] = $saved[ $key ];
        }
    }
    foreach ( array( 'roles', 'menu_grants', 'managed_roles', 'snapshots' ) as $key ) {
        if ( ! is_array( $data[ $key ] ) ) {
            $data[ $key ] = admino_rm_default_data()[ $key ];
        }
    }
    $data['version'] = 4;
    return $data;
}

function admino_rm_store_data( $data ) {
    if ( false === get_option( 'admino_role_manager', false ) ) {
        add_option( 'admino_role_manager', $data, '', 'no' );
        return;
    }
    update_option( 'admino_role_manager', $data, false );
}

function admino_rm_current_roles() {
    $user = wp_get_current_user();
    return $user && $user->exists() ? array_values( array_filter( array_map( 'sanitize_key', (array) $user->roles ) ) ) : array();
}

function admino_rm_is_protected_request() {
    return admino_rm_disabled() || ( is_multisite() && is_super_admin() ) || in_array( 'administrator', admino_rm_current_roles(), true );
}

function admino_rm_role_rules( $data, $role ) {
    $rules = isset( $data['roles'][ $role ] ) && is_array( $data['roles'][ $role ] ) ? $data['roles'][ $role ] : array();
    return array(
        'menus'   => isset( $rules['menus'] ) && is_array( $rules['menus'] ) ? $rules['menus'] : array(),
        'plugins' => isset( $rules['plugins'] ) && is_array( $rules['plugins'] ) ? $rules['plugins'] : array(),
    );
}

function admino_rm_role_menu_grants( $data, $role ) {
    return isset( $data['menu_grants'][ $role ] ) && is_array( $data['menu_grants'][ $role ] ) ? $data['menu_grants'][ $role ] : array();
}

function admino_rm_role_has_capability( $role_slug, $capability ) {
    if ( '' === (string) $capability ) return true;
    $role = get_role( $role_slug );
    return $role && ! empty( $role->capabilities[ $capability ] );
}

function admino_rm_role_capability_hash( $role ) {
    $caps = $role instanceof WP_Role ? array_keys( array_filter( $role->capabilities ) ) : array();
    sort( $caps, SORT_STRING );
    return hash( 'sha256', wp_json_encode( $caps ) );
}

function admino_rm_normalize_menu_slug( $slug ) {
    $slug = html_entity_decode( trim( (string) $slug ), ENT_QUOTES, 'UTF-8' );
    return preg_replace( '/[\x00-\x1F\x7F]/u', '', $slug );
}

/**
 * Multiple WordPress roles are additive. Admino follows the same expectation:
 * a restriction applies only when every assigned role restricts the resource.
 */
function admino_rm_effective_menu_rule( $key, $capability = '', $data = null ) {
    if ( admino_rm_is_protected_request() ) {
        return 'allow';
    }
    $data  = is_array( $data ) ? $data : admino_rm_data();
    $roles = admino_rm_current_roles();
    if ( ! $roles ) {
        return 'allow';
    }
    $states       = array();
    $has_explicit = false;
    foreach ( $roles as $role ) {
        $rules = admino_rm_role_rules( $data, $role );
        $state = isset( $rules['menus'][ $key ] ) ? $rules['menus'][ $key ] : 'inherit';
        if ( 'inherit' !== $state ) {
            $has_explicit = true;
        }
        if ( 'grant' === $state || ( 'inherit' === $state && admino_rm_role_has_capability( $role, $capability ) ) ) {
            return 'allow';
        }
        $states[] = 'inherit' === $state ? 'deny' : $state;
    }
    // Without an explicit Admino rule, WordPress' own current_user_can() check
    // decides. Raw role arrays miss per-user caps, user_has_cap filters and
    // role-name capabilities, so they must never remove a menu on their own.
    if ( ! $has_explicit ) {
        return 'allow';
    }
    return in_array( 'hide', $states, true ) ? 'hide' : 'deny';
}

function admino_rm_effective_hidden( $bucket, $key, $data = null ) {
    if ( admino_rm_is_protected_request() ) {
        return false;
    }
    $data  = is_array( $data ) ? $data : admino_rm_data();
    $roles = admino_rm_current_roles();
    if ( ! $roles ) {
        return false;
    }
    foreach ( $roles as $role ) {
        $rules = admino_rm_role_rules( $data, $role );
        if ( empty( $rules[ $bucket ][ $key ] ) ) {
            return false;
        }
    }
    return true;
}

/** Find the installed plugin that registered a menu page callback. */
function admino_rm_menu_hook_plugin( $hook, $plugins ) {
    global $wp_filter;
    if ( empty( $hook ) || ! isset( $wp_filter[ $hook ] ) || ! $wp_filter[ $hook ] instanceof WP_Hook ) {
        return '';
    }
    $plugin_root = trailingslashit( strtolower( wp_normalize_path( WP_PLUGIN_DIR ) ) );
    foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
        foreach ( $callbacks as $callback ) {
            $function = isset( $callback['function'] ) ? $callback['function'] : null;
            if ( ! is_callable( $function ) ) {
                continue;
            }
            try {
                if ( is_array( $function ) ) {
                    $reflection = new ReflectionMethod( $function[0], $function[1] );
                } elseif ( is_string( $function ) && false !== strpos( $function, '::' ) ) {
                    $parts = explode( '::', $function, 2 );
                    $reflection = new ReflectionMethod( $parts[0], $parts[1] );
                } elseif ( is_object( $function ) && ! $function instanceof Closure ) {
                    $reflection = new ReflectionMethod( $function, '__invoke' );
                } else {
                    $reflection = new ReflectionFunction( $function );
                }
            } catch ( ReflectionException $exception ) {
                continue;
            }
            $file = $reflection->getFileName();
            $file = $file ? strtolower( wp_normalize_path( $file ) ) : '';
            if ( 0 !== strpos( $file, $plugin_root ) ) {
                continue;
            }
            $relative = substr( $file, strlen( $plugin_root ) );
            foreach ( $plugins as $basename ) {
                $directory = dirname( $basename );
                if ( '.' === $directory ? $relative === strtolower( $basename ) : 0 === strpos( $relative, strtolower( $directory ) . '/' ) ) {
                    return $basename;
                }
            }
        }
    }
    return '';
}

/** Hide menu entries registered by plugins hidden for every current role. */
function admino_rm_filter_plugin_menus( $data ) {
    global $menu, $submenu;
    $roles = admino_rm_current_roles();
    if ( ! $roles ) {
        return;
    }
    $rules  = admino_rm_role_rules( $data, $roles[0] );
    $hidden = array();
    foreach ( array_keys( array_filter( $rules['plugins'] ) ) as $basename ) {
        if ( admino_rm_effective_hidden( 'plugins', $basename, $data ) ) {
            $hidden[ $basename ] = true;
        }
    }
    if ( ! $hidden ) {
        return;
    }
    if ( ! function_exists( 'get_plugins' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $plugins = array_keys( get_plugins() );
    foreach ( is_array( $submenu ) ? $submenu : array() as $parent => $children ) {
        foreach ( $children as $child ) {
            if ( ! isset( $child[2] ) ) {
                continue;
            }
            $hook = get_plugin_page_hookname( $child[2], $parent );
            $owner = admino_rm_menu_hook_plugin( $hook, $plugins );
            if ( $owner && isset( $hidden[ $owner ] ) ) {
                remove_submenu_page( $parent, $child[2] );
            }
        }
    }
    foreach ( is_array( $menu ) ? $menu : array() as $item ) {
        if ( empty( $item[2] ) ) {
            continue;
        }
        $hook = isset( $item[5] ) ? $item[5] : get_plugin_page_hookname( $item[2], '' );
        $owner = admino_rm_menu_hook_plugin( $hook, $plugins );
        if ( $owner && isset( $hidden[ $owner ] ) && empty( $submenu[ $item[2] ] ) ) {
            remove_menu_page( $item[2] );
        }
    }
}

function admino_rm_menu_key( $type, $slug, $parent = '' ) {
    return 'sub' === $type ? 'sub|' . $parent . '|' . $slug : 'top|' . $slug;
}

function admino_rm_menu_registry() {
    $registry = get_option( 'admino_role_manager_menu_registry', array() );
    if ( ! is_array( $registry ) ) {
        $registry = array();
    }
    return array_merge( array( 'version' => 1, 'items' => array(), 'observations' => array() ), $registry );
}

function admino_rm_store_menu_registry( $registry ) {
    $registry['version'] = 1;
    if ( false === get_option( 'admino_role_manager_menu_registry', false ) ) {
        return add_option( 'admino_role_manager_menu_registry', $registry, '', 'no' );
    } else {
        return update_option( 'admino_role_manager_menu_registry', $registry, false );
    }
}

/**
 * Menu title without live count badges (pending comments, updates, orders...).
 * Those counts change constantly; keeping them would rewrite the registry and
 * signature options on ordinary admin page loads.
 */
function admino_rm_clean_menu_title( $title ) {
    $title = (string) $title;
    if ( false !== strpos( $title, '<' ) ) {
        $badge = '/<span\b[^>]*\bclass\s*=\s*(["\'])[^"\']*\b(?:awaiting-mod|update-plugins|count-\d+|pending-count|plugin-count|update-count|theme-count|menu-counter|processing-count)\b[^"\']*\1[^>]*>(?:[^<]+|<span\b[^>]*>[^<]*<\/span>|<(?!\/?span\b)[^>]*>)*<\/span>/i';
        $title = preg_replace( $badge, '', $title );
    }
    return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $title ) ) );
}

/** Copy of $menu/$submenu with badge-free titles, used only for fingerprinting. */
function admino_rm_menu_without_badges( $items ) {
    if ( ! is_array( $items ) ) {
        return $items;
    }
    foreach ( $items as $index => $item ) {
        if ( ! is_array( $item ) ) {
            continue;
        }
        if ( isset( $item[0] ) && is_string( $item[0] ) ) {
            // A menu entry: array( title, capability, slug, ... ).
            $items[ $index ][0] = admino_rm_clean_menu_title( $item[0] );
        } else {
            // A $submenu parent bucket: list of menu entries.
            $items[ $index ] = admino_rm_menu_without_badges( $item );
        }
    }
    return $items;
}

/** Fingerprint observation data only; access decisions always use live rules. */
function admino_rm_menu_observation_signature( $menu, $submenu ) {
    $menu    = admino_rm_menu_without_badges( $menu );
    $submenu = admino_rm_menu_without_badges( $submenu );
    $allowed = array();
    foreach ( is_array( $menu ) ? $menu : array() as $item ) {
        if ( ! is_array( $item ) || empty( $item[2] ) || preg_match( '/^separator/i', (string) $item[2] ) ) {
            continue;
        }
        $capability = isset( $item[1] ) ? sanitize_key( $item[1] ) : 'read';
        if ( ! array_key_exists( $capability, $allowed ) ) {
            $allowed[$capability] = current_user_can( $capability );
        }
    }
    return hash( 'sha256', serialize( array( 1, $menu, $submenu, $allowed ) ) );
}

function admino_rm_observe_menu_catalog( $catalog ) {
    $roles = admino_rm_current_roles();
    if ( ! $roles ) {
        return false;
    }
    $registry = admino_rm_menu_registry();
    $changed  = false;
    $present_keys = array();
    foreach ( $catalog as $item ) {
        $key = isset( $item['key'] ) ? (string) $item['key'] : '';
        if ( '' === $key ) {
            continue;
        }
        $present_keys[ $key ] = true;
        $public_item = array(
            'key'          => $key,
            'type'         => 'top',
            'slug'         => isset( $item['slug'] ) ? admino_rm_normalize_menu_slug( $item['slug'] ) : '',
            'parent'       => '',
            'title'        => isset( $item['title'] ) ? sanitize_text_field( $item['title'] ) : '',
            'parentTitle'  => '',
            'capability'   => isset( $item['capability'] ) ? sanitize_key( $item['capability'] ) : 'read',
            'capabilities' => isset( $item['capabilities'] ) ? array_values( array_filter( array_map( 'sanitize_key', (array) $item['capabilities'] ) ) ) : array(),
            'children'     => isset( $item['children'] ) ? array_values( array_filter( array_map( 'admino_rm_normalize_menu_slug', (array) $item['children'] ) ) ) : array(),
            'pageTitle'    => isset( $item['pageTitle'] ) ? sanitize_text_field( $item['pageTitle'] ) : '',
            'classes'      => isset( $item['classes'] ) ? sanitize_text_field( $item['classes'] ) : '',
            'id'           => isset( $item['id'] ) ? sanitize_html_class( $item['id'] ) : '',
            'icon'         => isset( $item['icon'] ) ? sanitize_text_field( $item['icon'] ) : '',
            'position'     => isset( $item['position'] ) ? sanitize_text_field( (string) $item['position'] ) : '',
        );
        if ( ! isset( $registry['items'][ $key ] ) || $registry['items'][ $key ] !== $public_item ) {
            $registry['items'][ $key ] = $public_item;
            $changed = true;
        }
        foreach ( $roles as $role ) {
            $observation = array(
                'capability' => $public_item['capability'],
                'allowed'    => current_user_can( $public_item['capability'] ),
                'present'    => true,
            );
            if ( ! isset( $registry['observations'][ $role ][ $key ] ) || $registry['observations'][ $role ][ $key ] !== $observation ) {
                $registry['observations'][ $role ][ $key ] = $observation;
                $changed = true;
            }
        }
    }
    foreach ( $roles as $role ) {
        foreach ( array_keys( $registry['items'] ) as $known_key ) {
            if ( isset( $present_keys[ $known_key ] ) ) {
                continue;
            }
            $previous_capability = isset( $registry['observations'][ $role ][ $known_key ]['capability'] )
                ? sanitize_key( $registry['observations'][ $role ][ $known_key ]['capability'] )
                : '';
            $observation = array( 'capability' => $previous_capability, 'allowed' => false, 'present' => false );
            if ( ! isset( $registry['observations'][ $role ][ $known_key ] ) || $registry['observations'][ $role ][ $known_key ] !== $observation ) {
                $registry['observations'][ $role ][ $known_key ] = $observation;
                $changed = true;
            }
        }
    }
    if ( $changed ) {
        return admino_rm_store_menu_registry( $registry );
    }
    return true;
}

function admino_rm_menu_capability_for_role( $menu_key, $role_slug ) {
    $registry = admino_rm_menu_registry();
    if ( ! empty( $registry['observations'][ $role_slug ][ $menu_key ]['capability'] ) ) {
        return sanitize_key( $registry['observations'][ $role_slug ][ $menu_key ]['capability'] );
    }
    if ( isset( $registry['items'][ $menu_key ]['capability'] ) ) {
        return sanitize_key( $registry['items'][ $menu_key ]['capability'] );
    }
    return '';
}

function admino_rm_restore_granted_menus( &$menu, $catalog, $data ) {
    $present = array();
    foreach ( $catalog as $item ) {
        if ( ! empty( $item['key'] ) ) {
            $present[ $item['key'] ] = true;
        }
    }
    $registry = admino_rm_menu_registry();
    foreach ( isset( $registry['items'] ) && is_array( $registry['items'] ) ? $registry['items'] : array() as $key => $item ) {
        if ( isset( $present[ $key ] ) || empty( $item['slug'] ) ) {
            continue;
        }
        $capability = '';
        foreach ( admino_rm_current_roles() as $role_slug ) {
            $rules = admino_rm_role_rules( $data, $role_slug );
            if ( isset( $rules['menus'][ $key ] ) && 'grant' === $rules['menus'][ $key ] ) {
                $candidate = admino_rm_menu_capability_for_role( $key, $role_slug );
                if ( $candidate && current_user_can( $candidate ) ) {
                    $capability = $candidate;
                    break;
                }
            }
        }
        if ( ! $capability ) {
            continue;
        }
        $restored = array(
            isset( $item['title'] ) ? $item['title'] : $item['slug'],
            $capability,
            $item['slug'],
            isset( $item['pageTitle'] ) && $item['pageTitle'] ? $item['pageTitle'] : ( isset( $item['title'] ) ? $item['title'] : $item['slug'] ),
            isset( $item['classes'] ) ? $item['classes'] : '',
            isset( $item['id'] ) ? $item['id'] : '',
            isset( $item['icon'] ) ? $item['icon'] : '',
        );
        $position = isset( $item['position'] ) && '' !== (string) $item['position'] ? (string) $item['position'] : (string) ( count( $menu ) + 100 );
        while ( isset( $menu[ $position ] ) ) {
            $position = (string) ( (float) $position + 0.0001 );
        }
        $menu[ $position ] = $restored;
    }
    uksort( $menu, function( $a, $b ) { return (float) $a <=> (float) $b; } );
}

function admino_rm_capture_and_apply_menus() {
    global $menu, $submenu;
    if ( admino_rm_disabled() ) {
        return;
    }
    $roles = admino_rm_current_roles();
    $observation_roles = $roles;
    sort( $observation_roles, SORT_STRING );
    $observation_key = implode( '|', $observation_roles );
    $signature = admino_rm_menu_observation_signature( $menu, $submenu );
    $signatures = get_option( 'admino_role_manager_menu_signatures', array() );
    $signatures = is_array( $signatures ) ? $signatures : array();
    $is_settings_page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) && 'admnl_option_settings' === wp_unslash( $_GET['page'] ) && current_user_can( 'manage_options' );
    $observe = $is_settings_page || ! isset( $signatures[$observation_key] ) || $signatures[$observation_key] !== $signature;
    $protected = admino_rm_is_protected_request();
    if ( $protected && ! $observe ) {
        return;
    }
    $catalog = array();
    $children_map = array();
    $capability_map = array();

    foreach ( is_array( $menu ) ? $menu : array() as $position => $item ) {
        if ( ! is_array( $item ) || empty( $item[2] ) || preg_match( '/^separator/i', (string) $item[2] ) ) {
            continue;
        }
        $slug = admino_rm_normalize_menu_slug( $item[2] );
        $title = admino_rm_clean_menu_title( isset( $item[0] ) ? $item[0] : $slug );
        $title = '' !== $title ? $title : $slug;
        $capability = isset( $item[1] ) ? sanitize_key( $item[1] ) : 'read';
        $capability_map[ $slug ] = array( $capability );
        $catalog[] = array(
            'key' => admino_rm_menu_key( 'top', $slug ), 'type' => 'top', 'slug' => $slug, 'parent' => '', 'title' => $title, 'parentTitle' => '',
            'capability' => $capability, 'capabilities' => array( $capability ), 'pageTitle' => isset( $item[3] ) ? $item[3] : $title,
            'classes' => isset( $item[4] ) ? $item[4] : '', 'id' => isset( $item[5] ) ? $item[5] : '', 'icon' => isset( $item[6] ) ? $item[6] : '',
            'position' => (string) $position,
        );
    }
    foreach ( is_array( $submenu ) ? $submenu : array() as $parent => $children ) {
        foreach ( is_array( $children ) ? $children : array() as $child ) {
            if ( ! is_array( $child ) || empty( $child[2] ) ) {
                continue;
            }
            $children_map[ (string) $parent ][] = (string) $child[2];
        }
    }
    foreach ( $catalog as &$catalog_item ) {
        $item_capabilities = isset( $capability_map[ $catalog_item['slug'] ] ) ? $capability_map[ $catalog_item['slug'] ] : array( $catalog_item['capability'] );
        $catalog_item['capabilities'] = array_values( array_unique( array_filter( $item_capabilities ) ) );
        $catalog_item['children'] = isset( $children_map[ $catalog_item['slug'] ] ) ? array_values( array_unique( array_map( 'admino_rm_normalize_menu_slug', $children_map[ $catalog_item['slug'] ] ) ) ) : array();
    }
    unset( $catalog_item );
    $GLOBALS['admino_rm_menu_catalog'] = $catalog;
    $GLOBALS['admino_rm_menu_children'] = $children_map;
    if ( $observe && admino_rm_observe_menu_catalog( $catalog ) && $roles && ( ! isset( $signatures[$observation_key] ) || $signatures[$observation_key] !== $signature ) ) {
        unset( $signatures[$observation_key] );
        $signatures[$observation_key] = $signature;
        $signatures = array_slice( $signatures, -64, null, true );
        update_option( 'admino_role_manager_menu_signatures', $signatures, true );
    }

    if ( $protected ) {
        return;
    }
    $data = admino_rm_data();
    admino_rm_restore_granted_menus( $menu, $catalog, $data );
    foreach ( $catalog as $item ) {
        $state = admino_rm_effective_menu_rule( $item['key'], $item['capability'], $data );
        if ( 'allow' === $state ) {
            continue;
        }
        remove_menu_page( $item['slug'] );
    }
    admino_rm_filter_plugin_menus( $data );
}
add_action( 'admin_menu', 'admino_rm_capture_and_apply_menus', PHP_INT_MAX );

function admino_rm_slug_matches_request( $slug ) {
    global $pagenow;
    $slug = html_entity_decode( (string) $slug );
    if ( '' === $slug ) {
        return false;
    }
    if ( false === strpos( $slug, '.php' ) ) {
        return isset( $_GET['page'] ) && sanitize_text_field( wp_unslash( $_GET['page'] ) ) === $slug;
    }
    $parts = wp_parse_url( $slug );
    $path  = isset( $parts['path'] ) ? basename( $parts['path'] ) : '';
    if ( $path !== $pagenow ) {
        return false;
    }
    if ( empty( $parts['query'] ) ) {
        return true;
    }
    parse_str( $parts['query'], $expected );
    foreach ( $expected as $key => $value ) {
        $actual = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
        if ( (string) $value !== $actual ) {
            return false;
        }
    }
    return true;
}

function admino_rm_enforce_direct_access() {
    global $pagenow;
    if ( admino_rm_is_protected_request() || wp_doing_ajax() || in_array( $pagenow, array( 'admin-post.php', 'async-upload.php' ), true ) ) {
        return;
    }
    $data = admino_rm_data();
    $keys = array();
    foreach ( admino_rm_current_roles() as $role ) {
        $rules = admino_rm_role_rules( $data, $role );
        $keys  = array_merge( $keys, array_keys( $rules['menus'] ) );
    }
    foreach ( array_unique( $keys ) as $key ) {
        $menu_item = null;
        foreach ( isset( $GLOBALS['admino_rm_menu_catalog'] ) ? $GLOBALS['admino_rm_menu_catalog'] : array() as $candidate ) {
            if ( isset( $candidate['key'] ) && $key === $candidate['key'] ) { $menu_item = $candidate; break; }
        }
        if ( ! $menu_item ) {
            $registry = admino_rm_menu_registry();
            if ( isset( $registry['items'][ $key ] ) && is_array( $registry['items'][ $key ] ) ) {
                $menu_item = $registry['items'][ $key ];
            }
        }
        if ( ! $menu_item || 'deny' !== admino_rm_effective_menu_rule( $key, isset( $menu_item['capability'] ) ? $menu_item['capability'] : '', $data ) ) {
            continue;
        }
        $slug  = isset( $menu_item['slug'] ) ? $menu_item['slug'] : '';
        $children = isset( $GLOBALS['admino_rm_menu_children'][ $slug ] ) ? $GLOBALS['admino_rm_menu_children'][ $slug ] : ( isset( $menu_item['children'] ) ? (array) $menu_item['children'] : array() );
        $blocked = admino_rm_slug_matches_request( $slug );
        foreach ( $children as $child_slug ) {
            if ( admino_rm_slug_matches_request( $child_slug ) ) {
                $blocked = true;
                break;
            }
        }
        if ( $blocked ) {
            wp_die(
                esc_html__( 'نقش کاربری شما اجازه دسترسی به این صفحه را ندارد.', 'admino-l' ),
                esc_html__( 'دسترسی محدود شده است', 'admino-l' ),
                array( 'response' => 403, 'back_link' => true )
            );
        }
    }
}
add_action( 'current_screen', 'admino_rm_enforce_direct_access', 100 );

function admino_rm_filter_plugins( $plugins ) {
    global $pagenow;
    if ( 'plugins.php' !== $pagenow || admino_rm_is_protected_request() || ! is_array( $plugins ) ) {
        return $plugins;
    }
    $data = admino_rm_data();
    foreach ( array_keys( $plugins ) as $basename ) {
        if ( admino_rm_effective_hidden( 'plugins', $basename, $data ) ) {
            unset( $plugins[ $basename ] );
        }
    }
    return $plugins;
}
add_filter( 'all_plugins', 'admino_rm_filter_plugins', 100 );

function admino_rm_capability_label( $cap ) {
    $labels = array(
        'read' => 'خواندن و ورود به پیشخوان', 'view_admin_dashboard' => 'ورود به پیشخوان در ووکامرس', 'edit_posts' => 'ویرایش نوشته‌ها', 'edit_others_posts' => 'ویرایش نوشته‌های دیگران',
        'publish_posts' => 'انتشار نوشته‌ها', 'delete_posts' => 'حذف نوشته‌ها', 'delete_others_posts' => 'حذف نوشته‌های دیگران',
        'edit_pages' => 'ویرایش برگه‌ها', 'edit_others_pages' => 'ویرایش برگه‌های دیگران', 'publish_pages' => 'انتشار برگه‌ها',
        'delete_pages' => 'حذف برگه‌ها', 'upload_files' => 'بارگذاری رسانه', 'moderate_comments' => 'مدیریت دیدگاه‌ها',
        'manage_categories' => 'مدیریت دسته‌ها', 'manage_links' => 'مدیریت پیوندها', 'edit_users' => 'ویرایش کاربران',
        'create_users' => 'ساخت کاربر', 'delete_users' => 'حذف کاربران', 'list_users' => 'مشاهده کاربران',
        'promote_users' => 'تغییر نقش کاربران', 'remove_users' => 'حذف کاربران از سایت', 'manage_options' => 'مدیریت تنظیمات سایت',
        'activate_plugins' => 'فعال و غیرفعال‌کردن افزونه‌ها', 'install_plugins' => 'نصب افزونه‌ها', 'update_plugins' => 'به‌روزرسانی افزونه‌ها',
        'delete_plugins' => 'حذف افزونه‌ها', 'edit_plugins' => 'ویرایش فایل افزونه‌ها', 'switch_themes' => 'تغییر پوسته',
        'install_themes' => 'نصب پوسته‌ها', 'update_themes' => 'به‌روزرسانی پوسته‌ها', 'delete_themes' => 'حذف پوسته‌ها',
        'edit_theme_options' => 'مدیریت تنظیمات پوسته', 'edit_themes' => 'ویرایش فایل پوسته‌ها', 'export' => 'برون‌بری اطلاعات',
        'import' => 'درون‌ریزی اطلاعات', 'view_site_health_checks' => 'مشاهده سلامت سایت', 'update_core' => 'به‌روزرسانی وردپرس',
        'unfiltered_html' => 'ثبت HTML بدون پالایش', 'unfiltered_upload' => 'بارگذاری فایل بدون محدودیت نوع',
    );
    if ( isset( $labels[ $cap ] ) ) {
        return $labels[ $cap ];
    }
    return ucwords( str_replace( '_', ' ', $cap ) );
}

function admino_rm_capability_group( $cap ) {
    if ( preg_match( '/(plugin|update_core)/', $cap ) ) return 'افزونه‌ها و به‌روزرسانی';
    if ( preg_match( '/(theme|customize)/', $cap ) ) return 'ظاهر و پوسته';
    if ( preg_match( '/(user|role)/', $cap ) ) return 'کاربران و نقش‌ها';
    if ( preg_match( '/(comment)/', $cap ) ) return 'دیدگاه‌ها';
    if ( preg_match( '/(page)/', $cap ) ) return 'برگه‌ها';
    if ( preg_match( '/(post|categor|term|tag)/', $cap ) ) return 'نوشته‌ها و محتوا';
    if ( preg_match( '/(upload|media|file)/', $cap ) ) return 'رسانه و فایل‌ها';
    if ( preg_match( '/(woocommerce|product|shop_order|coupon)/', $cap ) ) return 'فروشگاه';
    if ( preg_match( '/(option|setting|export|import|health)/', $cap ) ) return 'تنظیمات و ابزارها';
    return 'سایر و دسترسی‌های افزونه‌ها';
}

function admino_rm_capability_catalog() {
    $all = array( 'read', 'view_admin_dashboard', 'edit_posts', 'publish_posts', 'delete_posts', 'upload_files', 'moderate_comments', 'manage_options' );
    foreach ( wp_roles()->roles as $role ) {
        $all = array_merge( $all, array_keys( isset( $role['capabilities'] ) ? $role['capabilities'] : array() ) );
    }
    $dangerous = array( 'manage_options', 'edit_users', 'create_users', 'delete_users', 'promote_users', 'remove_users', 'activate_plugins', 'install_plugins', 'update_plugins', 'delete_plugins', 'edit_plugins', 'switch_themes', 'install_themes', 'update_themes', 'delete_themes', 'edit_themes', 'update_core', 'unfiltered_html', 'unfiltered_upload' );
    $catalog = array();
    foreach ( array_unique( array_filter( array_map( 'sanitize_key', $all ) ) ) as $cap ) {
        if ( 'do_not_allow' === $cap ) continue;
        $catalog[] = array(
            'key'         => $cap,
            'label'       => admino_rm_capability_label( $cap ),
            'group'       => admino_rm_capability_group( $cap ),
            'dangerous'   => in_array( $cap, $dangerous, true ),
            'protected'   => 'manage_options' === $cap,
            'description' => 'manage_options' === $cap ? 'این دسترسی مخصوص مدیر کل است و به نقش‌های دیگر واگذار نمی‌شود.' : ( in_array( $cap, $dangerous, true ) ? 'این دسترسی حساس است و می‌تواند امنیت یا مدیریت سایت را تغییر دهد.' : 'اجازه اجرای این قابلیت برای نقش انتخاب‌شده.' ),
        );
    }
    usort( $catalog, function( $a, $b ) { return strnatcasecmp( $a['group'] . $a['label'], $b['group'] . $b['label'] ); } );
    return $catalog;
}

function admino_rm_role_payload() {
    $data = admino_rm_data();
    $counts = count_users();
    $roles = array();
    foreach ( wp_roles()->roles as $slug => $role ) {
        $rules = admino_rm_role_rules( $data, $slug );
        $roles[ $slug ] = array(
            'slug'         => $slug,
            'name'         => translate_user_role( $role['name'] ),
            'capabilities' => array_values( array_keys( array_filter( isset( $role['capabilities'] ) ? $role['capabilities'] : array() ) ) ),
            'capabilityHash' => admino_rm_role_capability_hash( get_role( $slug ) ),
            'userCount'    => isset( $counts['avail_roles'][ $slug ] ) ? (int) $counts['avail_roles'][ $slug ] : 0,
            'managed'      => in_array( $slug, (array) $data['managed_roles'], true ),
            'protected'    => 'administrator' === $slug,
            'menus'        => $rules['menus'],
            'menuGrants'   => admino_rm_role_menu_grants( $data, $slug ),
            'plugins'      => array_values( array_keys( array_filter( $rules['plugins'] ) ) ),
        );
    }
    return $roles;
}

function admino_rm_settings_menu_catalog() {
    $registry = admino_rm_menu_registry();
    $items    = isset( $registry['items'] ) && is_array( $registry['items'] ) ? $registry['items'] : array();
    foreach ( isset( $GLOBALS['admino_rm_menu_catalog'] ) && is_array( $GLOBALS['admino_rm_menu_catalog'] ) ? $GLOBALS['admino_rm_menu_catalog'] : array() as $item ) {
        if ( ! empty( $item['key'] ) ) {
            $items[ $item['key'] ] = $item;
        }
    }
    foreach ( $items as $key => &$item ) {
        $item['roleObservations'] = array();
        foreach ( isset( $registry['observations'] ) && is_array( $registry['observations'] ) ? $registry['observations'] : array() as $role_slug => $observations ) {
            if ( isset( $observations[ $key ] ) && is_array( $observations[ $key ] ) ) {
                $item['roleObservations'][ $role_slug ] = $observations[ $key ];
            }
        }
    }
    unset( $item );
    return array_values( $items );
}

function admino_rm_plugin_catalog() {
    if ( ! function_exists( 'get_plugins' ) ) require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $active = (array) get_option( 'active_plugins', array() );
    $items = array();
    foreach ( get_plugins() as $basename => $plugin ) {
        $items[] = array(
            'basename' => $basename,
            'name'     => isset( $plugin['Name'] ) ? $plugin['Name'] : $basename,
            'version'  => isset( $plugin['Version'] ) ? $plugin['Version'] : '',
            'author'   => isset( $plugin['Author'] ) ? wp_strip_all_tags( $plugin['Author'] ) : '',
            'active'   => in_array( $basename, $active, true ) || ( is_multisite() && is_plugin_active_for_network( $basename ) ),
        );
    }
    usort( $items, function( $a, $b ) { return strnatcasecmp( $a['name'], $b['name'] ); } );
    return $items;
}

function admino_rm_bootstrap_payload() {
    $data = admino_rm_data();
    return array(
        'roles'        => admino_rm_role_payload(),
        'capabilities' => admino_rm_capability_catalog(),
        'menus'        => admino_rm_settings_menu_catalog(),
        'plugins'      => admino_rm_plugin_catalog(),
        'snapshots'    => array_values( isset( $data['snapshots'] ) ? $data['snapshots'] : array() ),
        'currentRoles' => admino_rm_current_roles(),
        'rescueMode'   => admino_rm_disabled(),
    );
}

function admino_rm_snapshot( &$data, $role_slug, $action ) {
    $role = get_role( $role_slug );
    $roles = wp_roles()->roles;
    $snapshot = array(
        'id'           => wp_generate_uuid4(),
        'role'         => $role_slug,
        'name'         => isset( $roles[ $role_slug ]['name'] ) ? $roles[ $role_slug ]['name'] : $role_slug,
        'capabilities' => $role ? $role->capabilities : array(),
        'rules'        => admino_rm_role_rules( $data, $role_slug ),
        'menuGrants'   => admino_rm_role_menu_grants( $data, $role_slug ),
        'managed'      => in_array( $role_slug, (array) $data['managed_roles'], true ),
        'action'       => sanitize_text_field( $action ),
        'timestamp'    => time(),
        'date'         => wp_date( 'Y/m/d - H:i' ),
        'user'         => get_current_user_id(),
        'userName'     => wp_get_current_user()->display_name,
    );
    array_unshift( $data['snapshots'], $snapshot );
    $data['snapshots'] = array_slice( $data['snapshots'], 0, 10 );
    return $snapshot['id'];
}

function admino_rm_set_role_name( $slug, $name ) {
    $wp_roles = wp_roles();
    if ( ! isset( $wp_roles->roles[ $slug ] ) ) return false;
    $wp_roles->roles[ $slug ]['name'] = $name;
    $wp_roles->role_names[ $slug ] = $name;
    if ( $wp_roles->use_db ) update_option( $wp_roles->role_key, $wp_roles->roles );
    return true;
}

function admino_rm_authorize_ajax() {
    check_ajax_referer( 'admino_role_manager_nonce', 'security' );
    // Changing roles must require user-role privileges, not only settings access.
    if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'promote_users' ) || ( is_multisite() && ! is_super_admin() ) ) {
        wp_send_json_error( array( 'message' => 'شما اجازه مدیریت نقش‌ها را ندارید.' ), 403 );
    }
    if ( admino_rm_disabled() ) {
        wp_send_json_error( array( 'message' => 'Role Manager از طریق Rescue Mode غیرفعال شده است.' ), 409 );
    }
}

function admino_rm_sanitize_rules( $raw ) {
    $clean = array( 'menus' => array(), 'plugins' => array() );
    if ( isset( $raw['menuRules'] ) && is_array( $raw['menuRules'] ) ) {
        foreach ( $raw['menuRules'] as $record ) {
            if ( ! is_array( $record ) ) continue;
            $key   = isset( $record['key'] ) ? sanitize_text_field( $record['key'] ) : '';
            $state = isset( $record['state'] ) ? sanitize_key( $record['state'] ) : '';
            if ( 0 === strpos( $key, 'top|' ) && in_array( $state, array( 'grant', 'hide', 'deny' ), true ) ) $clean['menus'][ $key ] = $state;
        }
    } else {
        foreach ( isset( $raw['menus'] ) && is_array( $raw['menus'] ) ? $raw['menus'] : array() as $key => $state ) {
            $key   = sanitize_text_field( $key );
            $state = sanitize_key( $state );
            if ( 0 === strpos( $key, 'top|' ) && in_array( $state, array( 'grant', 'hide', 'deny' ), true ) ) $clean['menus'][ $key ] = $state;
        }
    }
    ksort( $clean['menus'], SORT_STRING );
    foreach ( isset( $raw['plugins'] ) && is_array( $raw['plugins'] ) ? $raw['plugins'] : array() as $key => $value ) {
        $basename = is_int( $key ) ? $value : ( $value ? $key : '' );
        $basename = plugin_basename( sanitize_text_field( $basename ) ); if ( $basename ) $clean['plugins'][ $basename ] = true;
    }
    return $clean;
}

function admino_rm_ajax_save_role() {
    admino_rm_authorize_ajax();
    $raw = isset( $_POST['settings'] ) && is_string( $_POST['settings'] ) ? json_decode( wp_unslash( $_POST['settings'] ), true ) : null;
    $slug = isset( $raw['role'] ) ? sanitize_key( $raw['role'] ) : '';
    $role = get_role( $slug );
    if ( ! $role || ! is_array( $raw ) ) wp_send_json_error( array( 'message' => 'نقش انتخاب‌شده معتبر نیست.' ), 400 );

    if ( 'administrator' === $slug ) {
        wp_send_json_error( array( 'message' => 'نقش مدیر کل فقط قابل مشاهده است و از طریق Admino تغییر نمی‌کند.' ), 403 );
    }
    $expected_hash = isset( $raw['capabilityHash'] ) ? sanitize_text_field( $raw['capabilityHash'] ) : '';
    if ( $expected_hash && ! hash_equals( admino_rm_role_capability_hash( $role ), $expected_hash ) ) {
        wp_send_json_error( array( 'message' => 'دسترسی‌های این نقش هم‌زمان توسط وردپرس یا افزونه دیگری تغییر کرده‌اند. صفحه را تازه‌سازی کنید تا تغییری ناخواسته بازنویسی نشود.' ), 409 );
    }
    $capability_changes = array();
    foreach ( isset( $raw['capabilityChanges'] ) && is_array( $raw['capabilityChanges'] ) ? $raw['capabilityChanges'] : array() as $change ) {
        if ( ! is_array( $change ) || empty( $change['key'] ) ) {
            continue;
        }
        $cap = sanitize_key( $change['key'] );
        if ( $cap && 'do_not_allow' !== $cap ) {
            $capability_changes[ $cap ] = ! empty( $change['enabled'] );
        }
    }
    if ( ! empty( $capability_changes['manage_options'] ) ) {
        wp_send_json_error( array( 'message' => 'دسترسی «مدیریت تنظیمات سایت» فقط برای نقش مدیر کل قابل استفاده است.' ), 400 );
    }
    $rules = admino_rm_sanitize_rules( $raw );
    if ( isset( $raw['menuRules'] ) && is_array( $raw['menuRules'] ) && count( $raw['menuRules'] ) !== count( $rules['menus'] ) ) {
        wp_send_json_error( array( 'message' => 'یک یا چند قانون منوی پیشخوان در مسیر ذخیره حذف شد؛ هیچ تغییری ثبت نشد.' ), 400 );
    }
    if ( in_array( $slug, admino_rm_current_roles(), true ) ) {
        foreach ( $rules['menus'] as $key => $state ) {
            if ( 'grant' !== $state && false !== strpos( $key, 'admnl_option_settings' ) ) {
                wp_send_json_error( array( 'message' => 'مسیر Role Manager را نمی‌توانید برای نقش فعلی خود مخفی یا مسدود کنید.' ), 400 );
            }
        }
    }

    $data = admino_rm_data();
    $registered_roles = wp_roles()->roles;
    $old_role_name = isset( $registered_roles[ $slug ]['name'] ) ? $registered_roles[ $slug ]['name'] : $slug;
    $old_role_caps   = $role->capabilities;
    $old_menu_grants = admino_rm_role_menu_grants( $data, $slug );
    $old_managed_caps = array();
    foreach ( $old_menu_grants as $managed_caps ) $old_managed_caps = array_merge( $old_managed_caps, is_array( $managed_caps ) ? $managed_caps : array() );
    $old_managed_caps = array_values( array_unique( array_filter( array_map( 'sanitize_key', $old_managed_caps ) ) ) );
    $desired_grant_caps = array();
    $new_menu_grants = array();
    foreach ( $rules['menus'] as $menu_key => $menu_state ) {
        if ( 'grant' !== $menu_state ) continue;
        $menu_capability = admino_rm_menu_capability_for_role( $menu_key, $slug );
        if ( ! $menu_capability ) {
            wp_send_json_error( array( 'message' => 'دسترسی این منو شناسایی نشد. یک‌بار صفحه مربوط را با مدیر کل باز کنید و دوباره تلاش کنید.' ), 409 );
        }
        $desired_grant_caps[] = $menu_capability;
        $explicitly_enabled = isset( $capability_changes[ $menu_capability ] ) && $capability_changes[ $menu_capability ];
        if ( 'manage_options' === $menu_capability && empty( $role->capabilities[ $menu_capability ] ) && ! $explicitly_enabled ) {
            wp_send_json_error( array( 'message' => 'این صفحه فقط برای نقش مدیر کل قابل استفاده است.' ), 400 );
        }
        if ( in_array( $menu_capability, $old_managed_caps, true ) || ( empty( $role->capabilities[ $menu_capability ] ) && ! $explicitly_enabled ) ) {
            $new_menu_grants[ $menu_key ][] = $menu_capability;
        }
    }
    $desired_grant_caps = array_values( array_unique( $desired_grant_caps ) );
    admino_rm_snapshot( $data, $slug, 'ذخیره تغییرات نقش' );

    foreach ( $capability_changes as $cap => $enabled ) {
        if ( $enabled ) {
            $role->add_cap( $cap, true );
        } else {
            $role->remove_cap( $cap );
        }
    }
    foreach ( $old_managed_caps as $old_managed_cap ) {
        $explicitly_kept = isset( $capability_changes[ $old_managed_cap ] ) && $capability_changes[ $old_managed_cap ];
        if ( ! in_array( $old_managed_cap, $desired_grant_caps, true ) && ! $explicitly_kept ) {
            $role->remove_cap( $old_managed_cap );
        }
    }
    foreach ( $desired_grant_caps as $cap ) {
        $role->add_cap( $cap, true );
    }
    if ( in_array( $slug, admino_rm_current_roles(), true ) && current_user_can( 'manage_options' ) && empty( $role->capabilities['manage_options'] ) ) {
        admino_rm_apply_capabilities( $role, $old_role_caps );
        wp_send_json_error( array( 'message' => 'نمی‌توانید دسترسی مدیریت تنظیمات را از نقش فعلی خود حذف کنید.' ), 400 );
    }
    $name = isset( $raw['name'] ) ? sanitize_text_field( $raw['name'] ) : '';
    if ( $name ) admino_rm_set_role_name( $slug, $name );
    $data['roles'][ $slug ] = $rules;
    $data['menu_grants'][ $slug ] = array_map( 'array_values', $new_menu_grants );
    admino_rm_store_data( $data );
    $verified = admino_rm_data();
    if ( ! isset( $verified['roles'][ $slug ] ) || $verified['roles'][ $slug ] !== $rules || admino_rm_role_menu_grants( $verified, $slug ) !== $data['menu_grants'][ $slug ] ) {
        admino_rm_apply_capabilities( $role, $old_role_caps );
        admino_rm_set_role_name( $slug, $old_role_name );
        wp_send_json_error( array( 'message' => 'ذخیره محدودیت‌های نقش تأیید نشد؛ دوباره تلاش کنید.' ), 500 );
    }
    wp_send_json_success( array( 'message' => 'نقش و قوانین پیشخوان با موفقیت ذخیره شد.', 'role' => $slug, 'menus' => $rules['menus'], 'menuRuleCount' => count( $rules['menus'] ), 'capabilities' => array_values( array_keys( array_filter( $role->capabilities ) ) ), 'capabilityHash' => admino_rm_role_capability_hash( $role ), 'menuGrants' => $data['menu_grants'][ $slug ], 'snapshots' => array_values( $data['snapshots'] ) ) );
}
add_action( 'wp_ajax_admino_rm_save_role', 'admino_rm_ajax_save_role' );

function admino_rm_ajax_create_role() {
    admino_rm_authorize_ajax();
    $slug = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
    $name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
    $base = isset( $_POST['base'] ) ? sanitize_key( wp_unslash( $_POST['base'] ) ) : '';
    if ( ! $slug || ! $name || get_role( $slug ) || ! get_role( $base ) || 'administrator' === $base || in_array( $slug, array( 'administrator', 'super_admin' ), true ) ) {
        wp_send_json_error( array( 'message' => 'نام، شناسه یا نقش پایه معتبر نیست.' ), 400 );
    }
    $base_role = get_role( $base );
    $new_capabilities = $base_role->capabilities;
    unset( $new_capabilities['manage_options'] );
    $new_capabilities['read'] = true;
    $new_capabilities['view_admin_dashboard'] = true;
    $created = add_role( $slug, $name, $new_capabilities );
    if ( ! $created ) wp_send_json_error( array( 'message' => 'ساخت نقش انجام نشد.' ), 500 );
    $data = admino_rm_data();
    $data['managed_roles'][] = $slug;
    $data['managed_roles'] = array_values( array_unique( $data['managed_roles'] ) );
    $data['roles'][ $slug ] = array( 'menus' => array(), 'plugins' => array() );
    $data['menu_grants'][ $slug ] = array();
    admino_rm_snapshot( $data, $slug, 'ایجاد نقش سفارشی' );
    admino_rm_store_data( $data );
    wp_send_json_success( array( 'message' => 'نقش جدید ساخته شد.', 'role' => $slug ) );
}
add_action( 'wp_ajax_admino_rm_create_role', 'admino_rm_ajax_create_role' );

function admino_rm_reassign_users( $from, $to ) {
    do {
        $users = get_users( array( 'role' => $from, 'fields' => 'ID', 'number' => 200 ) );
        foreach ( $users as $user_id ) {
            $user = new WP_User( $user_id );
            if ( ! in_array( $to, (array) $user->roles, true ) ) {
                $user->add_role( $to );
            }
            $user->remove_role( $from );
        }
    } while ( count( $users ) === 200 );
}

function admino_rm_ajax_delete_role() {
    admino_rm_authorize_ajax();
    $slug = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
    $replacement = isset( $_POST['replacement'] ) ? sanitize_key( wp_unslash( $_POST['replacement'] ) ) : '';
    $data = admino_rm_data();
    if ( ! get_role( $slug ) || ! get_role( $replacement ) || $slug === $replacement || ! in_array( $slug, (array) $data['managed_roles'], true ) || in_array( $slug, admino_rm_current_roles(), true ) ) {
        wp_send_json_error( array( 'message' => 'این نقش قابل حذف نیست یا نقش جایگزین معتبر نیست.' ), 400 );
    }
    admino_rm_snapshot( $data, $slug, 'حذف نقش سفارشی' );
    admino_rm_reassign_users( $slug, $replacement );
    remove_role( $slug );
    unset( $data['roles'][ $slug ] );
    unset( $data['menu_grants'][ $slug ] );
    $data['managed_roles'] = array_values( array_diff( $data['managed_roles'], array( $slug ) ) );
    admino_rm_store_data( $data );
    wp_send_json_success( array( 'message' => 'کاربران منتقل و نقش سفارشی حذف شد.' ) );
}
add_action( 'wp_ajax_admino_rm_delete_role', 'admino_rm_ajax_delete_role' );

function admino_rm_apply_capabilities( $role, $capabilities ) {
    // These keys come from WordPress role snapshots, including plugin-defined caps.
    $capabilities = (array) $capabilities;
    foreach ( array_keys( array_diff_key( $role->capabilities, $capabilities ) ) as $cap ) $role->remove_cap( $cap );
    foreach ( $capabilities as $cap => $grant ) $role->add_cap( $cap, (bool) $grant );
}

function admino_rm_ajax_restore_snapshot() {
    admino_rm_authorize_ajax();
    $id = isset( $_POST['snapshot'] ) ? sanitize_text_field( wp_unslash( $_POST['snapshot'] ) ) : '';
    $data = admino_rm_data();
    $target = null;
    foreach ( $data['snapshots'] as $snapshot ) if ( isset( $snapshot['id'] ) && hash_equals( (string) $snapshot['id'], $id ) ) { $target = $snapshot; break; }
    if ( ! $target || empty( $target['role'] ) || ! is_string( $target['role'] ) || ! isset( $target['name'], $target['capabilities'], $target['rules'] ) || ! is_array( $target['capabilities'] ) || ! is_array( $target['rules'] ) ) {
        wp_send_json_error( array( 'message' => 'این نسخه قابل بازیابی نیست.' ), 400 );
    }
    if ( 'administrator' === $target['role'] ) {
        wp_send_json_error( array( 'message' => 'نسخه‌های نقش مدیر کل فقط قابل مشاهده‌اند و بازیابی نمی‌شوند.' ), 403 );
    }
    $slug = $target['role'];
    $name = sanitize_text_field( $target['name'] );
    $restored_capabilities = array_map( 'boolval', $target['capabilities'] );
    // Snapshot rules were sanitized when saved; preserve inherited and legacy keys.
    $rules = admino_rm_role_rules( array( 'roles' => array( $slug => $target['rules'] ) ), $slug );
    if ( in_array( $slug, admino_rm_current_roles(), true ) ) {
        if ( empty( $restored_capabilities['manage_options'] ) ) {
            wp_send_json_error( array( 'message' => 'نمی‌توانید دسترسی مدیریت تنظیمات را از نقش فعلی خود حذف کنید.' ), 400 );
        }
        foreach ( $rules['menus'] as $key => $state ) {
            if ( in_array( $state, array( 'hide', 'deny' ), true ) && false !== strpos( $key, 'admnl_option_settings' ) ) {
                wp_send_json_error( array( 'message' => 'مسیر Role Manager را نمی‌توانید برای نقش فعلی خود مخفی یا مسدود کنید.' ), 400 );
            }
        }
    }
    $previous_data = $data;
    $role = get_role( $slug );
    $previous_capabilities = $role ? $role->capabilities : null;
    $previous_name = $role ? wp_roles()->roles[ $slug ]['name'] : '';
    if ( $role ) {
        admino_rm_snapshot( $data, $slug, 'نسخه پیش از بازیابی' );
        admino_rm_apply_capabilities( $role, $restored_capabilities );
        admino_rm_set_role_name( $slug, $name );
    } else {
        $role = add_role( $slug, $name, $restored_capabilities );
    }
    if ( ! $role ) wp_send_json_error( array( 'message' => 'بازیابی نقش انجام نشد.' ), 500 );
    $data['roles'][ $slug ] = $rules;
    $data['menu_grants'][ $slug ] = isset( $target['menuGrants'] ) && is_array( $target['menuGrants'] ) ? $target['menuGrants'] : array();
    $data['managed_roles'] = array_values( array_diff( $data['managed_roles'], array( $slug ) ) );
    if ( ! empty( $target['managed'] ) ) $data['managed_roles'][] = $slug;
    $data['managed_roles'] = array_values( array_unique( $data['managed_roles'] ) );
    admino_rm_store_data( $data );
    $verified = admino_rm_data();
    $registered_roles = wp_roles()->use_db ? get_option( wp_roles()->role_key, array() ) : wp_roles()->roles;
    $verified_capabilities = isset( $registered_roles[ $slug ]['capabilities'] ) ? $registered_roles[ $slug ]['capabilities'] : array();
    ksort( $verified_capabilities );
    ksort( $restored_capabilities );
    if ( ! isset( $registered_roles[ $slug ] ) || $verified_capabilities !== $restored_capabilities || $registered_roles[ $slug ]['name'] !== $name || ! isset( $verified['roles'][ $slug ] ) || $verified['roles'][ $slug ] !== $rules || admino_rm_role_menu_grants( $verified, $slug ) !== $data['menu_grants'][ $slug ] || $verified['managed_roles'] !== $data['managed_roles'] ) {
        if ( null === $previous_capabilities ) {
            remove_role( $slug );
        } else {
            admino_rm_apply_capabilities( $role, $previous_capabilities );
            admino_rm_set_role_name( $slug, $previous_name );
        }
        admino_rm_store_data( $previous_data );
        wp_send_json_error( array( 'message' => 'بازیابی نقش انجام نشد.' ), 500 );
    }
    $restored_roles = admino_rm_role_payload();
    wp_send_json_success( array( 'message' => 'نسخه انتخاب‌شده با موفقیت بازیابی شد.', 'role' => $slug, 'restoredRole' => $restored_roles[ $slug ], 'snapshots' => array_values( $verified['snapshots'] ) ) );
}
add_action( 'wp_ajax_admino_rm_restore_snapshot', 'admino_rm_ajax_restore_snapshot' );

function admino_rm_enqueue_assets() {
    if ( ! isset( $_GET['page'] ) || 'admnl_option_settings' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) return;
    $version = ADMNL_VERSION . '-role-manager-20260823-v11';
    wp_enqueue_style( 'admino-role-manager', ADMNL_ASSETS . '/css/admino-role-manager.css', array( 'dashicons' ), ADMNL_VERSION . '-role-manager-list-5' );
    wp_enqueue_script( 'admino-role-manager', ADMNL_ASSETS . '/js/admino-role-manager.js', array(), $version, true );
    wp_localize_script( 'admino-role-manager', 'adminoRoleManager', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'admino_role_manager_nonce' ),
        'data'    => admino_rm_bootstrap_payload(),
    ) );
}
add_action( 'admin_enqueue_scripts', 'admino_rm_enqueue_assets', 45 );
