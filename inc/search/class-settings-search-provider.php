<?php
defined( 'ABSPATH' ) || exit;

/**
 * Adds natural-language Persian/English aliases for the standard
 * WordPress settings screens (e.g. searching "پیوند یکتا" should find
 * Permalinks). These items intentionally point at the exact same URLs
 * the Admin Menu provider already indexes; Admino_Search merges them
 * by URL so the extra keywords enrich the existing result instead of
 * creating a duplicate row.
 */
class Admino_Settings_Search_Provider implements Admino_Search_Provider_Interface {

	public function get_items() {
		$items = array();

		if ( ! current_user_can( 'manage_options' ) ) {
			return $items;
		}

		foreach ( $this->alias_map() as $slug => $data ) {
			$items[] = array(
				'title'    => $data['title'],
				'category' => 'setting',
				'context'  => __( 'تنظیمات', ADMNL_TEXTDOMAIN ),
				'url'      => admin_url( $slug ),
				'icon'     => 'dashicons-admin-settings',
				'keywords' => $data['keywords'],
			);
		}

		return $items;
	}

	/**
	 * Alias map for standard WordPress settings screens.
	 *
	 * Filterable via `admino_search_settings_aliases` so other code
	 * (or a future update) can register aliases for more screens
	 * without touching this file.
	 */
	private function alias_map() {
		$map = array(
			'options-general.php'    => array(
				'title'    => __( 'عمومی', ADMNL_TEXTDOMAIN ),
				'keywords' => array( 'تنظیمات عمومی', 'آدرس سایت', 'زبان سایت', 'عنوان سایت', 'general', 'site title', 'site language', 'timezone', 'منطقه زمانی' ),
			),
			'options-writing.php'     => array(
				'title'    => __( 'نوشتن', ADMNL_TEXTDOMAIN ),
				'keywords' => array( 'نوشتن', 'writing' ),
			),
			'options-reading.php'     => array(
				'title'    => __( 'خواندن', ADMNL_TEXTDOMAIN ),
				'keywords' => array( 'خواندن', 'صفحه اصلی', 'reading', 'homepage', 'front page' ),
			),
			'options-discussion.php'  => array(
				'title'    => __( 'گفتگو', ADMNL_TEXTDOMAIN ),
				'keywords' => array( 'دیدگاه', 'گفتگو', 'نظرات', 'discussion', 'comments' ),
			),
			'options-media.php'       => array(
				'title'    => __( 'رسانه', ADMNL_TEXTDOMAIN ),
				'keywords' => array( 'رسانه', 'تصویر', 'media' ),
			),
			'options-permalink.php'   => array(
				'title'    => __( 'پیوندهای یکتا', ADMNL_TEXTDOMAIN ),
				'keywords' => array( 'پیوند یکتا', 'پیوندهای یکتا', 'permalink', 'permalinks' ),
			),
		);

		return apply_filters( 'admino_search_settings_aliases', $map );
	}
}
