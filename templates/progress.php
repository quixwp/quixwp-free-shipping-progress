<?php
/**
 * Override: your-theme/quixwp/free-shipping-progress/progress.php.
 *
 * @var array $data Public display model.
 * @var array $settings Validated settings.
 * @var bool  $manual Manual placement.
 * @package QuixWP\FreeShippingProgress
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="qwp-fsp" data-preset="<?php echo esc_attr( $settings['preset'] ); ?>" data-qwp-fsp="<?php echo $manual ? 'manual' : 'auto'; ?>" style="<?php echo esc_attr( \QuixWP\FreeShippingProgress\Frontend\Renderer::style() ); ?>" <?php echo $data['visible'] ? '' : 'hidden'; ?>>
<?php if ( $data['visible'] ) : ?>
	<?php foreach ( $data['items'] as $quixwp_item ) : ?>
	<div class="qwp-fsp__item" data-state="<?php echo esc_attr( $quixwp_item['state'] ); ?>">
		<?php
		if ( ! empty( $quixwp_item['label'] ) ) :
			?>
			<p class="qwp-fsp__label"><?php echo esc_html( $quixwp_item['label'] ); ?></p><?php endif; ?>
		<p class="qwp-fsp__message">
		<?php
		if ( $settings['icon'] ) :
			?>
			<svg class="qwp-fsp__icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 6h11v11H3zM14 10h4l3 4v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg><?php endif; ?>
		<span><?php echo esc_html( $quixwp_item['message'] ); ?></span></p>
		<?php if ( null !== $quixwp_item['progress'] ) : ?>
		<div class="qwp-fsp__track" role="progressbar" aria-label="<?php esc_attr_e( 'Progress toward the free shipping spending minimum', 'quixwp-free-shipping-progress' ); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( round( $quixwp_item['progress'], 2 ) ); ?>" aria-valuetext="<?php echo esc_attr( $quixwp_item['message'] ); ?>"><span class="qwp-fsp__fill" style="width:<?php echo esc_attr( round( $quixwp_item['progress'], 2 ) ); ?>%"></span></div>
		<?php endif; ?>
	</div>
	<?php endforeach; ?>
<?php endif; ?>
</div>
