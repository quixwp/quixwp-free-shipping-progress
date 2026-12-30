<?php
/**
 * Remove only this plugin's settings.
 *
 * @package QuixWP\FreeShippingProgress
 */

defined( 'ABSPATH' ) || exit;
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
if ( is_multisite() ) {
	$quixwp_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $quixwp_site_ids as $quixwp_site_id ) {
		switch_to_blog( $quixwp_site_id );
		delete_option( 'qwp_free_shipping_progress' );
		restore_current_blog();
	}
} else {
	delete_option( 'qwp_free_shipping_progress' );
}
