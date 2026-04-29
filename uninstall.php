<?php
/**
 * WooCommerce KeyCRM Products Loader Uninstall.
 *
 * @package WKPL\Uninstaller
 */

defined( 'ABSPATH' ) || exit;

/**
 * If uninstall not called from WordPress, then exit.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

define( 'WKPL_PLUGIN_FILE', __FILE__ );

require_once 'inc/class-autoloader.php';
require_once 'vendor/autoload.php';

use WKPL\Woocommerce_Keycrm_Products_Loader;

/**
 * Delete plugin options and data.
 */
delete_option( Woocommerce_Keycrm_Products_Loader::$plugin_prefix_lowercase . '_' . Woocommerce_Keycrm_Products_Loader::$plugin_option_name );
