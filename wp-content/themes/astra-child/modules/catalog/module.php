<?php
/**
 * Catalog module entry point.
 *
 * Owner: catalog
 * Path: modules/catalog/
 * Register hooks at gj_module_hook_priority( 'catalog' ).
 *
 * The catalogue agent owns wp-content/plugins/fashion-store-catalogue/.
 * Leave this file as a no-op so the shop does not seed a second catalogue.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register catalog hooks.
 */
function gj_catalog_register() {
	// Intentionally empty. Catalogue code lives in wp-content/plugins/fashion-store-catalogue/.
}

gj_catalog_register();
