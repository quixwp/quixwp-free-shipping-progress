<?php
/** Read-only service regression tests using isolated WooCommerce doubles. */
define( 'ABSPATH', __DIR__ );
defined( 'ABSPATH' ) || exit;
require __DIR__ . '/support.php';
require dirname( __DIR__ ) . '/src/Core/Settings.php';
require dirname( __DIR__ ) . '/src/Shipping/Rule.php';
require dirname( __DIR__ ) . '/src/Shipping/Currency.php';
require dirname( __DIR__ ) . '/src/Shipping/Progress.php';
use QuixWP\FreeShippingProgress\Shipping\Progress;
$checks = 0;
/**
 * Assert condition.
 * @param bool $condition Test assertion.
 * @param string $label Scenario.
 * @return void
 */
function expect( $condition, $label ) {
	global $checks;
	++$checks;
	if ( ! $condition ) { fwrite( STDERR, "FAIL: $label\n" ); exit( 1 ); }
}
/**
 * Fresh cart and methods.
 * @return Progress Service.
 */
function fixture() {
	$GLOBALS['wc'] = new TestWC();
	$GLOBALS['methods'] = array( new WC_Shipping_Free_Shipping() );
	$GLOBALS['currency'] = 'USD';
	$GLOBALS['filters'] = array();
	$GLOBALS['settings'] = array();
	return new Progress();
}
$s = fixture();
$r = $s->calculate();
expect( $r['visible'] && 30.0 === $r['items'][0]['remaining'], 'below threshold' );
expect( ! $r['items'][0]['available'], 'no manufactured rate' );
WC()->cart->subtotal = 75;
$r = $s->calculate();
expect( 'conditional' === $r['items'][0]['state'], 'minimum alone never claims availability' );
$package = WC()->cart->get_shipping_packages()[0];
$package['rates'] = array( 'free_shipping:1' => new TestRate() );
WC()->shipping()->packages = array( $package );
$r = $s->calculate();
expect( 'available' === $r['items'][0]['state'] && ! $r['items'][0]['selected'], 'available does not imply selected' );
WC()->session->chosen = array( 'free_shipping:1' );
$r = $s->calculate();
expect( 'selected' === $r['items'][0]['state'], 'actual selected rate' );
$rate = $package['rates']['free_shipping:1'];
$rate->taxes = array( '0.00' );
expect( 'selected' === $s->calculate()['items'][0]['state'], 'zero tax reported as a decimal string' );
$rate->taxes = array( '0.01' );
expect( ! $s->calculate()['items'][0]['available'], 'nonzero tax prevents a free shipping claim' );
$rate->taxes = array();
WC()->shipping()->packages[0]['rates'] = array();
$r = $s->calculate();
expect( ! $r['items'][0]['available'], 'third-party removed rate' );
WC()->shipping()->packages = array( $package );
WC()->cart->destination = 'CA';
$r = $s->calculate();
expect( ! $r['items'][0]['available'], 'stale destination cannot confirm rates' );
$s = fixture(); WC()->customer->known = false;
$r = $s->calculate();
expect( 'neutral' === $r['items'][0]['state'] && null === $r['items'][0]['threshold'], 'unknown destination' );
WC()->cart->calculated = true;
expect( 'neutral' === $s->calculate()['items'][0]['state'], 'default country alone is not a confirmed address' );
WC()->cart->postcode = '94105';
expect( 'progress' === $s->calculate()['items'][0]['state'], 'block cart with calculated shipping and postcode' );
$s = fixture(); WC()->cart->virtual = true;
expect( ! $s->calculate()['visible'], 'virtual-only hidden' );
$s = fixture(); WC()->cart->empty = true;
expect( ! $s->calculate()['visible'], 'empty cart hidden by default' );
$GLOBALS['settings'] = array( 'hide_empty' => false );
expect( $s->calculate()['visible'], 'empty neutral if configured' );
$s = fixture(); $GLOBALS['methods'] = array();
expect( ! $s->calculate()['visible'], 'unconfigured zone hidden' );
$s = fixture(); $GLOBALS['currency'] = 'EUR';
$r = $s->calculate();
expect( null === $r['items'][0]['threshold'], 'unsupported conversion never compares amounts' );
$s = fixture(); $GLOBALS['WOOCS'] = new stdClass();
expect( null === $s->calculate()['items'][0]['threshold'], 'known converter conservative even at base code' );
unset( $GLOBALS['WOOCS'] );
$s = fixture(); $GLOBALS['methods'][0]->requires = 'coupon';
$r = $s->calculate();
expect( null === $r['items'][0]['progress'], 'coupon only no bar' );
$s = fixture(); $GLOBALS['methods'][0]->requires = '';
expect( null === $s->calculate()['items'][0]['threshold'], 'no requirement no invented threshold' );
$s = fixture(); $GLOBALS['methods'][0]->requires = 'both'; WC()->cart->subtotal = 90;
$r = $s->calculate();
expect( ! $r['items'][0]['eligible'] && false !== strpos( $r['items'][0]['message'], 'coupon' ), 'AND coupon message' );
$s = fixture(); WC()->cart->count = 2;
$r = $s->calculate();
expect( 2 === count( $r['items'] ) && '' !== $r['items'][0]['label'], 'packages separately labeled' );
$s = fixture(); $GLOBALS['filters']['quixwp_free_shipping_progress_visible'] = false;
expect( ! $s->calculate()['visible'], 'visibility filter can suppress' );
$s = fixture(); $GLOBALS['settings'] = array( 'enabled' => false );
expect( ! $s->calculate()['visible'], 'disabled hidden' );
echo "Passed $checks service assertions.\n";
