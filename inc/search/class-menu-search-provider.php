<?php
defined( 'ABSPATH' ) || exit;

/**
 * Indexes the WordPress Admin Menu (top-level items and submenu items)
 * exactly as it stands for the current user, after core has already
 * filtered it by capability and after Admino's own Menu Editor has
 * applied any renames / reordering / folder moves.
 *
 * This provider is intentionally read-only: it never touches $menu or
 * $submenu, it only reads them.
 */
class Admino_Menu_Search_Provider implements Admino_Search_Provider_Interface {

	public function get_items() {
		global $menu, $submenu;

		$items = array();

		if ( ! is_array( $menu ) ) {
			return $items;
		}

		foreach ( $menu as $item ) {
			if ( ! is_array( $item ) || empty( $item[2] ) ) {
				continue;
			}

			$slug = (string) $item[2];

			if ( $this->is_separator( $slug ) ) {
				continue;
			}

			$title = wp_strip_all_tags( isset( $item[0] ) ? $item[0] : $slug );
			if ( '' === trim( $title ) ) {
				continue;
			}

			$capability = isset( $item[1] ) ? $item[1] : 'read';
			if ( $capability && ! current_user_can( $capability ) ) {
				continue;
			}

			$url = admino_search_build_admin_url( $slug );
			if ( ! $url ) {
				continue;
			}

			$icon = isset( $item[6] ) ? (string) $item[6] : '';

			$items[] = array(
				'title'    => $title,
				'category' => 'menu',
				'context'  => '',
				'url'      => $url,
				'icon'     => ( 0 === strpos( $icon, 'dashicons-' ) ) ? $icon : '',
				'keywords' => array(),
			);

			if ( empty( $submenu[ $slug ] ) || ! is_array( $submenu[ $slug ] ) ) {
				continue;
			}

			foreach ( $submenu[ $slug ] as $child ) {
				if ( ! is_array( $child ) || empty( $child[2] ) ) {
					continue;
				}

				$child_slug = (string) $child[2];
				if ( $this->is_separator( $child_slug ) ) {
					continue;
				}

				$child_title = wp_strip_all_tags( isset( $child[0] ) ? $child[0] : $child_slug );
				if ( '' === trim( $child_title ) ) {
					continue;
				}

				$child_capability = isset( $child[1] ) ? $child[1] : 'read';
				if ( $child_capability && ! current_user_can( $child_capability ) ) {
					continue;
				}

				$child_url = admino_search_build_admin_url( $child_slug, $slug );
				if ( ! $child_url ) {
					continue;
				}

				$items[] = array(
					'title'    => $child_title,
					'category' => 'submenu',
					'context'  => $title,
					'url'      => $child_url,
					'icon'     => '',
					'keywords' => array(),
				);
			}
		}

		return $items;
	}

	private function is_separator( $slug ) {
		return (bool) preg_match( '/^separator(?:\d+)?$/i', $slug );
	}
}
