<?php
/**
 * Plugin Name: Fashion Store Catalogue
 * Description: Native WooCommerce catalogue for garments and jewellery. Creates categories, size, colour, and material attributes, Pakistani rupee settings, stock defaults, and shop filters. It does not publish products.
 * Version: 1.0.0
 * Author: Fashion Store Catalogue
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: fashion-store-catalogue
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FS_CATALOGUE_VERSION', '1.0.0' );
define( 'FS_CATALOGUE_FILE', __FILE__ );
define( 'FS_CATALOGUE_DIR', plugin_dir_path( __FILE__ ) );

require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-installer.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-admin.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-storefront.php';

/**
 * Starts catalogue features after WooCommerce has loaded.
 */
function fs_catalogue_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'fs_catalogue_woocommerce_missing_notice' );
		return;
	}

	FS_Catalogue_Admin::init();
	FS_Catalogue_Storefront::init();

	add_action( 'admin_init', array( 'FS_Catalogue_Installer', 'maybe_install' ) );
	add_action( 'init', array( 'FS_Catalogue_Installer', 'maybe_flush_rewrites' ), 99 );
}
add_action( 'plugins_loaded', 'fs_catalogue_boot' );

/**
 * Tells the administrator to activate WooCommerce first.
 */
function fs_catalogue_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p>' . esc_html__( 'Fashion Store Catalogue needs WooCommerce. Activate WooCommerce, then open WooCommerce > Catalogue.', 'fashion-store-catalogue' ) . '</p></div>';
}

register_activation_hook( __FILE__, array( 'FS_Catalogue_Installer', 'activate' ) );
