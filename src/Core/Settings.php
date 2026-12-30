<?php
/**
 * Settings storage.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Core;

defined( 'ABSPATH' ) || exit;

/** Single organized option with strict validation. */
final class Settings {
	const OPTION = 'qwp_free_shipping_progress';

	/** Presets are starting points. Merchants can still adjust every control. */
	public static function presets() {
		return array(
			'classic'  => array( __( 'Classic', 'quixwp-free-shipping-progress' ), '#14b8a6', '#e5e7eb', '#1f2937', 8, 12 ),
			'minimal'  => array( __( 'Minimal', 'quixwp-free-shipping-progress' ), '#334155', '#e2e8f0', '#1e293b', 3, 0 ),
			'gradient' => array( __( 'Gradient', 'quixwp-free-shipping-progress' ), '#7041db', '#ece7ff', '#382863', 10, 12 ),
			'steps'    => array( __( 'Segments', 'quixwp-free-shipping-progress' ), '#2563eb', '#dbeafe', '#17305a', 10, 3 ),
			'stripe'   => array( __( 'Stripes', 'quixwp-free-shipping-progress' ), '#dc5a21', '#ffeadb', '#662c13', 12, 12 ),
			'midnight' => array( __( 'Midnight', 'quixwp-free-shipping-progress' ), '#5eead4', '#364459', '#f8fafc', 7, 10 ),
		);
	}
	/**
	 * Default configuration.
	 *
	 * @return array Defaults.
	 */
	public static function defaults() {
		return array(
			'preset'           => 'classic',
			'enabled'          => true,
			'hide_empty'       => true,
			'locations'        => array( 'cart', 'checkout', 'mini' ),
			'color'            => '#14b8a6',
			'track'            => '#e5e7eb',
			'text'             => '#1f2937',
			'height'           => 8,
			'radius'           => 12,
			'icon'             => true,
			'progress_message' => __( 'You’re {remaining} away from the free shipping minimum. Final availability depends on your shipping details.', 'quixwp-free-shipping-progress' ),
			'success_message'  => __( 'Free shipping is available! Choose it from your shipping options.', 'quixwp-free-shipping-progress' ),
			'coupon_message'   => __( 'A valid free shipping coupon is required.', 'quixwp-free-shipping-progress' ),
		);
	}
	/**
	 * Read validated settings.
	 *
	 * @return array Settings.
	 */
	public static function get() {
		return array_merge( self::defaults(), (array) get_option( self::OPTION, array() ) );
	}
	/**
	 * Validate submitted settings; discard unknown keys and placeholders.
	 *
	 * @param mixed $input Submitted data.
	 * @return array Sanitized configuration.
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();
		if ( isset( $input['preset'] ) && is_string( $input['preset'] ) && isset( self::presets()[ $input['preset'] ] ) ) {
			$out['preset'] = $input['preset'];
		}
		foreach ( array( 'enabled', 'hide_empty', 'icon' ) as $key ) {
			$out[ $key ] = ! empty( $input[ $key ] );
		}
		$out['locations'] = array_values( array_intersect( array( 'cart', 'checkout', 'mini' ), isset( $input['locations'] ) && is_array( $input['locations'] ) ? array_filter( $input['locations'], 'is_string' ) : array() ) );
		foreach ( array( 'color', 'track', 'text' ) as $key ) {
			$color = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : null;
			if ( $color ) {
				$out[ $key ] = $color;
			}
		}
		foreach ( array(
			'height' => array( 2, 24 ),
			'radius' => array( 0, 32 ),
		) as $key => $limits ) {
			$out[ $key ] = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? max( $limits[0], min( $limits[1], absint( $input[ $key ] ) ) ) : $out[ $key ];
		}
		foreach ( array( 'progress_message', 'success_message', 'coupon_message' ) as $key ) {
			if ( ! isset( $input[ $key ] ) || ! is_string( $input[ $key ] ) ) {
				continue;
			}
			$message = sanitize_text_field( $input[ $key ] );
			preg_match_all( '/\{[^}]*\}/', $message, $matches );
			if ( array_diff( $matches[0], array( '{remaining}', '{threshold}', '{cart_total}' ) ) ) {
				\WC_Admin_Settings::add_error( __( 'Unknown message placeholder. The default message was restored.', 'quixwp-free-shipping-progress' ) );
				continue;
			}
			$out[ $key ] = '' !== $message ? $message : $out[ $key ];
		}
		return $out;
	}
}
