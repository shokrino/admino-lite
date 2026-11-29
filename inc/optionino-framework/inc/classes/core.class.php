<?php defined( 'ABSPATH' ) || exit;
/**
 * Core Class
 *
 * @version 1.0.0
 * @since 1.0.0
 *
 */
if (!class_exists('OPTNNO', false)) {
class OPTNNO {
        public static $settings = array();
        public static $tabs = array();
        public static $fields = array();
        public function __construct() {
            add_action('admin_menu', [$this,'create_menu']);
            add_action('admin_enqueue_scripts', [$this,'admin_scripts']);
            add_action( 'init', [$this,'optionino_load_textdomain'] );
            $this->setup_defaults();
        }
        
        public function setup_defaults() {
            foreach (self::$fields as $dev_name => $tabs) {
                self::save_missing_defaults($dev_name, $tabs);
            }
        }

        private static function save_missing_defaults($dev_name, $tabs) {
            if ( ! empty( self::$settings[$dev_name]['defaults_managed_externally'] ) ) {
                return;
            }
            $saved_data = get_option($dev_name, array());
            $saved_data = is_array($saved_data) ? $saved_data : array();
            $changed = false;

            foreach ($tabs as $fields) {
                if (!is_array($fields)) {
                    continue;
                }
                foreach ($fields as $field) {
                    if (!isset($field['id']) || !array_key_exists('default', $field) || array_key_exists($field['id'], $saved_data)) {
                        continue;
                    }

                    $default = $field['default'];
                    if (isset($field['type']) && 'switcher' === $field['type']) {
                        $default = filter_var($default, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';
                    }
                    $saved_data[$field['id']] = $default;
                    $changed = true;
                }
            }

            if ($changed) {
                update_option($dev_name, $saved_data);
            }
        }
        public static function set_config($dev_name, $settings) {
            foreach (self::$settings as $existing_config) {
                if ($existing_config['dev_name'] === $dev_name) {
                    add_action('admin_notices', function() use ($dev_name) {
                        echo __('<div class="error"><p>Configuration with ID "' . esc_html($dev_name) . '" is already in use. Please use a unique ID.</p></div>',OPTNNO_TEXTDOMAIN);
                    });
                    return;
                }
            }
            $settings['dev_name'] = $dev_name;
            self::$settings[$dev_name] = $settings;
        }
        public static function set_tab($dev_name, $tab_settings) {
            if (!isset(self::$tabs[$dev_name])) {
                self::$tabs[$dev_name] = array();
            }
            foreach (self::$tabs[$dev_name] as $existing_tab) {
                if ($existing_tab['id'] === $tab_settings['id']) {
                    add_action('admin_notices', function() use ($tab_settings) {
                        echo __('<div class="error"><p>Tab ID "' . esc_html($tab_settings['id']) . '" is already in use. Please use a unique ID.</p></div>', OPTNNO_TEXTDOMAIN);
                    });
                    return;
                }
            }

            $tab_id = $tab_settings['id'];

            self::$tabs[$dev_name][$tab_id] = $tab_settings;

            $fields_for_tab = array();
            if (isset($tab_settings['fields']) && is_array($tab_settings['fields'])) {
                $fields_for_tab = $tab_settings['fields'];
            }

            $fields = array();
            $fields[$tab_id] = $fields_for_tab;
            self::set_fields($dev_name, $fields);
        }

        public static function set_fields($dev_name, $tabfields) {
            if (!isset(self::$fields[$dev_name])) {
                self::$fields[$dev_name] = array();
            }

            $existingFieldIds = [];
            foreach (self::$fields[$dev_name] as $existingTabFields) {
                foreach ($existingTabFields as $existingField) {
                    $existingFieldIds[] = $existingField['id'];
                }
            }

            foreach ($tabfields as $tab => $fields) {
                $tabFieldIds = array_column($fields, 'id');
                foreach ($tabFieldIds as $fieldId) {
                    if (in_array($fieldId, $existingFieldIds) || is_id_duplicate_optionino($tabFieldIds, $fieldId)) {
                        add_action('admin_notices', function() use ($fieldId, $tab) {
                            echo '<div class="error"><p>' . esc_html__('Field ID "' . $fieldId . '" is already in use. Please use a unique ID.', OPTNNO_TEXTDOMAIN) . '</p></div>';
                        });
                        return;
                    }
                }
            }

            foreach ($tabfields as $tab => $fields) {
                self::$fields[$dev_name][$tab] = $fields;
            }
            self::save_missing_defaults($dev_name, $tabfields);
        }
        public function create_menu() {
            $settings = self::$settings;
            if (is_array($settings)) {
                foreach ($settings as $dev_name => $settings) {
                    if ($settings['menu_type'] == 'menu') {
                        add_menu_page(
                            $settings['dev_title'],
                            $settings['menu_title'],
                            $settings['page_capability'],
                            $settings['page_slug'],
                            function () use ($settings) {
                                $this->page_content($settings);
                            },
                            $settings['icon_url'],
                            $settings['menu_priority']
                        );
                    } elseif ($settings['menu_type'] == 'submenu') {
                        add_submenu_page(
                            $settings['page_parent'],
                            $settings['dev_title'],
                            $settings['menu_title'],
                            $settings['page_capability'],
                            $settings['page_slug'],
                            function () use ($settings) {
                                $this->page_content($settings);
                            },
                            $settings['menu_priority']
                        );
                    }
                }
            }
        }
        public function page_content($settings) {
            require_once ( defined('OPTNNO_TMPL') ? OPTNNO_TMPL : ( defined('OPTNNO_INC') ? OPTNNO_INC . 'templates/' : __DIR__ . '/../templates/' ) ) . 'setting-page.php';
            add_filter( 'admin_footer_text', [$this,'admin_footer_text'] );
        }
        public function admin_footer_text() {
            _e('Options Page powered by <a href="https://github.com/shokrino/optionino-framework" target="_blank">Optionino Framework</a>',OPTNNO_TEXTDOMAIN);
        }
        public function optionino_load_textdomain() {
            load_plugin_textdomain( OPTNNO_TEXTDOMAIN, false, dirname( plugin_basename( OPTNNO_PATH . 'optionino-framework.php' ) ) . '/languages/' );
        }
        public function admin_scripts( $hook = '' ) {
            $page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? wp_unslash( $_GET['page'] ) : '';
            $is_settings_page = false;
            foreach ( self::$settings as $settings ) {
                if ( isset( $settings['page_slug'], $settings['page_capability'] ) && $page === $settings['page_slug'] && current_user_can( $settings['page_capability'] ) ) {
                    $is_settings_page = true;
                    break;
                }
            }
            if ( ! $is_settings_page ) {
                return;
            }
            if (!did_action('wp_enqueue_media')) {
                wp_enqueue_media();
            }
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');
            wp_enqueue_style( 'optionino-settings-page', OPTNNO_ASSETS.'css/setting.css', array( 'wp-color-picker' ), OPTNNO_VERSION, 'all');
            wp_enqueue_script( 'optionino-settings-page', OPTNNO_ASSETS.'js/setting.js', array( 'wp-color-picker' ), OPTNNO_VERSION . '-cleanup-1', true);
            wp_localize_script( 'optionino-settings-page', 'data_optionino', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce('optionino_nonce')
            ));
        }
    }
    new OPTNNO;
}
