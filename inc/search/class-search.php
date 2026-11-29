<?php
defined( 'ABSPATH' ) || exit;

/**
 * Builds the resource base URL for an Admin Menu / Submenu slug, using
 * the same heuristic WordPress core itself relies on when it renders
 * the admin menu: a slug that contains ".php" is a real admin file
 * (optionally with its own query string), anything else is a page
 * registered through add_menu_page()/add_submenu_page() and lives at
 * admin.php?page=<slug>.
 *
 * @param string $slug        The menu/submenu slug.
 * @param string $parent_slug Unused for now, kept for provider signature parity
 *                            and possible future use.
 * @return string Absolute admin URL, or '' if the slug is empty.
 */
function admino_search_build_admin_url( $slug, $parent_slug = '' ) {
	$slug = trim( (string) $slug );

	if ( '' === $slug ) {
		return '';
	}

	if ( preg_match( '#^https?://#i', $slug ) ) {
		return esc_url_raw( $slug );
	}

	if ( false !== strpos( $slug, '.php' ) ) {
		return admin_url( $slug );
	}

	return admin_url( 'admin.php?page=' . rawurlencode( $slug ) );
}

/**
 * Extra keyword aliases keyed by a fragment of the target URL. Merged
 * into any indexed item whose URL contains the key, regardless of
 * which provider produced that item.
 *
 * Filterable via `admino_search_url_keyword_aliases`.
 */
function admino_search_url_keyword_aliases() {
	$map = array(
		'plugins.php'        => array( 'افزونه', 'افزونه‌ها', 'پلاگین', 'plugin', 'plugins' ),
		'users.php'          => array( 'کاربر', 'کاربران', 'user', 'users' ),
		'themes.php'         => array( 'نمایش', 'قالب', 'پوسته', 'theme', 'appearance' ),
		'options-permalink.php' => array( 'پیوند', 'پیوند یکتا', 'permalink' ),
	);

	return apply_filters( 'admino_search_url_keyword_aliases', $map );
}

/**
 * Aggregates every registered Admino Search provider into a single,
 * de-duplicated, ready-to-localize list of search items.
 *
 * Developers can:
 *  - add/remove/replace providers via the `admino_search_providers` filter
 *    (each provider must implement Admino_Search_Provider_Interface), or
 *  - append one-off result items directly via the `admino_search_items` filter.
 */
final class Admino_Search {

	private static $instance = null;

	/** @var Admino_Search_Provider_Interface[] */
	private $providers = array();

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->register_providers();
	}

	private function register_providers() {
		$providers = array(
			new Admino_Menu_Search_Provider(),
			new Admino_Plugin_Search_Provider(),
			new Admino_Settings_Search_Provider(),
		);

		/**
		 * Filter the list of Admino Search providers.
		 *
		 * @param Admino_Search_Provider_Interface[] $providers
		 */
		$providers = apply_filters( 'admino_search_providers', $providers );

		foreach ( (array) $providers as $provider ) {
			if ( $provider instanceof Admino_Search_Provider_Interface ) {
				$this->providers[] = $provider;
			}
		}
	}

	/**
	 * @return array[] Final, de-duplicated list of search items.
	 */
	public function get_items() {
		$collected = array();

		foreach ( $this->providers as $provider ) {
			try {
				$items = $provider->get_items();
			} catch ( \Throwable $e ) {
				$items = array();
			}

			if ( ! is_array( $items ) ) {
				continue;
			}

			foreach ( $items as $item ) {
				$collected[] = $this->normalize_item( $item );
			}
		}

		/**
		 * Filter the final flat list of search items before de-duplication.
		 * Lets developers append a one-off result without writing a full
		 * provider class, e.g.:
		 *
		 *   add_filter( 'admino_search_items', function( $items ) {
		 *       $items[] = array(
		 *           'title' => 'گزارش فروش',
		 *           'url'   => admin_url( 'admin.php?page=my-report' ),
		 *       );
		 *       return $items;
		 *   } );
		 *
		 * @param array[] $collected
		 */
		$collected = apply_filters( 'admino_search_items', $collected );

		$collected = array_map( array( $this, 'normalize_item' ), $collected );

		return $this->deduplicate( $collected );
	}

	private function normalize_item( $item ) {
		$item = is_array( $item ) ? $item : array();

		return array(
			'title'    => isset( $item['title'] ) ? wp_strip_all_tags( (string) $item['title'] ) : '',
			'category' => isset( $item['category'] ) && $item['category'] ? sanitize_key( $item['category'] ) : 'custom',
			'context'  => isset( $item['context'] ) ? wp_strip_all_tags( (string) $item['context'] ) : '',
			'url'      => isset( $item['url'] ) ? esc_url_raw( (string) $item['url'] ) : '',
			'icon'     => isset( $item['icon'] ) ? sanitize_html_class( (string) $item['icon'] ) : '',
			'keywords' => isset( $item['keywords'] ) && is_array( $item['keywords'] )
				? array_values( array_filter( array_map( 'sanitize_text_field', $item['keywords'] ) ) )
				: array(),
		);
	}

	private function deduplicate( $items ) {
		$aliases      = admino_search_url_keyword_aliases();
		$result       = array();
		$index_by_url = array();

		foreach ( $items as $item ) {
			if ( '' === trim( $item['title'] ) || '' === trim( $item['url'] ) ) {
				continue;
			}

			foreach ( $aliases as $needle => $keywords ) {
				if ( false !== strpos( $item['url'], $needle ) ) {
					$item['keywords'] = array_values( array_unique( array_merge( $item['keywords'], $keywords ) ) );
				}
			}

			$norm_url = $this->normalize_url( $item['url'] );

			if ( isset( $index_by_url[ $norm_url ] ) ) {
				$i = $index_by_url[ $norm_url ];
				$result[ $i ]['keywords'] = array_values( array_unique( array_merge( $result[ $i ]['keywords'], $item['keywords'] ) ) );
				if ( '' === $result[ $i ]['context'] && '' !== $item['context'] ) {
					$result[ $i ]['context'] = $item['context'];
				}
				continue;
			}

			$index_by_url[ $norm_url ] = count( $result );
			$result[]                  = $item;
		}

		return $result;
	}

	private function normalize_url( $url ) {
		return untrailingslashit( strtolower( $url ) );
	}
}
