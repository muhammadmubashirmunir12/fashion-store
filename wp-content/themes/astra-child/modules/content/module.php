<?php
/**
 * Content module entry point.
 *
 * Owner: content (Agent B)
 * Path: modules/content/
 * Register hooks at gj_module_hook_priority( 'content' ).
 *
 * Do not publish Contact, Shipping, Returns, or Privacy pages until the
 * business fields in inc/config.php contain facts supplied by the business.
 * Do not invent an address, phone, email, or opening hours.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register content hooks.
 */
function gj_content_register() {
	// Content work waits for confirmed business facts.
}

gj_content_register();
