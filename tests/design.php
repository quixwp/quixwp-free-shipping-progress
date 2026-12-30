<?php
/** Standalone preset and shipping diagnostics tests. */
define( 'ABSPATH', __DIR__ );
defined( 'ABSPATH' ) || exit;
require dirname( __DIR__ ) . '/src/Core/Settings.php';
use QuixWP\FreeShippingProgress\Core\Settings;

function __( $value ) { return $value; }
function esc_html( $value ) { return htmlspecialchars( $value ); }
function esc_html__( $value ) { return esc_html( $value ); }
function esc_html_e( $value ) { echo esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function esc_attr( $value ) { return esc_html( $value ); }
function admin_url( $path ) { return $path; }
function add_query_arg( $key, $id, $path ) { return "$path&$key=$id"; }
function get_option( $key ) { return 'USD'; }
function wc_price( $value ) { return '$' . $value; }
function wp_kses_post( $value ) { return $value; }
function wc_coupons_enabled() { return $GLOBALS['coupons']; }
function wc_shipping_enabled() { return true; }
function verify( $value, $message ) {
	if ( ! $value ) {
		throw new RuntimeException( $message );
	}
}

class WC_Shipping_Free_Shipping {
	public $id = 'free_shipping';
	public $enabled = 'yes';
	public $requires;
	public $min_amount = '100';
	public $ignore_discounts = 'no';
	public $instance_id = 1;
	public function get_title() { return 'Free'; }
	public function __construct( $rule ) { $this->requires = $rule; }
}
class WC_Shipping_Zone {
	public function get_shipping_methods() { return array(); }
}
class WC_Shipping_Zones {
	public static function get_zones() {
		return array( array( 'zone_id' => 1, 'zone_name' => 'A & B', 'shipping_methods' => $GLOBALS['fixtures'] ) );
	}
}
function panel( $fixtures, $coupons = true ) {
	$GLOBALS['fixtures'] = $fixtures;
	$GLOBALS['coupons'] = $coupons;
	ob_start();
	include dirname( __DIR__ ) . '/src/Admin/diagnostics.php';
	return preg_replace( '/\s+/', ' ', strip_tags( ob_get_clean() ) );
}

verify( 6 === count( Settings::presets() ), 'Six presets' );
foreach ( array_keys( Settings::presets() ) as $id ) {
	verify( $id === Settings::sanitize( array( 'preset' => $id ) )['preset'], 'Save ' . $id );
}
foreach ( array( 'invalid', array(), null ) as $invalid ) {
	verify( 'classic' === Settings::sanitize( array( 'preset' => $invalid ) )['preset'], 'Fallback' );
}
$none = panel( array() );
verify( false === strpos( $none, 'No requirement' ) && 2 === substr_count( $none, 'Not configured' ), 'Absent methods' );
verify( false !== strpos( $none, 'A &amp; B' ), 'Zone names escaped' );
$both = new WC_Shipping_Free_Shipping( 'both' );
$either = new WC_Shipping_Free_Shipping( 'either' );
$either->ignore_discounts = 'yes';
$summary = panel( array( $both, $either ) );
verify( false !== strpos( $summary, 'Minimum and coupon $100 After discounts Coupon required' ), 'AND rule' );
verify( false !== strpos( $summary, 'Minimum or coupon $100 Before discounts Ready' ), 'OR rule' );
verify( false !== strpos( panel( array( $both ), false ), 'Coupons off' ), 'Coupons disabled' );
$both->enabled = 'no';
verify( false !== strpos( panel( array( $both ) ), 'Disabled' ), 'Disabled method' );
verify( false !== strpos( panel( array( new WC_Shipping_Free_Shipping( '' ) ) ), 'No requirement' ), 'Unconditional method' );
verify( false === strpos( panel( array( new WC_Shipping_Free_Shipping( 'coupon' ) ) ), '$100' ), 'Coupon-only method' );
echo "Preset and shipping diagnostics checks passed.\n";
