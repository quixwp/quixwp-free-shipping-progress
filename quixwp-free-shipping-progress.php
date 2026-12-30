<?php
/**
 * Plugin Name: QuixWP Free Shipping Progress for WooCommerce
 * Description: Accessible progress toward WooCommerce’s native free shipping rules.
 * Version: 1.0.0
 * Author: QuixWP
 * Author URI: https://quixwp.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: quixwp-free-shipping-progress
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC tested up to: 11.4.2
 * WC requires at least: 7.0
 * Requires Plugins: woocommerce
 *
 * @package QuixWP\FreeShippingProgress
 */

defined( 'ABSPATH' ) || exit;
define( 'QWP_FSP_FILE', __FILE__ );
define( 'QWP_FSP_PATH', plugin_dir_path( __FILE__ ) );
define( 'QWP_FSP_URL', plugin_dir_url( __FILE__ ) );
define( 'QWP_FSP_VERSION', '1.0.0' );
/**
 * Autoload plugin classes without a runtime Composer dependency.
 *
 * @param string $class_name Qualified class name.
 * @return void
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'QuixWP\\FreeShippingProgress\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = QWP_FSP_PATH . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
add_action( 'plugins_loaded', array( 'QuixWP\\FreeShippingProgress\\Core\\Plugin', 'boot' ), 20 );
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
