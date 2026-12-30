<?php
/**
 * Plugin wiring.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Core;

use QuixWP\FreeShippingProgress\Frontend\Renderer;
use QuixWP\FreeShippingProgress\API\Store;
use QuixWP\FreeShippingProgress\Admin\Page;
defined( 'ABSPATH' ) || exit;

/** Native integrations without shipping mutations. */
final class Plugin {
	/**
	 * Locations already rendered during this request.
	 *
	 * @var array
	 */
	private static $rendered = array();
	/**
	 * Register hooks safely when WooCommerce is present.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'dependency_notice' ) );
			return;
		}
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'woocommerce_blocks_loaded', array( Store::class, 'register' ) );
		// Some WooCommerce releases load Blocks before plugins_loaded.
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			Store::register();
		}
		add_action( 'woocommerce_before_cart_totals', array( self::class, 'cart' ) );
		add_action( 'woocommerce_review_order_before_payment', array( self::class, 'checkout' ) );
		add_action( 'woocommerce_widget_shopping_cart_before_buttons', array( self::class, 'mini' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_footer', array( self::class, 'late_styles' ), 5 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'inner_assets' ) );
		add_filter( 'render_block', array( self::class, 'block_assets' ), 10, 2 );
		if ( is_admin() ) {
			Page::hooks();
		}
	}
	/**
	 * Register scripts, shortcode and real server-rendered block.
	 *
	 * @return void
	 */
	public static function register() {
		wp_register_style( 'qwp-fsp', QWP_FSP_URL . 'assets/css/frontend.css', array(), QWP_FSP_VERSION );
		wp_register_script( 'qwp-fsp-editor', QWP_FSP_URL . 'assets/js/dist/editor.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n' ), QWP_FSP_VERSION, true );
		wp_register_script( 'qwp-fsp-live', QWP_FSP_URL . 'assets/js/dist/frontend.js', array( 'wp-api-fetch', 'wp-data' ), QWP_FSP_VERSION, true );
		wp_register_script( 'qwp-fsp-slots', QWP_FSP_URL . 'assets/js/dist/slots.js', array( 'wp-element', 'wp-data', 'wp-plugins', 'wc-blocks-checkout', 'qwp-fsp-live' ), QWP_FSP_VERSION, true );
		// The iframe editor API was introduced in WordPress 6.3.
		$api_version = version_compare( get_bloginfo( 'version' ), '6.3', '<' ) ? 2 : 3;
		wp_add_inline_script( 'qwp-fsp-editor', 'window.quixwpFspBlockVersion = ' . $api_version . ';', 'before' );
		register_block_type(
			QWP_FSP_PATH . 'blocks/cart',
			array(
				'api_version'     => $api_version,
				'render_callback' => array( self::class, 'inner_block' ),
			)
		);
		register_block_type(
			QWP_FSP_PATH . 'blocks',
			array(
				'api_version'     => $api_version,
				'render_callback' => array( self::class, 'block' ),
			)
		);
		add_shortcode( 'quixwp_free_shipping_progress', array( self::class, 'shortcode' ) );
		wp_set_script_translations( 'qwp-fsp-editor', 'quixwp-free-shipping-progress', QWP_FSP_PATH . 'languages' );
	}
	/**
	 * Load lightweight assets where a cart surface can occur.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$s = Settings::get();
		if ( ! $s['enabled'] ) {
			return;
		}
		$post    = get_post();
		$content = $post ? $post->post_content : '';
		$manual  = has_shortcode( $content, 'quixwp_free_shipping_progress' ) || has_block( 'quixwp/free-shipping-progress', $content );
		// Mini-cart widgets and template parts can exist on any storefront page.
		if ( $manual || is_cart() || is_checkout() || in_array( 'mini', $s['locations'], true ) ) {
			self::assets();
		}
		$cart_block     = has_block( 'woocommerce/cart', $content );
		$checkout_block = has_block( 'woocommerce/checkout', $content );
		wp_localize_script( 'qwp-fsp-live', 'qwpFspRuntime', array( 'blocks' => $cart_block || $checkout_block ) );
		if ( ( $cart_block || $checkout_block ) && wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			wp_enqueue_script( 'qwp-fsp-slots' );
			wp_localize_script( 'qwp-fsp-slots', 'qwpFspPlacement', array( 'enabled' => ! $manual && ! has_block( 'quixwp/free-shipping-progress-cart', $content ) && in_array( $cart_block ? 'cart' : 'checkout', $s['locations'], true ) ) );
		}
	}
	/**
	 * Load official inner-block registration when supported.
	 *
	 * @return void
	 */
	public static function inner_assets() {
		if ( wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			wp_enqueue_script( 'qwp-fsp-slots' );
		}
	}
	/**
	 * Load integration assets when a Mini-Cart template is actually rendered.
	 *
	 * @param string $html Rendered block.
	 * @param array  $block Parsed block.
	 * @return string Unchanged HTML.
	 */
	public static function block_assets( $html, $block ) {
		if ( 'woocommerce/mini-cart' === $block['blockName'] && Settings::get()['enabled'] ) {
			self::assets();
			self::inner_assets();
		}
		return $html;
	}
	/**
	 * Render a WooCommerce inner block with its required public identifier.
	 *
	 * @return string HTML.
	 */
	public static function inner_block() {
		self::inner_assets();
		return '<div data-block-name="quixwp/free-shipping-progress-cart">' . self::block() . '</div>';
	}

	/**
	 * Enqueue assets for late/manual template placements too.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! Settings::get()['enabled'] ) {
			return;
		}
		wp_enqueue_style( 'qwp-fsp' );
		wp_enqueue_script( 'qwp-fsp-live' );
		// jQuery is used only to interoperate with classic WooCommerce events.
		wp_enqueue_script( 'jquery' );
	}
	/**
	 * Print styles for shortcodes rendered by a theme after wp_head.
	 *
	 * @return void
	 */
	public static function late_styles() {
		if ( wp_style_is( 'qwp-fsp', 'enqueued' ) && ! wp_style_is( 'qwp-fsp', 'done' ) ) {
			wp_print_styles( 'qwp-fsp' );
		}
	}

	/**
	 * Render shortcode, suppressing automatic placement on the same main surface.
	 *
	 * @return string HTML.
	 */
	public static function shortcode() {
		self::assets();
		return Renderer::render( true );
	}
	/**
	 * Render native block using identical PHP logic.
	 *
	 * @return string Block HTML.
	 */
	public static function block() {
		self::assets();
		return '<div ' . get_block_wrapper_attributes() . '>' . Renderer::render( true ) . '</div>';
	}
	/**
	 * Render classic Cart placement.
	 *
	 * @return void
	 */
	public static function cart() {
		self::automatic( 'cart' ); }
	/**
	 * Render classic Checkout placement inside the refreshed payment fragment.
	 *
	 * @return void
	 */
	public static function checkout() {
		self::automatic( 'checkout' ); }
	/**
	 * Render classic mini-cart within native widget fragment lifecycle.
	 *
	 * @return void
	 */
	public static function mini() {
		self::automatic( 'mini' ); }
	/**
	 * Guard automatic placement against manual content and repeated hooks.
	 *
	 * @param string $location Placement name.
	 * @return void
	 */
	private static function automatic( $location ) {
		$s = Settings::get();
		if ( ! $s['enabled'] || ! in_array( $location, $s['locations'], true ) || isset( self::$rendered[ $location ] ) ) {
			return;
		}
		$post = get_post();
		if ( 'mini' !== $location && $post && ( has_block( 'quixwp/free-shipping-progress', $post->post_content ) || has_block( 'quixwp/free-shipping-progress-cart', $post->post_content ) || has_shortcode( $post->post_content, 'quixwp_free_shipping_progress' ) ) ) {
			return;
		}
		self::$rendered[ $location ] = true;
		self::assets();
		echo Renderer::render( false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped at template boundary.
	}
	/**
	 * Display an administrator-only dependency notice.
	 *
	 * @return void
	 */
	public static function dependency_notice() {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'QuixWP Free Shipping Progress requires WooCommerce to be active.', 'quixwp-free-shipping-progress' ) . '</p></div>';
		}
	}
}
