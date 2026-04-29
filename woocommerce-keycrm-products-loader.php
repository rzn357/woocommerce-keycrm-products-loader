<?php
/**
 * Plugin Name: WooCommerce KeyCRM Products Loader
 * Description: A WordPress plugin to load products from KeyCRM. It loads products, product variants, product images, product attributes, and product categories.
 * Version: 1.0.0
 * Author: Nazar356
 *
 * Text Domain: woocommerce-keycrm-products-loader
 * Domain Path: /languages
 *
 * Requires Plugins:
 *
 * @package WKPL
 */

defined( 'ABSPATH' ) || exit;

define( 'WKPL_VERSION', '1.0.0' );
define( 'WKPL_TEXT_DOMAIN', 'woocommerce-keycrm-products-loader' );
define( 'WKPL_PLUGIN_FILE', __FILE__ );
define( 'WKPL_PLUGIN_DIR_PATH', plugin_dir_path( __FILE__ ) );
define( 'WKPL_PLUGIN_DIR_URL', plugin_dir_url( __FILE__ ) );

require_once 'inc/class-autoloader.php';
require_once 'vendor/autoload.php';

use WKPL\Autoloader;
use WKPL\Woocommerce_Keycrm_Products_Loader;

// Init classes autoloader.
new Autoloader();

// Run plugin.
$GLOBALS[ Woocommerce_Keycrm_Products_Loader::$plugin_prefix_lowercase ] = new Woocommerce_Keycrm_Products_Loader(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
