<?php
/**
 * Design picker and isolated sample cart.
 *
 * @package QuixWP\FreeShippingProgress
 */

use QuixWP\FreeShippingProgress\Core\Settings;
defined( 'ABSPATH' ) || exit;
( static function ( $s ) {
	?>
<section>
	<h2><?php esc_html_e( 'Design presets', 'quixwp-free-shipping-progress' ); ?></h2>
	<div class="qwp-fsp-presets" role="radiogroup" aria-label="<?php esc_attr_e( 'Design presets', 'quixwp-free-shipping-progress' ); ?>">
	<?php foreach ( Settings::presets() as $key => $preset ) : ?>
		<?php list( $name, $color, $track, $text, $height, $radius ) = $preset; ?>
		<label>
			<span class="qwp-fsp" aria-hidden="true" data-preset="<?php echo esc_attr( $key ); ?>" style="<?php echo esc_attr( sprintf( '--qwp-fsp-color:%s;--qwp-fsp-track:%s;--qwp-fsp-height:%dpx;--qwp-fsp-radius:%dpx;', $color, $track, $height, $radius ) ); ?>">
				<span class="qwp-fsp__track"><span class="qwp-fsp__fill" style="width:65%"></span></span>
			</span>
			<input type="radio" name="<?php echo esc_attr( Settings::OPTION ); ?>[preset]" value="<?php echo esc_attr( $key ); ?>" data-style="<?php echo esc_attr( wp_json_encode( compact( 'color', 'track', 'text', 'height', 'radius' ) ) ); ?>" <?php checked( $s['preset'], $key ); ?>>
			<?php echo esc_html( $name ); ?>
		</label>
	<?php endforeach; ?>
	</div>
	<p class="description"><?php esc_html_e( 'Choosing a preset replaces the colors, bar height and corner radius. Fine-tune them below.', 'quixwp-free-shipping-progress' ); ?></p>
	<div class="qwp-fsp-demo">
		<div class="qwp-fsp-toolbar">
			<h3><?php esc_html_e( 'Live preview', 'quixwp-free-shipping-progress' ); ?></h3>
			<div class="qwp-fsp-sizes">
				<button type="button" aria-pressed="true" data-size="desktop"><?php esc_html_e( 'Desktop', 'quixwp-free-shipping-progress' ); ?></button>
				<button type="button" aria-pressed="false" data-size="mobile"><?php esc_html_e( 'Mobile', 'quixwp-free-shipping-progress' ); ?></button>
			</div>
		</div>
		<div id="qwp-fsp-preview">
			<?php
			// Include the bundled storefront markup with sample data only.
			$settings         = $s;
			$settings['icon'] = true;
			$manual           = true;
			$data             = array(
				'visible' => true,
				'items'   => array(
					array(
						'state'    => 'progress',
						'message'  => '',
						'progress' => 60,
					),
				),
			);
			require QWP_FSP_PATH . 'templates/progress.php';
			?>
		</div>
		<div class="qwp-fsp-simulation wc-settings-prevent-change-event">
			<label for="qwp-fsp-sample"><?php esc_html_e( 'Sample cart', 'quixwp-free-shipping-progress' ); ?></label>
			<input id="qwp-fsp-sample" type="range" min="0" max="125" value="60">
			<output id="qwp-fsp-sample-output" for="qwp-fsp-sample"></output>
			<label><input id="qwp-fsp-require-coupon" type="checkbox"> <?php esc_html_e( 'Require coupon', 'quixwp-free-shipping-progress' ); ?></label>
		</div>
		<p class="description">
			<?php
			/* translators: %s: sample spending minimum. */
			printf( esc_html__( 'Sample minimum %s. Preview controls do not change shipping rules.', 'quixwp-free-shipping-progress' ), wp_kses_post( wc_price( 100 ) ) );
			?>
		</p>
	</div>
</section>
	<?php
} )( $s );
