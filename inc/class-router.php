<?php
/**
 * Router handler class.
 *
 * @package WKPL\Classes
 */

namespace WKPL;

defined( 'ABSPATH' ) || exit;

/**
 * This class is used to handle Router requests.
 */
class Router {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
	}
}
