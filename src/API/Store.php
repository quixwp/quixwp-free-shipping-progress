<?php
/**
 * Store API extension.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\API;

use QuixWP\FreeShippingProgress\Frontend\Renderer;
defined( 'ABSPATH' ) || exit;

/** Piggyback on WooCommerce's cart responses, authentication and session handling. */
final class Store {
	/**
	 * Register supported Store API extension.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'quixwp-free-shipping-progress',
				'data_callback'   => array( self::class, 'data' ),
				'schema_callback' => array( self::class, 'schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}
	/**
	 * Render the same server-side model used by classic templates.
	 *
	 * @return array Only escaped presentation HTML; no customer data.
	 */
	public static function data() {
		return array( 'html' => Renderer::render( false ) );
	}
	/**
	 * Declare the public schema.
	 *
	 * @return array Extension schema.
	 */
	public static function schema() {
		return array(
			'html' => array(
				'description' => __( 'Escaped free shipping progress presentation.', 'quixwp-free-shipping-progress' ),
				'type'        => 'string',
				'readonly'    => true,
			),
		);
	}
}
