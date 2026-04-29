<?php
/**
 * Admin page handler.
 *
 * @package WKPL\Classes
 */

namespace WKPL;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the plugin admin page.
 */
class Admin {

	/**
	 * Text domain.
	 *
	 * @var string
	 */
	private $textdomain = 'wkpl';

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
		add_action( 'admin_menu', array( $this, 'add_admin_menu_page' ) );
	}

	/**
	 * Add admin menu page.
	 *
	 * @return void
	 */
	public function add_admin_menu_page() {
		add_menu_page(
			'KeyCRM Products Loader',
			'KeyCRM Products Loader',
			'manage_options',
			'wc-keycrm-products-loader',
			array( $this, 'display_menu_page' ),
			'dashicons-download',
			6
		);
	}

	/**
	 * Display admin menu page content.
	 *
	 * @return void
	 */
	public function display_menu_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['wkpl_api_key'] ) ) {
			check_admin_referer( 'wkpl_save_api_key' );
			Woocommerce_Keycrm_Products_Loader::update_plugin_settings( 'api_key', sanitize_text_field( $_POST['wkpl_api_key'] ) );
			echo '<div class="updated"><p>' . esc_html__( 'API Key saved successfully!', $this->textdomain ) . '</p></div>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
		}

		if ( isset( $_POST['wkpl_autoupdate'] ) ) {
			check_admin_referer( 'wkpl_save_autoupdate_choice' );
			Woocommerce_Keycrm_Products_Loader::update_plugin_settings( 'autoupdate', sanitize_text_field( $_POST['wkpl_autoupdate'] ) );

			$autoupdate_notice_status_label = '';
			if ( 'on' === $_POST['wkpl_autoupdate'] ) {
				$autoupdate_notice_status_label = esc_html__( 'Enabled', $this->textdomain ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
			} elseif ( 'off' === $_POST['wkpl_autoupdate'] ) {
				$autoupdate_notice_status_label = esc_html__( 'Disabled', $this->textdomain ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
			}

			echo '<div class="updated"><p>' . esc_html__( 'Auto-update: ', $this->textdomain ) . ' <strong>' . esc_html( $autoupdate_notice_status_label ) . '</strong></p></div>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
		}

		$data    = Woocommerce_Keycrm_Products_Loader::get_plugin_settings();
		$api_key = ( $data && isset( $data['api_key'] ) ) ? $data['api_key'] : '';

		$autoupdate_status = ( $data && isset( $data['autoupdate'] ) ) ? $data['autoupdate'] : 'off';

		if ( 'on' === $autoupdate_status ) {
			$autoupdate_btn_status_label = '(<span style="color: green;">' . esc_html__( 'Enabled', $this->textdomain ) . '</span>)'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
			$autoupdate_btn_text         = esc_html__( 'Disable', $this->textdomain ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
			$autoupdate_btn_value        = 'off';
		} else {
			$autoupdate_btn_status_label = '(<span style="color: red;">' . esc_html__( 'Disabled', $this->textdomain ) . '</span>)'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
			$autoupdate_btn_text         = esc_html__( 'Enable', $this->textdomain ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
			$autoupdate_btn_value        = 'on';
		}

		echo '<div class="wrap">';
		echo '<h1>KeyCRM Products Loader</h1>';

		echo '<form method="post" action="">';
		wp_nonce_field( 'wkpl_save_api_key' );
		echo '<table class="form-table">';
		echo '<tr valign="top">';
		echo '<th scope="row">' . esc_html__( 'API Key', $this->textdomain ) . '</th>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
		echo '<td><input type="text" class="regular-text" name="wkpl_api_key" value="' . esc_attr( $api_key ) . '" /></td>';
		echo '</tr>';
		echo '</table>';
		echo '<p class="submit"><input type="submit" class="button-primary" value="Save API Key" /></p>';
		echo '</form>';

		echo '<form method="post" action="">';
		wp_nonce_field( 'wkpl_save_autoupdate_choice' );
		echo '<h2 class="title">' . esc_html__( 'Auto-update', $this->textdomain ) . ' ' . wp_kses( $autoupdate_btn_status_label, array( 'span' => array( 'style' => array() ) ) ) . '</h2>'; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralDomain
		echo '<p class="submit"><button type="submit" name="wkpl_autoupdate" class="button-primary" value="' . esc_attr( $autoupdate_btn_value ) . '" >' . esc_html( $autoupdate_btn_text ) . '</button></p>';
		echo '</form>';

		echo '</div>';
	}
}
