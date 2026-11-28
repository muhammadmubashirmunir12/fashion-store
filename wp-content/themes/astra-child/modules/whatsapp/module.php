<?php
/**
 * WhatsApp module entry point.
 *
 * Owner: whatsapp
 * Path: modules/whatsapp/
 * Register hooks at gj_module_hook_priority( 'whatsapp' ).
 *
 * WhatsApp order links live in wp-content/plugins/fs-checkout/.
 * Leave this file as a no-op so the shop does not render a second button.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register WhatsApp hooks.
 */
function gj_whatsapp_register() {
	// Intentionally empty. WhatsApp links live in wp-content/plugins/fs-checkout/.
}

gj_whatsapp_register();
