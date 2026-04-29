<?php
/**
 * KeyCRM API client.
 *
 * @package WKPL\Classes
 */

namespace WKPL;

defined( 'ABSPATH' ) || exit;

/**
 * Handles communication with the KeyCRM API.
 */
class Api {

	/**
	 * KeyCRM API base URL.
	 *
	 * @var string
	 */
	private $api_url = 'https://openapi.keycrm.app/v1';

	/**
	 * KeyCRM API endpoints.
	 *
	 * @var array
	 */
	private $endpoints = array(
		'products'   => '/products',
		'categories' => '/products/categories',
		'offers'     => '/offers',
	);

	/**
	 * Get full endpoint URL.
	 *
	 * @param string $endpoint Endpoint key.
	 *
	 * @return string
	 */
	public function get_endpoint_url( $endpoint ) {
		return $this->api_url . $this->endpoints[ $endpoint ];
	}

	/**
	 * Send GET request to the API.
	 *
	 * @param string $url    Full URL.
	 * @param array  $params Query parameters.
	 *
	 * @return array
	 */
	public function get( $url, $params ) {
		$args = array(
			'headers' => array(
				'Accept'        => 'application/json',
				'Authorization' => 'Bearer ' . $this->get_api_key(),
			),
		);

		$link     = $url . '?' . http_build_query( $params );
		$response = wp_remote_get( $link, $args );

		if ( is_wp_error( $response ) ) {
			return array(
				'status' => 'error',
				'result' => array( 'message' => $response->get_error_message() ),
			);
		}

		$body         = wp_remote_retrieve_body( $response );
		$decoded_body = json_decode( $body, true );

		if ( isset( $decoded_body['current_page'] ) || isset( $decoded_body['total'] ) ) {
			return array(
				'status' => 'success',
				'result' => $decoded_body,
			);
		}

		return array(
			'status' => 'error',
			'result' => $decoded_body,
		);
	}

	/**
	 * Get API key from plugin options.
	 *
	 * @return string
	 */
	private function get_api_key() {
		$data = Woocommerce_Keycrm_Products_Loader::get_plugin_settings();

		return isset( $data['api_key'] ) ? $data['api_key'] : '';
	}
}
