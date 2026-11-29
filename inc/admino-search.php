<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admino Dashboard Search.
 *
 * A Command-Palette-style quick search for wp-admin. This file only
 * wires the feature together (option check, admin bar trigger, asset
 * loading, data localization); the actual result gathering lives in
 * inc/search/ so new providers can be added without touching this file.
 *
 * Everything here is additive: when the option is off, no node is
 * added, no CSS/JS is enqueued and no data is generated.
 */

require_once ADMNL_INC . '/search/interface-search-provider.php';
require_once ADMNL_INC . '/search/class-menu-search-provider.php';
require_once ADMNL_INC . '/search/class-plugins-search-provider.php';
require_once ADMNL_INC . '/search/class-settings-search-provider.php';
require_once ADMNL_INC . '/search/class-search.php';

function admino_search_enabled() {
	return admnl_options( 'admino_dashboard_search' ) !== 'false';
}

function admino_search_shortcut() {
	$shortcut = admnl_options( 'admino_search_shortcut' );
	return in_array( $shortcut, array( 'ctrl_shift_k', 'ctrl_alt_k', 'alt_shift_k', 'ctrl_k', 'off' ), true )
		? $shortcut
		: 'ctrl_alt_k';
}

function admino_search_shortcut_label( $shortcut ) {
	$labels = array(
		'ctrl_shift_k' => 'Ctrl/⌘ + Shift + K',
		'ctrl_alt_k'   => 'Ctrl/⌘ + Alt + K',
		'alt_shift_k'  => 'Alt + Shift + K',
		'ctrl_k'       => 'Ctrl/⌘ + K',
	);
	return isset( $labels[ $shortcut ] ) ? $labels[ $shortcut ] : '';
}

/**
 * Whether the feature should actually run for the current request:
 * wp-admin only (never the front-end, never the login screen), the
 * option must be on, and the user must have basic dashboard access.
 */
function admino_search_should_load() {
	return is_admin() && admino_search_enabled() && current_user_can( 'read' );
}

function admino_search_admin_bar_node( $wp_admin_bar ) {
	if ( ! admino_search_should_load() ) {
		return;
	}

	$title  = '<span class="admino-search-trigger-icon dashicons dashicons-search" aria-hidden="true"></span>';
	$title .= '<span class="admino-search-trigger-text">' . esc_html__( 'جستجو در پیشخوان', ADMNL_TEXTDOMAIN ) . '</span>';
	$shortcut_label = admino_search_shortcut_label( admino_search_shortcut() );
	if ( '' !== $shortcut_label ) {
		$title .= '<span class="admino-search-trigger-kbd" aria-hidden="true">' . esc_html( $shortcut_label ) . '</span>';
	}

	$wp_admin_bar->add_node(
		array(
			'id'    => 'admino-dashboard-search',
			'title' => $title,
			'href'  => '#',
			'meta'  => array(
				'class' => 'admino-search-trigger',
				'title' => esc_attr__( 'جستجو در پیشخوان', ADMNL_TEXTDOMAIN ),
			),
		)
	);
}
add_action( 'admin_bar_menu', 'admino_search_admin_bar_node', 90 );

/**
 * Adds a scoped body class when Admino's dashboard style is set to
 * dark, so admino-search.css can adapt its own colors. This never
 * touches any other class or markup on the page.
 */
function admino_search_body_class( $classes ) {
	if ( admino_search_should_load() && admnl_options( 'admin_style_type' ) === 'dark' ) {
		$classes .= ' admino-search-dark';
	}
	return $classes;
}
add_filter( 'admin_body_class', 'admino_search_body_class' );

function admino_search_enqueue_assets( $hook ) {
	if ( ! admino_search_should_load() ) {
		return;
	}

	wp_enqueue_style( 'admino-search', ADMNL_ASSETS . '/css/admino-search.css', array( 'dashicons' ), ADMNL_VERSION . '-shortcut-1' );
	wp_enqueue_script( 'admino-search', ADMNL_ASSETS . '/js/admino-search.js', array(), ADMNL_VERSION . '-shortcut-1', true );
	wp_localize_script( 'admino-search', 'adminoSearchData', admino_search_get_localized_data() );
}
add_action( 'admin_enqueue_scripts', 'admino_search_enqueue_assets', 30 );

/**
 * Quick-access shortcuts shown before the user types anything,
 * filtered down to what they actually have permission to open.
 */
function admino_search_quick_access_items() {
	$items = array(
		array(
			'title' => __( 'پیشخوان', ADMNL_TEXTDOMAIN ),
			'url'   => admin_url(),
			'icon'  => 'dashicons-dashboard',
		),
	);

	if ( current_user_can( 'edit_posts' ) ) {
		$items[] = array(
			'title' => __( 'نوشته جدید', ADMNL_TEXTDOMAIN ),
			'url'   => admin_url( 'post-new.php' ),
			'icon'  => 'dashicons-edit',
		);
	}

	if ( current_user_can( 'edit_pages' ) ) {
		$items[] = array(
			'title' => __( 'برگه جدید', ADMNL_TEXTDOMAIN ),
			'url'   => admin_url( 'post-new.php?post_type=page' ),
			'icon'  => 'dashicons-admin-page',
		);
	}

	if ( current_user_can( 'activate_plugins' ) ) {
		$items[] = array(
			'title' => __( 'افزونه‌ها', ADMNL_TEXTDOMAIN ),
			'url'   => admin_url( 'plugins.php' ),
			'icon'  => 'dashicons-admin-plugins',
		);
	}

	if ( current_user_can( 'manage_options' ) ) {
		$items[] = array(
			'title' => __( 'تنظیمات', ADMNL_TEXTDOMAIN ),
			'url'   => admin_url( 'options-general.php' ),
			'icon'  => 'dashicons-admin-settings',
		);
	}

	return $items;
}

function admino_search_get_localized_data() {
	return array(
		'items'  => Admino_Search::instance()->get_items(),
		'quick'  => admino_search_quick_access_items(),
		'shortcut' => admino_search_shortcut(),
		'isRTL'  => is_rtl(),
		'i18n'   => array(
			'placeholder' => __( 'جستجو در پیشخوان...', ADMNL_TEXTDOMAIN ),
			'empty'       => __( 'نتیجه‌ای برای "%s" پیدا نشد.', ADMNL_TEXTDOMAIN ),
			'resultsCount'=> __( '%s نتیجه پیدا شد.', ADMNL_TEXTDOMAIN ),
			'quickAccess' => __( 'دسترسی سریع', ADMNL_TEXTDOMAIN ),
			'navHint'     => __( 'انتخاب', ADMNL_TEXTDOMAIN ),
			'openHint'    => __( 'باز کردن', ADMNL_TEXTDOMAIN ),
			'closeHint'   => __( 'بستن', ADMNL_TEXTDOMAIN ),
			'closeLabel'  => __( 'بستن جستجو', ADMNL_TEXTDOMAIN ),
			'ariaLabel'   => __( 'جستجوی سریع پیشخوان', ADMNL_TEXTDOMAIN ),
			'categories'  => array(
				'menu'    => __( 'صفحات پیشخوان', ADMNL_TEXTDOMAIN ),
				'submenu' => __( 'زیرمنوها', ADMNL_TEXTDOMAIN ),
				'setting' => __( 'تنظیمات', ADMNL_TEXTDOMAIN ),
				'plugin'  => __( 'افزونه‌ها', ADMNL_TEXTDOMAIN ),
				'custom'  => __( 'سایر', ADMNL_TEXTDOMAIN ),
			),
		),
	);
}
