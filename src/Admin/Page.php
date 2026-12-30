<?php
/**
 * Native settings page.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Admin;

use QuixWP\FreeShippingProgress\Core\Settings;
defined( 'ABSPATH' ) || exit;

/** Minimal WooCommerce administration UI. */
final class Page {
	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_filter( 'woocommerce_settings_tabs_array', array( self::class, 'tab' ), 60 );
		add_action( 'woocommerce_settings_tabs_qwp_fsp', array( self::class, 'render' ) );
		add_action( 'woocommerce_update_options_qwp_fsp', array( self::class, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/** Add a tab to the native WooCommerce settings form.
	 *
	 * @param array $tabs WooCommerce tabs.
	 */
	public static function tab( $tabs ) {
		$tabs['qwp_fsp'] = __( 'Free Shipping Progress', 'quixwp-free-shipping-progress' );
		return $tabs;
	}

	/** WooCommerce verifies the settings nonce before dispatching this hook. */
	public static function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST[ Settings::OPTION ] ) ) {
			return;
		}
		check_admin_referer( 'woocommerce-settings' );
		update_option( Settings::OPTION, Settings::sanitize( map_deep( wp_unslash( $_POST[ Settings::OPTION ] ), 'sanitize_text_field' ) ) );
	}

	/** Load preview and layout styles only on this tab.
	 *
	 * @param string $hook Admin screen hook.
	 */
	public static function assets( $hook ) {
		global $current_tab;
		if ( 'woocommerce_page_wc-settings' !== $hook || 'qwp_fsp' !== $current_tab ) {
			return;
		}
		wp_enqueue_style( 'qwp-fsp-admin', QWP_FSP_URL . 'assets/css/admin.css', array( 'qwp-fsp' ), QWP_FSP_VERSION );
		wp_enqueue_script( 'qwp-fsp-admin', QWP_FSP_URL . 'assets/js/dist/admin.js', array(), QWP_FSP_VERSION, true );
		// Preformat the bounded sample values with WooCommerce's currency settings.
		$prices = array();
		foreach ( range( 0, 125 ) as $amount ) {
			$prices[] = html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		}
		wp_add_inline_script( 'qwp-fsp-admin', 'window.qwpFspPrices = ' . wp_json_encode( $prices, JSON_HEX_TAG ) . ';', 'before' );
	}
	/**
	 * Render accessible native settings controls.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$s = Settings::get();
		?>
		<div id="qwp-fsp-settings">
		<div class="qwp-fsp-header">
			<img src="<?php echo esc_url( QWP_FSP_URL . 'assets/quixwp.svg' ); ?>" alt="" width="32" height="32">
			<span>QuixWP <strong><?php esc_html_e( 'Free Shipping Progress', 'quixwp-free-shipping-progress' ); ?></strong></span>
			<small>v<?php echo esc_html( QWP_FSP_VERSION ); ?></small>
		</div>
		<?php include __DIR__ . '/design.php'; ?>
		<div class="qwp-fsp-columns">
		<section>
		<h2><?php esc_html_e( 'Appearance', 'quixwp-free-shipping-progress' ); ?></h2>
		<table class="form-table" role="presentation"><tbody>
		<?php
		self::field( 'color', __( 'Progress color', 'quixwp-free-shipping-progress' ), 'color', $s );
		self::field( 'track', __( 'Track color', 'quixwp-free-shipping-progress' ), 'color', $s );
		self::field( 'text', __( 'Text color', 'quixwp-free-shipping-progress' ), 'color', $s );
		self::field( 'height', __( 'Bar height (2–24 px)', 'quixwp-free-shipping-progress' ), 'number', $s );
		self::field( 'radius', __( 'Corner radius (0–32 px)', 'quixwp-free-shipping-progress' ), 'number', $s );
		self::field( 'icon', __( 'Shipping icon', 'quixwp-free-shipping-progress' ), 'checkbox', $s );
		?>
		</tbody></table>
		</section>
		<section>
		<h2><?php esc_html_e( 'Messages', 'quixwp-free-shipping-progress' ); ?></h2>
		<p><?php esc_html_e( 'Plain text only. Available placeholders: {remaining}, {threshold}, {cart_total}. The qualified message means a free shipping option is available, not necessarily selected.', 'quixwp-free-shipping-progress' ); ?></p>
		<table class="form-table" role="presentation"><tbody>
		<?php
		self::field( 'progress_message', __( 'Remaining amount', 'quixwp-free-shipping-progress' ), 'text', $s );
		self::field( 'success_message', __( 'Qualified message', 'quixwp-free-shipping-progress' ), 'text', $s );
		self::field( 'coupon_message', __( 'Coupon required', 'quixwp-free-shipping-progress' ), 'text', $s );
		?>
		</tbody></table>
		</section>
		</div>
		<?php include __DIR__ . '/diagnostics.php'; ?>
		<section>
		<h2><?php esc_html_e( 'General', 'quixwp-free-shipping-progress' ); ?></h2>
		<table class="form-table" role="presentation"><tbody>
		<?php self::field( 'enabled', __( 'Enable indicator', 'quixwp-free-shipping-progress' ), 'checkbox', $s ); ?>
		<?php self::field( 'hide_empty', __( 'Hide on empty cart', 'quixwp-free-shipping-progress' ), 'checkbox', $s ); ?>
		<tr><th scope="row"><?php esc_html_e( 'Automatic locations', 'quixwp-free-shipping-progress' ); ?></th><td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'Automatic locations', 'quixwp-free-shipping-progress' ); ?></legend>
		<?php
		foreach ( array(
			'cart'     => __( 'Cart', 'quixwp-free-shipping-progress' ),
			'checkout' => __( 'Checkout', 'quixwp-free-shipping-progress' ),
			'mini'     => __( 'Classic mini-cart', 'quixwp-free-shipping-progress' ),
		) as $key => $label ) :
			?>
		<label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[locations][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $s['locations'], true ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
		<?php endforeach; ?></fieldset><p class="description"><?php esc_html_e( 'For the Mini-Cart Block, add Free Shipping Progress (Cart area) in the Site Editor.', 'quixwp-free-shipping-progress' ); ?></p></td></tr>
		</tbody></table>
		</section>
		</div>
		<?php
	}
	/**
	 * Output a fully escaped setting field.
	 *
	 * @param string $key Option key.
	 * @param string $label Accessible label.
	 * @param string $type Input type.
	 * @param array  $s Current settings.
	 * @return void
	 */
	private static function field( $key, $label, $type, $s ) {
		$id = 'qwp-fsp-' . $key;
		if ( 'text' === $type ) {
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td><textarea class="large-text" rows="2" maxlength="500" id="' . esc_attr( $id ) . '" name="' . esc_attr( Settings::OPTION . '[' . $key . ']' ) . '">' . esc_textarea( $s[ $key ] ) . '</textarea></td></tr>';
			return;
		}
		$class = 'checkbox' === $type ? 'qwp-fsp-switch' : '';
		echo '<tr class="' . esc_attr( $class ) . '"><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td><input id="' . esc_attr( $id ) . '" name="' . esc_attr( Settings::OPTION . '[' . $key . ']' ) . '" type="' . esc_attr( $type ) . '"';
		if ( 'checkbox' === $type ) {
			echo ' value="1" ' . checked( $s[ $key ], true, false );
		} else {
			echo ' value="' . esc_attr( $s[ $key ] ) . '"';
			if ( 'number' === $type ) {
				echo ' min="' . ( 'height' === $key ? '2' : '0' ) . '" max="' . ( 'height' === $key ? '24' : '32' ) . '" step="1"';
			}
		}
		echo '></td></tr>';
	}
}
