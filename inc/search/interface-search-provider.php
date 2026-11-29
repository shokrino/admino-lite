<?php
defined( 'ABSPATH' ) || exit;

/**
 * Contract every Admino Dashboard Search provider must implement.
 *
 * A provider only has to return a flat list of candidate items. The
 * aggregator (Admino_Search) takes care of de-duplication, keyword
 * enrichment and exposing the final data set to the browser.
 *
 * Each item is an associative array that may contain:
 *   - title    (string, required) Visible label.
 *   - category (string) One of: menu, submenu, plugin, setting, custom.
 *   - context  (string) Small breadcrumb shown under the title, e.g. "تنظیمات ← پیوندهای یکتا".
 *   - url      (string, required) Absolute admin URL the result should open.
 *   - icon     (string) A dashicons class (e.g. "dashicons-admin-plugins").
 *   - keywords (array)  Extra alias strings that should also match this item.
 */
interface Admino_Search_Provider_Interface {

	/**
	 * @return array[] List of candidate search items.
	 */
	public function get_items();
}
