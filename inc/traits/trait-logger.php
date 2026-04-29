<?php
/**
 * Logger trait.
 *
 * @package WKPL\Traits
 */

namespace WKPL\Traits;

defined( 'ABSPATH' ) || exit;

/**
 * Provides debug logging functionality.
 */
trait Logger {

	/**
	 * Enable/Disable debug mode.
	 *
	 * @var bool
	 */
	private $debug = false;

	/**
	 * Add log message.
	 *
	 * @param string $message       Text message.
	 * @param string $log_file_name File name.
	 *
	 * @return void
	 */
	private function add_log_message( $message, $log_file_name = 'debug.log' ) {
		if ( $this->debug ) {
			$timestamp = gmdate( 'Y-m-d H:i:s' );
			$log_entry = "[$timestamp] - $message" . PHP_EOL;

			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			WP_Filesystem();

			global $wp_filesystem;

			$log_file_path   = trailingslashit( WKPL_PLUGIN_DIR_PATH ) . $log_file_name;
			$current_content = $wp_filesystem->exists( $log_file_path ) ? $wp_filesystem->get_contents( $log_file_path ) : '';

			$wp_filesystem->put_contents( $log_file_path, $current_content . $log_entry, FS_CHMOD_FILE );
		}
	}
}
