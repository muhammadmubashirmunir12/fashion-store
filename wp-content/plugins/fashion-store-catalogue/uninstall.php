<?php
/**
 * Removes plugin flags only.
 *
 * Categories, attributes, currency, and products stay in WooCommerce.
 * Deleting those here would remove the live catalogue with the plugin.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'fs_catalogue_version' );
delete_option( 'fs_catalogue_install_log' );
delete_option( 'fs_catalogue_show_filters' );
delete_option( 'fs_catalogue_settings_applied' );
delete_option( 'fs_catalogue_previous_store_settings' );
delete_option( 'fs_catalogue_flush_rewrite' );
delete_option( 'fs_catalogue_track_recently_viewed' );
delete_option( 'fs_catalogue_default_garment_guide' );
delete_option( 'fs_catalogue_default_ring_guide' );
delete_option( 'fs_catalogue_default_bangle_guide' );
delete_transient( 'fs_catalogue_needs_woocommerce' );
delete_transient( 'fs_catalogue_admin_notice' );
