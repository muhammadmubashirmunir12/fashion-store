<?php
/**
 * Checkout module entry point.
 *
 * Owner: checkout
 * Path: modules/checkout/
 * Register hooks at gj_module_hook_priority( 'checkout' ).
 *
 * Checkout, Cash on Delivery, shipping, and WhatsApp links live in
 * wp-content/plugins/fs-checkout/. Leave this file as a no-op.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register checkout hooks.
 */
function gj_checkout_register() {
	// Intentionally empty. Checkout code lives in wp-content/plugins/fs-checkout/.
}

gj_checkout_register();
