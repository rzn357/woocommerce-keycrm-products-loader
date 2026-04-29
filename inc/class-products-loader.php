<?php
/**
 * Products Loader class.
 *
 * @package WKPL\Classes
 */

namespace WKPL;

use WKPL\Traits\Logger;
use WKPL\Utils\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Handles loading and saving products from KeyCRM to WooCommerce.
 */
class Products_Loader {

	use Logger;

	/**
	 * API client instance.
	 *
	 * @var Api
	 */
	private $api;

	/**
	 * Delay between requests (in seconds).
	 *
	 * @var int
	 */
	private $delay = 1;

	/**
	 * Constructor.
	 *
	 * @param Api $api API client instance.
	 */
	public function __construct( Api $api ) {
		$this->api = $api;
	}

	/**
	 * Run products loading.
	 *
	 * @return void
	 */
	public function run() {
		$this->load_products();
		$this->load_products_variants();
	}

	/**
	 * Load products from CRM.
	 *
	 * @param integer $page Page number.
	 *
	 * @return void
	 */
	private function load_products( $page = 1 ) {
		$params = array(
			'limit' => '50',
			'page'  => $page,
		);
		$url    = $this->api->get_endpoint_url( 'products' );

		$response = $this->api->get( $url, $params );

		if ( 'success' === $response['status'] ) {

			try {
				foreach ( $response['result']['data'] as $product ) {

					if ( $this->is_product_loaded( $product ) ) {
						continue;
					}

					if ( $product['has_offers'] ) {
						$this->save_variable_product( $product );
					} else {
						$this->save_simple_product( $product );
					}
				}

				if ( $response['result']['current_page'] !== $response['result']['last_page'] ) {
					sleep( $this->delay );
					$this->load_products( $response['result']['current_page'] + 1 );
				}
			} catch ( \Exception $e ) {
				$this->add_log_message( '[load_products] Error: ' . $e->getMessage() );
			}
		} else {
			$this->add_log_message( '[load_products] Error: ' . $response['result']['message'] );
		}
	}

	/**
	 * Load product variants from CRM.
	 *
	 * @param integer $page Page number.
	 *
	 * @return void
	 */
	private function load_products_variants( $page = 1 ) {
		$params = array(
			'limit'   => '50',
			'page'    => $page,
			'include' => 'product',
		);
		$url    = $this->api->get_endpoint_url( 'offers' );

		$response = $this->api->get( $url, $params );

		if ( 'success' === $response['status'] ) {

			try {
				foreach ( $response['result']['data'] as $variant ) {

					if ( $this->is_product_variant_loaded( $variant ) ) {
						continue;
					}

					$this->save_product_variant( $variant );
				}

				if ( $response['result']['current_page'] !== $response['result']['last_page'] ) {
					sleep( $this->delay );
					$this->load_products_variants( $response['result']['current_page'] + 1 );
				}
			} catch ( \Exception $e ) {
				$this->add_log_message( '[load_products_variants] Error: ' . $e->getMessage() );
			}
		} else {
			$this->add_log_message( '[load_products_variants] Error: ' . $response['result']['message'] );
		}
	}

	/**
	 * Save simple product.
	 *
	 * @param array $crm_data Product data from CRM.
	 *
	 * @return void
	 */
	private function save_simple_product( $crm_data ) {
		$product    = new \WC_Product_Simple();
		$product_id = $product->save();

		update_post_meta( $product_id, '_keycrm_id', $crm_data['id'] );

		if ( isset( $crm_data['name'] ) ) {
			$product->set_name( $crm_data['name'] );
		}

		if ( isset( $crm_data['price'] ) ) {
			$product->set_regular_price( $crm_data['price'] );
		}

		if ( isset( $crm_data['description'] ) ) {
			$product->set_description( $crm_data['description'] );
		}

		if ( isset( $crm_data['sku'] ) ) {
			try {
				$product->set_sku( $crm_data['sku'] );
			} catch ( \Exception $e ) {
				$this->add_log_message( '[save_simple_product] Set SKU Error: ' . $e->getMessage() );
			}
		}

		if ( isset( $crm_data['quantity'] ) ) {
			$product->set_manage_stock( true );
			$product->set_stock_quantity( $crm_data['quantity'] );
		}

		if ( isset( $crm_data['thumbnail_url'] ) ) {
			$this->add_product_image_from_url( $product_id, $crm_data['thumbnail_url'] );
		}

		if ( isset( $crm_data['attachments_data'] ) ) {
			$this->add_product_gallery_images_from_urls( $product_id, $crm_data['attachments_data'] );
		}

		if ( isset( $crm_data['weight'] ) ) {
			$product->set_weight( $crm_data['weight'] );
		}

		if ( isset( $crm_data['length'] ) ) {
			$product->set_length( $crm_data['length'] );
		}

		if ( isset( $crm_data['width'] ) ) {
			$product->set_width( $crm_data['width'] );
		}

		if ( isset( $crm_data['height'] ) ) {
			$product->set_height( $crm_data['height'] );
		}

		if ( isset( $crm_data['category_id'] ) ) {
			$category_id = $this->handle_category( $crm_data['category_id'] );

			if ( $category_id ) {
				$product->set_category_ids( array( $category_id ) );
			}
		}

		$product->set_status( 'publish' );
		$product->save();
	}

	/**
	 * Save variable product.
	 *
	 * @param array $crm_data Product data from CRM.
	 *
	 * @return void
	 */
	private function save_variable_product( $crm_data ) {
		$product    = new \WC_Product_Variable();
		$product_id = $product->save();

		update_post_meta( $product_id, '_keycrm_id', $crm_data['id'] );

		if ( isset( $crm_data['name'] ) ) {
			$product->set_name( $crm_data['name'] );
		}

		if ( isset( $crm_data['description'] ) ) {
			$product->set_description( $crm_data['description'] );
		}

		if ( isset( $crm_data['thumbnail_url'] ) ) {
			$this->add_product_image_from_url( $product_id, $crm_data['thumbnail_url'] );
		}

		if ( isset( $crm_data['attachments_data'] ) ) {
			$this->add_product_gallery_images_from_urls( $product_id, $crm_data['attachments_data'] );
		}

		if ( isset( $crm_data['weight'] ) ) {
			$product->set_weight( $crm_data['weight'] );
		}

		if ( isset( $crm_data['length'] ) ) {
			$product->set_length( $crm_data['length'] );
		}

		if ( isset( $crm_data['width'] ) ) {
			$product->set_width( $crm_data['width'] );
		}

		if ( isset( $crm_data['height'] ) ) {
			$product->set_height( $crm_data['height'] );
		}

		if ( isset( $crm_data['category_id'] ) ) {
			$category_id = $this->handle_category( $crm_data['category_id'] );

			if ( $category_id ) {
				$product->set_category_ids( array( $category_id ) );
			}
		}

		$product->save();
	}

	/**
	 * Save variant to product.
	 *
	 * @param array $variant_crm_data Variant data from CRM.
	 *
	 * @return void
	 */
	private function save_product_variant( $variant_crm_data ) {
		$crm_data       = array();
		$crm_data['id'] = $variant_crm_data['product_id'];

		$product = $this->is_product_loaded( $crm_data );

		if ( ! $product ) {
			return;
		}

		if ( isset( $variant_crm_data['properties'] ) ) {

			$product_attributes = $product->get_attributes();
			foreach ( $variant_crm_data['properties'] as $crm_attribute ) {

				$attribute_slug = sanitize_title( $crm_attribute['name'] );

				if ( $product_attributes && isset( $product_attributes[ $attribute_slug ] ) ) {

					$product_attribute = $product_attributes[ $attribute_slug ];
					$options           = $product_attribute->get_options();

					if ( ! in_array( $crm_attribute['value'], $options, true ) ) {
						$options[] = $crm_attribute['value'];
						$product_attribute->set_options( $options );
					}

					$product_attributes[ $attribute_slug ] = $product_attribute;

				} else {
					$product_attributes[] = $this->create_product_attribute( $crm_attribute );
				}
			}

			$product->set_attributes( array() );
			$product->set_attributes( $product_attributes );

			$variation_attributes = array();
			foreach ( $variant_crm_data['properties'] as $variant_crm_attribute ) {
				$variation_attributes[ sanitize_title( $variant_crm_attribute['name'] ) ] = $variant_crm_attribute['value'];
			}

			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $product->get_id() );
			$variation->set_attributes( $variation_attributes );

			if ( isset( $variant_crm_data['sku'] ) ) {
				try {
					$variation->set_sku( $variant_crm_data['sku'] );
				} catch ( \Exception $e ) {
					$this->add_log_message( '[save_product_variant] Set SKU Error: ' . $e->getMessage() );
				}
			}

			if ( isset( $variant_crm_data['thumbnail_url'] ) ) {
				$attachment_id = $this->download_image_from_url( $variant_crm_data['thumbnail_url'] );
				$variation->set_image_id( $attachment_id );
			}

			if ( isset( $variant_crm_data['price'] ) ) {
				$variation->set_regular_price( $variant_crm_data['price'] );
				$variation->set_price( $variant_crm_data['price'] );
			}

			if ( isset( $variant_crm_data['quantity'] ) && ! empty( $variant_crm_data['quantity'] ) ) {
				$variation->set_stock_quantity( $variant_crm_data['quantity'] );
				$variation->set_manage_stock( true );
				$variation->set_stock_status( 'instock' );
			}

			if ( isset( $variant_crm_data['weight'] ) ) {
				$variation->set_weight( $variant_crm_data['weight'] );
			}

			if ( isset( $variant_crm_data['length'] ) ) {
				$variation->set_length( $variant_crm_data['length'] );
			}

			if ( isset( $variant_crm_data['width'] ) ) {
				$variation->set_width( $variant_crm_data['width'] );
			}

			if ( isset( $variant_crm_data['height'] ) ) {
				$variation->set_height( $variant_crm_data['height'] );
			}

			$variation_id = $variation->save();

			update_post_meta( $variation_id, '_keycrm_id', $variant_crm_data['id'] );

			\WC_Product_Variable::sync( $product->get_id() );
		}

		$product->save();
	}

	/**
	 * Create product attribute.
	 *
	 * @param array $crm_attribute Attribute data from CRM.
	 *
	 * @return \WC_Product_Attribute
	 */
	private function create_product_attribute( $crm_attribute ) {
		$new_attribute = new \WC_Product_Attribute();
		$new_attribute->set_id( 0 );
		$new_attribute->set_name( $crm_attribute['name'] );
		$new_attribute->set_options( array( $crm_attribute['value'] ) );
		$new_attribute->set_position( 0 );
		$new_attribute->set_visible( true );
		$new_attribute->set_variation( true );

		return $new_attribute;
	}

	/**
	 * Handle product category.
	 *
	 * @param int $category_id Category ID from CRM.
	 *
	 * @return int|bool
	 */
	private function handle_category( $category_id ) {
		$categories = $this->load_category( $category_id );

		if ( ! $categories ) {
			return false;
		}

		$category_crm_data = $categories[0];
		$category          = term_exists( $category_crm_data['name'], 'product_cat' );

		if ( ! $category ) {
			$category = $this->create_product_category( $category_crm_data['name'] );

			if ( ! $category ) {
				return false;
			}
		}

		if ( isset( $category_crm_data['parent_id'] ) && ! empty( $category_crm_data['parent_id'] ) ) {
			$parent_categories = $this->load_category( $category_crm_data['parent_id'] );

			if ( $parent_categories ) {
				$parent_category_crm_data = $parent_categories[0];
				$parent_category          = term_exists( $parent_category_crm_data['name'], 'product_cat' );

				if ( ! $parent_category ) {
					$parent_category = $this->create_product_category( $parent_category_crm_data['name'] );

					if ( ! $parent_category ) {
						return false;
					}
				}

				wp_update_term(
					$category['term_id'],
					'product_cat',
					array(
						'parent' => $parent_category['term_id'],
					)
				);
			}
		}

		return $category['term_id'];
	}

	/**
	 * Load category from CRM.
	 *
	 * @param int $category_id Category ID.
	 *
	 * @return array|bool
	 */
	private function load_category( $category_id ) {
		$params = array(
			'filter[category_id]' => $category_id,
		);
		$url    = $this->api->get_endpoint_url( 'categories' );

		$response = $this->api->get( $url, $params );

		if ( 'success' === $response['status'] ) {
			return $response['result']['data'];
		}

		return false;
	}

	/**
	 * Create product category.
	 *
	 * @param string $category_name Category name.
	 *
	 * @return array|bool
	 */
	private function create_product_category( $category_name ) {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return false;
		}

		$category = wp_insert_term(
			$category_name,
			'product_cat',
			array(
				'description' => '',
				'slug'        => Helpers::transliterate_cyrillic( sanitize_title( $category_name ) ),
			)
		);

		if ( is_wp_error( $category ) ) {
			$this->add_log_message( '[create_product_category] Error: ' . $category->get_error_message() );
			return false;
		}

		return $category;
	}

	/**
	 * Check if product already loaded.
	 *
	 * @param array $crm_data Product data from CRM.
	 *
	 * @return \WC_Product|bool
	 */
	private function is_product_loaded( $crm_data ) {
		$args = array(
			'limit'        => 1,
			'status'       => array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private' ),
			'meta_key'     => '_keycrm_id',
			'meta_value'   => $crm_data['id'],
			'meta_compare' => '=',
		);

		$products = wc_get_products( $args );

		return ! empty( $products ) ? $products[0] : false;
	}

	/**
	 * Check if product variant already loaded.
	 *
	 * @param array $crm_data Variant data from CRM.
	 *
	 * @return bool
	 */
	private function is_product_variant_loaded( $crm_data ) {
		$args = array(
			'post_type'      => 'product_variation',
			'posts_per_page' => 1,
			'status'         => array( 'publish', 'pending', 'draft', 'auto-draft', 'future', 'private' ),
			'meta_key'       => '_keycrm_id',
			'meta_value'     => $crm_data['id'],
			'meta_compare'   => '=',
		);

		$query = new \WP_Query( $args );

		return $query->have_posts();
	}

	/**
	 * Assign main image to a product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $image_url  Image URL.
	 *
	 * @return bool
	 */
	private function add_product_image_from_url( $product_id, $image_url ) {
		$attachment_id = $this->download_image_from_url( $image_url );

		if ( $attachment_id ) {
			set_post_thumbnail( $product_id, $attachment_id );
			return true;
		}

		return false;
	}

	/**
	 * Assign gallery images to a product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $image_urls Array of image URLs.
	 *
	 * @return void
	 */
	private function add_product_gallery_images_from_urls( $product_id, $image_urls = array() ) {
		$attachment_ids = array();

		foreach ( $image_urls as $image_url ) {
			$attachment_id = $this->download_image_from_url( $image_url );

			if ( $attachment_id ) {
				$attachment_ids[] = $attachment_id;
			}
		}

		if ( ! empty( $attachment_ids ) ) {
			$existing_gallery = get_post_meta( $product_id, '_product_image_gallery', true );
			$existing_ids     = array_filter( explode( ',', $existing_gallery ) );

			$all_ids = array_merge( $existing_ids, $attachment_ids );
			update_post_meta( $product_id, '_product_image_gallery', implode( ',', $all_ids ) );
		}
	}

	/**
	 * Download image from URL to the media library.
	 *
	 * @param string $image_url Image URL.
	 *
	 * @return int|bool Attachment ID or false on failure.
	 */
	private function download_image_from_url( $image_url ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = download_url( $image_url );

		if ( is_wp_error( $tmp ) ) {
			return false;
		}

		$file_array = array(
			'name'     => basename( $image_url ),
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array );

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $file_array['tmp_name'] );
			return false;
		}

		return $attachment_id;
	}
}
