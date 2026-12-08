<?php
/**
 * Plugin Name: Fashion Store Operations
 * Description: Owner settings for public business facts, homepage promotion text, native WooCommerce reports and coupons, shipment tracking, and optional consent-gated marketing tags. It does not add a payment gateway or a second analytics dashboard.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Fashion Store Operations
 * License: GPL-2.0-or-later
 * Text Domain: fs-operations
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FS_OPERATIONS_FILE', __FILE__ );
define( 'FS_OPERATIONS_DIR', plugin_dir_path( __FILE__ ) );
define( 'FS_OPERATIONS_URL', plugin_dir_url( __FILE__ ) );
define( 'FS_OPERATIONS_VERSION', '1.0.0' );

require_once FS_OPERATIONS_DIR . 'includes/functions-pure.php';
require_once FS_OPERATIONS_DIR . 'includes/class-fs-operations-plugin.php';
require_once FS_OPERATIONS_DIR . 'includes/class-fs-operations-admin.php';
require_once FS_OPERATIONS_DIR . 'includes/class-fs-operations-seo.php';
require_once FS_OPERATIONS_DIR . 'includes/class-fs-operations-consent.php';
require_once FS_OPERATIONS_DIR . 'includes/class-fs-operations-tracking.php';
require_once FS_OPERATIONS_DIR . 'includes/class-fs-operations-print.php';

add_filter( 'gj_config', array( 'FS_Operations_Plugin', 'filter_config' ) );
add_action( 'plugins_loaded', array( 'FS_Operations_Plugin', 'boot' ) );
