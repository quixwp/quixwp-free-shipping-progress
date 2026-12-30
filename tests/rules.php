<?php
/** Dependency-free PHP arithmetic regression suite: php tests/rules.php. */
define( 'ABSPATH', __DIR__ );
defined( 'ABSPATH' ) || exit;
require dirname( __DIR__ ) . '/src/Shipping/Rule.php';
use QuixWP\FreeShippingProgress\Shipping\Rule;
$checks = 0;
/**
 * Assert a result with an explicit failure exit.
 * @param bool $condition Assertion.
 * @param string $label Scenario.
 * @return void
 */
function check( $condition, $label ) {
	global $checks;
	++$checks;
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: $label\n" );
		exit( 1 );
	}
}
foreach ( array( 0, 2, 3, 4 ) as $decimals ) {
	foreach ( array( '', 'coupon', 'min_amount', 'either', 'both' ) as $requires ) {
		foreach ( array( false, true ) as $coupon ) {
			foreach ( array( 45, 75, 90 ) as $subtotal ) {
				$r = Rule::evaluate( $requires, 75, $subtotal, 0, 0, false, 'no', $coupon, $decimals );
				$expected = array( '' => true, 'coupon' => $coupon, 'min_amount' => $subtotal >= 75, 'either' => $coupon || $subtotal >= 75, 'both' => $coupon && $subtotal >= 75 );
				check( $r['eligible'] === $expected[ $requires ], "$requires/$coupon/$subtotal/$decimals" );
				check( in_array( $requires, array( '', 'coupon' ), true ) ? null === $r['progress'] : $r['progress'] <= 100 && $r['progress'] >= 0, 'bounded or absent progress' );
			}
		}
	}
}
$r = Rule::evaluate( 'min_amount', 75, 45, 0, 0, false, 'no', false, 2 );
check( 30.0 === $r['remaining'] && 60.0 === $r['progress'], '45/75 example' );
$r = Rule::evaluate( 'min_amount', 75, 80, 10, 2, true, 'no', false, 2 );
check( 68.0 === $r['cart_total'] && ! $r['eligible'] && 7.0 === $r['remaining'], 'tax inclusive coupon discount' );
$r = Rule::evaluate( 'min_amount', 75, 80, 10, 2, false, 'no', false, 2 );
check( 70.0 === $r['cart_total'] && 5.0 === $r['remaining'], 'tax exclusive coupon discount' );
$r = Rule::evaluate( 'min_amount', 75, 80, 10, 2, true, 'yes', false, 2 );
check( 80.0 === $r['cart_total'] && $r['eligible'], 'before discount rule' );
$r = Rule::evaluate( 'min_amount', 75, 74.995, 0, 0, false, 'no', false, 2 );
check( $r['eligible'], 'half up currency rounding' );
$r = Rule::evaluate( 'min_amount', 75, 74.994, 0, 0, false, 'no', false, 2 );
check( ! $r['eligible'] && abs( $r['remaining'] - 0.01 ) < 0.00001, 'below rounding boundary' );
$r = Rule::evaluate( 'min_amount', 75, 74.5, 0, 0, false, 'no', false, 0 );
check( $r['eligible'], 'JPY rounding' );
$r = Rule::evaluate( 'min_amount', 75, 74.9995, 0, 0, false, 'no', false, 3 );
check( $r['eligible'], 'three decimal precision' );
$r = Rule::evaluate( 'both', 75, 90, 0, 0, false, 'no', false, 2 );
check( ! $r['eligible'] && $r['coupon_required'], 'AND does not unlock at minimum alone' );
$r = Rule::evaluate( 'either', 75, 20, 0, 0, false, 'no', true, 2 );
check( $r['eligible'], 'OR coupon qualifies below threshold' );
$r = Rule::evaluate( 'min_amount', 0, 20, 0, 0, false, 'no', false, 2 );
check( $r['eligible'] && 100 === $r['progress'], 'zero threshold no division by zero' );
$r = Rule::evaluate( 'min_amount', 75, 100, 25, 0, false, 'no', false, 2 );
check( $r['eligible'], '25 percent discount exactly at threshold' );
$r = Rule::evaluate( 'min_amount', 75, 100, 26, 0, false, 'no', false, 2 );
check( ! $r['eligible'], 'discount crosses threshold' );
echo "Passed $checks arithmetic assertions.\n";
