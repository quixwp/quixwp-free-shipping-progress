<?php
/**
 * Shared HTML renderer.
 *
 * @package QuixWP\FreeShippingProgress
 */

namespace QuixWP\FreeShippingProgress\Frontend;

use QuixWP\FreeShippingProgress\Core\Settings;
use QuixWP\FreeShippingProgress\Shipping\Progress;
defined( 'ABSPATH' ) || exit;

/** Shared accessible template for every placement. */
final class Renderer {
	/**
	 * Render a component, retaining a hidden wrapper for later live updates.
	 *
	 * @param bool $manual Whether placement is intentional/manual.
	 * @return string HTML.
	 */
	public static function render( $manual = true ) {
		$manual   = (bool) $manual;
		$data     = ( new Progress() )->calculate();
		$settings = Settings::get();
		$template = locate_template( 'quixwp/free-shipping-progress/progress.php' );
		if ( ! $template ) {
			$template = QWP_FSP_PATH . 'templates/progress.php';
		}
		ob_start();
		include $template;
		return ob_get_clean();
	}
	/**
	 * Return validated CSS variables.
	 *
	 * @return string Inline CSS.
	 */
	public static function style() {
		$s = Settings::get();
		return sprintf( '--qwp-fsp-color:%s;--qwp-fsp-track:%s;--qwp-fsp-text:%s;--qwp-fsp-height:%dpx;--qwp-fsp-radius:%dpx;', sanitize_hex_color( $s['color'] ), sanitize_hex_color( $s['track'] ), sanitize_hex_color( $s['text'] ), absint( $s['height'] ), absint( $s['radius'] ) );
	}
}
