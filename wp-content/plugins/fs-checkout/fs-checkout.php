<?php
/**
 * Plugin Name: Fashion Store Checkout
 * Description: Guest and account checkout, cash on delivery, optional bank transfer, Pakistan delivery rates, order tracking, and WhatsApp ordering links for WooCommerce.
 * Version: 1.1.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: fs-checkout
 *
 * @package FashionStoreCheckout
 */

if (! defined('ABSPATH')) {
    exit;
}

define('FS_CHECKOUT_FILE', __FILE__);
define('FS_CHECKOUT_DIR', plugin_dir_path(__FILE__));
define('FS_CHECKOUT_URL', plugin_dir_url(__FILE__));
define('FS_CHECKOUT_VERSION', '1.1.2');

require_once FS_CHECKOUT_DIR . 'includes/functions-pure.php';
require_once FS_CHECKOUT_DIR . 'includes/class-fs-plugin.php';

register_activation_hook(__FILE__, array('FS_Checkout_Plugin', 'activate'));
add_action('plugins_loaded', array('FS_Checkout_Plugin', 'boot'));
