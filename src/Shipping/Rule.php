<?php
/**
 * Native rule arithmetic.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Shipping;

defined( 'ABSPATH' ) || exit;

/** Pure, independently testable monetary and coupon rule model. */
final class Rule {
	/**
	 * Evaluate native rule inputs. Eligibility is advisory until rates confirm it.
	 *
	 * @param string $requires Native requirement.
	 * @param float  $threshold Threshold in the cart currency.
	 * @param float  $subtotal Displayed subtotal.
	 * @param float  $discount Discount excluding tax.
	 * @param float  $discount_tax Discount tax.
	 * @param bool   $including_tax Whether cart display includes tax.
	 * @param string $ignore_discounts Native yes/no setting.
	 * @param bool   $coupon Valid free shipping coupon present.
	 * @param int    $decimals Currency precision.
	 * @return array Rule result.
	 */
	public static function evaluate( $requires, $threshold, $subtotal, $discount, $discount_tax, $including_tax, $ignore_discounts, $coupon, $decimals ) {
		$total = $subtotal;
		if ( 'no' === $ignore_discounts ) {
			$total -= $discount + ( $including_tax ? $discount_tax : 0 );
		}
		$total    = class_exists( '\\Automattic\\WooCommerce\\Utilities\\NumberUtil' )
			? \Automattic\WooCommerce\Utilities\NumberUtil::round( $total, $decimals ) : round( $total, $decimals );
		$monetary = in_array( $requires, array( 'min_amount', 'either', 'both' ), true );
		$met      = $total >= $threshold;
		$eligible = '' === $requires || ( 'coupon' === $requires && $coupon ) || ( 'min_amount' === $requires && $met ) || ( 'either' === $requires && ( $met || $coupon ) ) || ( 'both' === $requires && $met && $coupon );
		return array(
			'cart_total'      => (float) $total,
			'threshold'       => $monetary ? (float) $threshold : null,
			'remaining'       => $monetary ? max( 0, round( $threshold - $total, $decimals ) ) : null,
			'progress'        => $monetary ? ( $threshold > 0 ? min( 100, max( 0, 100 * $total / $threshold ) ) : 100 ) : null,
			'coupon_required' => 'coupon' === $requires || ( 'both' === $requires && ! $coupon ),
			'has_coupon'      => (bool) $coupon,
			'eligible'        => $eligible,
			'requires'        => $requires,
		);
	}
}
