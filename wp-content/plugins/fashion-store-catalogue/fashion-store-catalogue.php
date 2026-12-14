<?php
/**
 * Plugin Name: Fashion Store Catalogue
 * Description: Native WooCommerce catalogue for garments and jewellery. Creates categories, size, colour, material, and occasion attributes, Pakistani rupee settings, stock defaults, and shop filters. Adds owner-written specifications, swatches, and discovery tools. It does not publish products.
 * Version: 1.2.0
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

define( 'FS_CATALOGUE_VERSION', '1.2.0' );
define( 'FS_CATALOGUE_FILE', __FILE__ );
define( 'FS_CATALOGUE_DIR', plugin_dir_path( __FILE__ ) );

require_once FS_CATALOGUE_DIR . 'includes/helpers.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-installer.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-admin.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-storefront.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-sorting.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-swatches.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-facts.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-wishlist.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-recent.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-preview.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-badges.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-merchandising.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-blocks.php';
require_once FS_CATALOGUE_DIR . 'includes/class-fs-catalogue-search.php';

/**
 * Starts catalogue features after WooCommerce has loaded.
 */
/**
 * Theme feature switches. Without the theme, the catalogue control stays available.
 *
 * @param string $key Feature key.
 * @return bool
 */
function fs_catalogue_feature_enabled( $key ) {
	if ( ! function_exists( 'gj_config' ) ) {
		return true;
	}
	return 'yes' === (string) gj_config( 'features.' . $key, 'no' );
}

function fs_catalogue_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'fs_catalogue_woocommerce_missing_notice' );
		return;
	}

	FS_Catalogue_Admin::init();
	FS_Catalogue_Storefront::init();
	FS_Catalogue_Sorting::init();
	FS_Catalogue_Swatches::init();
	FS_Catalogue_Facts::init();
	FS_Catalogue_Wishlist::init();
	FS_Catalogue_Recent::init();
	FS_Catalogue_Preview::init();
	FS_Catalogue_Badges::init();
	FS_Catalogue_Merchandising::init();
	FS_Catalogue_Blocks::init();
	FS_Catalogue_Search::init();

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
