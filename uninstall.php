<?php
/**
 * Cleanup tasks executed when the plugin is uninstalled.
 *
 * @package APG_Withdrawal_For_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_transient( 'apg_withdrawal_plugin' );
wp_clear_scheduled_hook( 'apg_withdrawal_limpia_notas' );

$apg_withdrawal_settings = get_option( 'apg_withdrawal_settings', array() );

if ( '1' !== ( isset( $apg_withdrawal_settings['delete_data_on_uninstall'] ) ? $apg_withdrawal_settings['delete_data_on_uninstall'] : '1' ) ) {
	return;
}

$apg_withdrawal_post_ids = get_posts(
	array(
		'post_type'      => 'apg_withdrawal',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'fields'         => 'ids',
	)
);

foreach ( $apg_withdrawal_post_ids as $apg_withdrawal_post_id ) {
	wp_delete_post( absint( $apg_withdrawal_post_id ), true );
}

delete_option( 'apg_withdrawal_settings' );
delete_option( 'apg_withdrawal_migrated_to_0_5' );
delete_option( 'apg_withdrawal_notas_limpias' );
delete_option( 'apg_withdrawal_notas_cursor' );
delete_option( 'apg_withdrawal_notas_cambiadas' );
