<?php
/** Isolated test doubles; never included in distribution. */
defined( 'ABSPATH' ) || exit;
function __( $text, $domain = '' ) { return $text; }
function get_option( $name, $default = false ) { return 'woocommerce_currency' === $name ? 'USD' : ( $GLOBALS['settings'] ?? $default ); }
function get_woocommerce_currency() { return $GLOBALS['currency']; }
function wc_get_price_decimals() { return 2; }
function wc_price( $number ) { return '$' . number_format( $number, 2 ); }
function get_bloginfo( $name ) { return 'UTF-8'; }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function sanitize_text_field( $value ) { return strip_tags( $value ); }
function apply_filters( $name, $value, ...$args ) { return $GLOBALS['filters'][ $name ] ?? $value; }
function do_action( $name, ...$args ) {}
function WC() { return $GLOBALS['wc']; }
class WC_Shipping_Free_Shipping {
	public $id = 'free_shipping';
	public $instance_id = 1;
	public $min_amount = 75;
	public $requires = 'min_amount';
	public $ignore_discounts = 'no';
}
class WC_Shipping_Zones {
	public static function get_zone_matching_package( $package ) { return new TestZone(); }
}
class TestZone {
	public function get_id() { return 1; }
	public function get_shipping_methods( $enabled ) { return $GLOBALS['methods']; }
}
class TestWC {
	public $cart;
	public $customer;
	public $session;
	public $shipping;
	public function __construct() { $this->cart = new TestCart(); $this->customer = new TestCustomer(); $this->session = new TestSession(); $this->shipping = new TestShipping(); }
	public function shipping() { return $this->shipping; }
}
class TestCart {
	public $subtotal = 45;
	public $virtual = false;
	public $empty = false;
	public $count = 1;
	public $destination = 'US';
	public $postcode = '';
	public $calculated = false;
	public function has_calculated_shipping() { return $this->calculated; }
	public function is_empty() { return $this->empty; }
	public function needs_shipping() { return ! $this->virtual; }
	public function get_coupons() { return array(); }
	public function get_shipping_packages() { return array_fill( 0, $this->count, array( 'destination' => array( 'country' => $this->destination, 'postcode' => $this->postcode ), 'contents_cost' => $this->subtotal ) ); }
	public function get_displayed_subtotal() { return $this->subtotal; }
	public function get_discount_total() { return 0; }
	public function get_discount_tax() { return 0; }
	public function display_prices_including_tax() { return false; }
}
class TestCustomer {
	public $known = true;
	public function has_calculated_shipping() { return $this->known; }
}
class TestSession {
	public $chosen = array();
	public function get( $key, $default ) { return $this->chosen; }
}
class TestShipping {
	public $packages = array();
	public function get_packages() { return $this->packages; }
}
class TestRate {
	public $taxes = array();
	public function get_method_id() { return 'free_shipping'; }
	public function get_instance_id() { return 1; }
	public function get_cost() { return 0; }
	public function get_taxes() { return $this->taxes; }
}
