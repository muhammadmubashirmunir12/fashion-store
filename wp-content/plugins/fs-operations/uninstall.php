<?php
/**
 * Removes the operations option only.
 *
 * Orders, tracking meta, pages, and WooCommerce settings stay.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gj_operations_settings' );
