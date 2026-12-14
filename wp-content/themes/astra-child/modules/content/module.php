<?php
/**
 * Content module entry point.
 *
 * Owner: content
 * Path: modules/content/
 * Register hooks at gj_module_hook_priority( 'content' ).
 *
 * Pages are created only when their slug is missing. An existing page is
 * not overwritten. Contact, shipping, returns, and terms stay drafts until
 * the business facts they need are in the theme configuration or, for
 * WhatsApp, in Fashion Store Checkout.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

require_once GJ_THEME_DIR . '/modules/content/includes/rules.php';
require_once GJ_THEME_DIR . '/modules/content/includes/pages.php';
require_once GJ_THEME_DIR . '/modules/content/includes/menus.php';
require_once GJ_THEME_DIR . '/modules/content/includes/collections.php';

/**
 * Register content hooks.
 */
function gj_content_register() {
	$priority = gj_module_hook_priority( 'content' );

	add_action( 'init', 'gj_content_seed', $priority );
	add_action( 'wp_enqueue_scripts', 'gj_content_enqueue_assets', $priority );
	add_filter( 'body_class', 'gj_content_body_class', $priority );
	add_filter( 'post_class', 'gj_content_post_class', $priority );
	add_filter( 'the_content', 'gj_content_present_page', 12 );
	add_filter( 'theme_page_templates', 'gj_content_page_templates' );
	add_filter( 'wp_nav_menu_objects', 'gj_content_filter_nav_objects', $priority );
	add_filter( 'option_woocommerce_terms_page_id', 'gj_content_filter_terms_option' );
	add_filter( 'woocommerce_terms_and_conditions_page_id', 'gj_content_filter_terms_page_id' );
	add_action( 'add_meta_boxes', 'gj_content_collection_box' );
	add_action( 'save_post_page', 'gj_content_save_collection' );
	add_action( 'admin_notices', 'gj_content_draft_notice' );
}

/**
 * Create missing pages and menus.
 */
function gj_content_seed() {
	gj_content_ensure_pages();
	gj_content_ensure_menus();
	gj_content_sync_terms_option();
}

/**
 * Content page stylesheet.
 */
function gj_content_enqueue_assets() {
	$path = gj_module_path( 'content' ) . '/assets/style.css';
	if ( ! gj_file_is_readable( $path ) ) {
		return;
	}

	wp_enqueue_style(
		'gj-content',
		gj_module_uri( 'content' ) . '/assets/style.css',
		array( 'gj-child' ),
		gj_asset_version( $path )
	);
}

/**
 * Mark information pages for the content stylesheet.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function gj_content_body_class( $classes ) {
	if ( ! is_array( $classes ) ) {
		$classes = array();
	}

	if ( gj_content_is_owned_view() ) {
		$classes[] = 'gj-content-view';
	}

	if ( function_exists( 'is_page' ) && is_page() && function_exists( 'get_page_template_slug' ) ) {
		$template = (string) get_page_template_slug();
		if ( false !== strpos( $template, 'lookbook.php' ) ) {
			$classes[] = 'gj-content-view';
			$classes[] = 'gj-lookbook';
		}
		if ( false !== strpos( $template, 'gift.php' ) ) {
			$classes[] = 'gj-content-view';
			$classes[] = 'gj-gift';
		}
	}

	return $classes;
}

/**
 * Mark the page article.
 *
 * @param string[] $classes Post classes.
 * @return string[]
 */
function gj_content_post_class( $classes ) {
	if ( ! is_array( $classes ) ) {
		$classes = array();
	}

	if ( gj_content_is_owned_view() ) {
		$classes[] = 'gj-content-page';
	}

	return $classes;
}

/**
 * Whether the current query is one of this module's pages.
 *
 * @return bool
 */
function gj_content_is_owned_view() {
	if ( ! function_exists( 'is_page' ) || ! is_page() ) {
		return false;
	}

	$slugs = array_keys( gj_content_definitions() );
	return is_page( $slugs );
}

gj_content_register();
