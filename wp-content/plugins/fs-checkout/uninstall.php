<?php
/**
 * Removes plugin options only. Orders, customers, and WooCommerce settings stay.
 *
 * @package FashionStoreCheckout
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('fs_checkout_settings');
delete_option('fs_checkout_pk_zone_id');
delete_option('fs_checkout_needs_setup');
delete_option('fs_checkout_installed');
delete_option('fs_checkout_classic_checkout');
delete_option('fs_checkout_tracking_page_id');
