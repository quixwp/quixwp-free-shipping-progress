<?php
/**
 * Read-only inventory of native rules.
 *
 * @package QuixWP\FreeShippingProgress
 */

defined( 'ABSPATH' ) || exit;

( static function () {
	$shipping_url = admin_url( 'admin.php?page=wc-settings&tab=shipping' );
	$zones        = WC_Shipping_Zones::get_zones();
	$zones[]      = array(
		'zone_id'          => 0,
		'zone_name'        => __( 'Rest of the world', 'quixwp-free-shipping-progress' ),
		'shipping_methods' => ( new WC_Shipping_Zone( 0 ) )->get_shipping_methods(),
	);
	$rules        = array(
		''           => __( 'No requirement', 'quixwp-free-shipping-progress' ),
		'min_amount' => __( 'Minimum spend', 'quixwp-free-shipping-progress' ),
		'coupon'     => __( 'Coupon only', 'quixwp-free-shipping-progress' ),
		'both'       => __( 'Minimum and coupon', 'quixwp-free-shipping-progress' ),
		'either'     => __( 'Minimum or coupon', 'quixwp-free-shipping-progress' ),
	);
	$active       = 0;
	?>
<section>
	<h2><?php esc_html_e( 'Shipping diagnostics', 'quixwp-free-shipping-progress' ); ?></h2>
	<p><?php esc_html_e( 'WooCommerce matches the first zone for the shipping address. Select a zone to edit its methods.', 'quixwp-free-shipping-progress' ); ?></p>
	<div class="qwp-fsp-scroll">
	<table class="qwp-fsp-zones">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Shipping zone', 'quixwp-free-shipping-progress' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Free shipping rule', 'quixwp-free-shipping-progress' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Minimum', 'quixwp-free-shipping-progress' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Status', 'quixwp-free-shipping-progress' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $zones as $zone ) : ?>
			<?php
			$methods = array_filter(
				$zone['shipping_methods'],
				static function ( $method ) {
					return $method instanceof WC_Shipping_Free_Shipping && 'free_shipping' === $method->id;
				}
			);
			$edit    = add_query_arg( 'zone_id', $zone['zone_id'], $shipping_url );
			?>
			<?php foreach ( $methods ? $methods : array( null ) as $method ) : ?>
				<?php
				$rule    = $method ? $method->requires : null;
				$minimum = in_array( $rule, array( 'min_amount', 'both', 'either' ), true );
				$valid   = ! $minimum || ( is_numeric( $method->min_amount ) && $method->min_amount >= 0 );
				$tone    = 'muted';
				if ( ! $method ) {
					$rule_status = __( 'Not configured', 'quixwp-free-shipping-progress' );
				} elseif ( 'yes' !== $method->enabled ) {
					$rule_status = __( 'Disabled', 'quixwp-free-shipping-progress' );
				} elseif ( ! wc_shipping_enabled() ) {
					$rule_status = __( 'Shipping off', 'quixwp-free-shipping-progress' );
				} elseif ( ! $valid || ! isset( $rules[ $rule ] ) ) {
					$rule_status = __( 'Check rule', 'quixwp-free-shipping-progress' );
					$tone        = 'warning';
				} elseif ( ! wc_coupons_enabled() && in_array( $rule, array( 'coupon', 'both' ), true ) ) {
					$rule_status = __( 'Coupons off', 'quixwp-free-shipping-progress' );
					$tone        = 'warning';
				} else {
					++$active;
					$conditional = in_array( $rule, array( 'coupon', 'both' ), true );
					$rule_status = $conditional ? __( 'Coupon required', 'quixwp-free-shipping-progress' ) : __( 'Ready', 'quixwp-free-shipping-progress' );
					$tone        = $conditional ? 'warning' : 'ready';
				}
				?>
				<tr>
					<th scope="row"><a href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( $zone['zone_name'] ); ?></a>
						<?php
						if ( count( $methods ) > 1 ) :
							?>
							<span><?php echo esc_html( $method->get_title() . ' #' . $method->instance_id ); ?></span><?php endif; ?>
					</th>
					<td><?php echo esc_html( $method ? ( $rules[ $rule ] ?? '—' ) : '—' ); ?></td>
					<td>
						<?php if ( $minimum && $valid ) : ?>
							<?php echo wp_kses_post( wc_price( $method->min_amount, array( 'currency' => get_option( 'woocommerce_currency' ) ) ) ); ?>
							<span><?php echo 'yes' === $method->ignore_discounts ? esc_html__( 'Before discounts', 'quixwp-free-shipping-progress' ) : esc_html__( 'After discounts', 'quixwp-free-shipping-progress' ); ?></span>
						<?php else : ?>
							—
						<?php endif; ?>
					</td>
					<td><strong class="qwp-fsp-status" data-tone="<?php echo esc_attr( $tone ); ?>"><?php echo esc_html( $rule_status ); ?></strong></td>
				</tr>
			<?php endforeach; ?>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>
	<p class="description">
		<?php if ( ! $active ) : ?>
			<?php esc_html_e( 'No usable free shipping method found. Check shipping settings and enable a native Free shipping method.', 'quixwp-free-shipping-progress' ); ?>
		<?php else : ?>
			<?php esc_html_e( 'Rules without a spending minimum show a message only. Actual availability depends on the cart and shipping rates.', 'quixwp-free-shipping-progress' ); ?>
		<?php endif; ?>
		<a href="<?php echo esc_url( $shipping_url ); ?>"><?php esc_html_e( 'Open shipping settings', 'quixwp-free-shipping-progress' ); ?></a>
	</p>
</section>
	<?php
} )();
