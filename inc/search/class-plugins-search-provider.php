<?php
defined( 'ABSPATH' ) || exit;

/**
 * Indexes installed plugins so they show up in Admino Dashboard Search.
 *
 * Only users who can actually manage plugins ever see these results.
 * We deliberately never guess a plugin's own settings URL — the result
 * always points to the standard Installed Plugins screen, per the
 * feature spec.
 */
class Admino_Plugin_Search_Provider implements Admino_Search_Provider_Interface {

	public function get_items() {
		$items = array();

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return $items;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins   = get_plugins();
		$active_plugins = (array) get_option( 'active_plugins', array() );

		$network_active = array();
		if ( is_multisite() ) {
			$network_active = (array) get_site_option( 'active_sitewide_plugins', array() );
		}

		foreach ( $all_plugins as $plugin_file => $plugin_data ) {
			$name = isset( $plugin_data['Name'] ) ? wp_strip_all_tags( $plugin_data['Name'] ) : '';
			if ( '' === trim( $name ) ) {
				continue;
			}

			$is_active = in_array( $plugin_file, $active_plugins, true ) || array_key_exists( $plugin_file, $network_active );

			$items[] = array(
				'title'    => $name,
				'category' => 'plugin',
				'context'  => $is_active
					? __( 'افزونه · فعال', ADMNL_TEXTDOMAIN )
					: __( 'افزونه · غیرفعال', ADMNL_TEXTDOMAIN ),
				// A harmless fragment keeps each plugin's URL unique so the
				// aggregator's URL-based de-duplication doesn't collapse
				// every plugin into a single result; it still opens the
				// real Installed Plugins screen.
				'url'      => admin_url( 'plugins.php' ) . '#admino-search-' . sanitize_title( $plugin_file ),
				'icon'     => 'dashicons-admin-plugins',
				'keywords' => array( 'افزونه', 'پلاگین', 'plugin' ),
			);
		}

		return $items;
	}
}
