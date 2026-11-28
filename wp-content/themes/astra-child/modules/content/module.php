<?php
/**
 * Content module entry point.
 *
 * Owner: content
 * Path: modules/content/
 * Register hooks at gj_module_hook_priority( 'content' ).
 *
 * Create the About, Contact, Shipping, Returns, and Privacy pages, plus the
 * footer menu. Read business facts from gj_config(). Keep the work idempotent.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register content hooks.
 */
function gj_content_register() {
	// Content agent: add hooks in this function only.
}

gj_content_register();
