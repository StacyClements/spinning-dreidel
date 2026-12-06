<?php
/**
 * Remove the plugin's single option on uninstall.
 *
 * @package SpinningDreidel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'spdr_settings' );
