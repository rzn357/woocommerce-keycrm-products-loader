<?php
/**
 * WooCommerce KeyCRM Products Loader setup.
 *
 * @package WKPL\Classes
 */

namespace WKPL;

use WKPL\Integrations\Acf\Acf;
use WKPL\Integrations\Polylang;
use WKPL\Integrations\Yoast_SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Main Class.
 */
class Woocommerce_Keycrm_Products_Loader {

	/**
	 * Plugin prefix.
	 *
	 * @var string
	 */
	public static $plugin_prefix = 'WKPL';

	/**
	 * Plugin prefix in lowercase.
	 *
	 * @var string
	 */
	public static $plugin_prefix_lowercase = 'wkpl';

	/**
	 * Plugin's options array name.
	 *
	 * @var string
	 */
	public static $plugin_option_name = 'settings';

	/**
	 * Products Loader instance.
	 *
	 * @var Products_Loader
	 */
	private $products_loader;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->init_hooks();
		$this->load_components();
	}

	/**
	 * Hook into actions and filters.
	 *
	 * @return void
	 */
	private function init_hooks() {
		register_activation_hook( WKPL_PLUGIN_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( WKPL_PLUGIN_FILE, array( $this, 'deactivate' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

		add_action( 'init', array( $this, 'autoupdate_handler' ) );
		add_action( self::$plugin_prefix_lowercase . '_loads_products_action', array( $this, 'init_products_loading' ) );
	}

	/**
	 * Load components.
	 *
	 * @return void
	 */
	private function load_components() {
		new Ajax();
		new Router();
		new Acf();
		new Polylang();
		new Yoast_SEO();
		new Admin();
		$this->products_loader = new Products_Loader( new Api() );
	}

	/**
	 * Get scheduler action name.
	 *
	 * @return string
	 */
	public static function get_schedule_action_name() {
		return self::$plugin_prefix_lowercase . '_loads_products_action';
	}

	/**
	 * Handle auto-update scheduling.
	 *
	 * @return void
	 */
	public function autoupdate_handler() {
		$settings    = self::get_plugin_settings();
		$action_name = self::get_schedule_action_name();

		if ( $settings && isset( $settings['autoupdate'] ) && 'on' === $settings['autoupdate'] ) {

			if ( ! as_next_scheduled_action( $action_name ) ) {
				as_schedule_recurring_action( time() + 30, DAY_IN_SECONDS, $action_name );
			}
		} elseif ( $settings && isset( $settings['autoupdate'] ) && 'off' === $settings['autoupdate'] ) {

			if ( as_next_scheduled_action( $action_name ) ) {
				as_unschedule_all_actions( $action_name );
			}
		}
	}

	/**
	 * Init products loading.
	 *
	 * @return void
	 */
	public function init_products_loading() {
		$this->products_loader->run();
	}

	/**
	 * Get plugin settings.
	 *
	 * @return array|false
	 */
	public static function get_plugin_settings() {
		return get_option( self::$plugin_prefix_lowercase . '_' . self::$plugin_option_name );
	}

	/**
	 * Update plugin settings.
	 *
	 * @param string $name  Key.
	 * @param mixed  $value Value.
	 *
	 * @return void
	 */
	public static function update_plugin_settings( $name, $value ) {
		if ( ! $name || ! $value ) {
			return;
		}

		$data = self::get_plugin_settings();

		if ( ! $data || ! is_array( $data ) ) {
			$data = array();
		}

		$data[ $name ] = $value;

		update_option( self::$plugin_prefix_lowercase . '_' . self::$plugin_option_name, $data );
	}

	/**
	 * Run code during plugin activation.
	 *
	 * @return void
	 */
	public function activate() {
		self::update_plugin_settings( 'autoupdate', 'off' );
	}

	/**
	 * Run code during plugin deactivation.
	 *
	 * @return void
	 */
	public function deactivate() {
		$action_name = self::get_schedule_action_name();
		if ( as_next_scheduled_action( $action_name ) ) {
			as_unschedule_all_actions( $action_name );
		}
	}

	/**
	 * Load client assets.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		wp_enqueue_style( self::$plugin_prefix_lowercase . '-style', WKPL_PLUGIN_DIR_URL . 'assets/css/style.min.css', array(), WKPL_VERSION );
		wp_enqueue_script( self::$plugin_prefix_lowercase . '-scripts', WKPL_PLUGIN_DIR_URL . 'assets/js/scripts.min.js', array( 'jquery' ), WKPL_VERSION, true );
	}

	/**
	 * Load admin assets.
	 *
	 * @return void
	 */
	public function enqueue_admin_scripts() {
		wp_enqueue_style( self::$plugin_prefix_lowercase . '-style-admin', WKPL_PLUGIN_DIR_URL . 'assets/css/style-admin.min.css', array(), WKPL_VERSION );
		wp_enqueue_script( self::$plugin_prefix_lowercase . '-scripts-admin', WKPL_PLUGIN_DIR_URL . 'assets/js/scripts-admin.min.js', array( 'jquery' ), WKPL_VERSION, true );
	}
}
