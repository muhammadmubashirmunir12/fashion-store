<?php
/**
 * Storefront module entry point.
 *
 * Owner: storefront
 * Path: modules/storefront/
 * Register hooks at gj_module_hook_priority( 'storefront' ).
 *
 * Homepage markup belongs in templates/front-page.php.
 * Register presentation hooks in gj_storefront_register().
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register storefront hooks.
 */
function gj_storefront_register() {
	// Storefront agent: register presentation hooks here.
}

gj_storefront_register();
