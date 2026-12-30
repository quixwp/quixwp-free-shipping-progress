<?php
/**
 * Currency trust boundary.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Shipping;

defined( 'ABSPATH' ) || exit;

/** Reject ambiguous converted prices instead of inventing exchange rates. */
final class Currency {
	/**
	 * Whether no known currency conversion is active and currency is unchanged.
	 * Conversion integrations can confirm support through the documented filter.
	 *
	 * @return bool Whether the default native threshold is safe to compare.
	 */
	public static function is_native() {
		$converter = isset( $GLOBALS['WOOCS'] ) || isset( $GLOBALS['woocommerce_wpml'] )
			|| class_exists( 'WC_Aelia_CurrencySwitcher' )
			|| class_exists( 'WOOMULTI_CURRENCY' )
			|| class_exists( 'WOOMULTI_CURRENCY_F_Data' )
			|| class_exists( 'WCPBC_Pricing_Zones' );
		return ! $converter && get_woocommerce_currency() === get_option( 'woocommerce_currency' );
	}
}
