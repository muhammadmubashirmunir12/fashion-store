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

require_once GJ_THEME_DIR . '/modules/storefront/includes/rules.php';
require_once GJ_THEME_DIR . '/modules/storefront/includes/settings.php';
require_once GJ_THEME_DIR . '/modules/storefront/includes/icons.php';
require_once GJ_THEME_DIR . '/modules/storefront/includes/render.php';
require_once GJ_THEME_DIR . '/modules/storefront/includes/products.php';
require_once GJ_THEME_DIR . '/modules/storefront/includes/presentation.php';
require_once GJ_THEME_DIR . '/modules/storefront/includes/home.php';

/**
 * Register storefront hooks.
 */
function gj_storefront_register() {
	$priority = gj_module_hook_priority( 'storefront' );

	add_action( 'wp_enqueue_scripts', 'gj_storefront_enqueue_assets', $priority );
	add_action( 'wp', 'gj_storefront_prepare_chrome', $priority );
	add_action( 'wp_footer', 'gj_storefront_render_whatsapp_corner', $priority );
	add_action( 'customize_register', 'gj_storefront_customize' );
	add_action( 'init', 'gj_storefront_register_saved_endpoint', $priority );
	add_action( 'wp_loaded', 'gj_storefront_flush_saved_endpoint', $priority );
	add_filter( 'body_class', 'gj_storefront_body_class', $priority );
	add_filter( 'woocommerce_post_class', 'gj_storefront_product_class', $priority );
	add_filter( 'woocommerce_product_loop_start', 'gj_storefront_loop_start', $priority );
	add_filter( 'woocommerce_loop_add_to_cart_args', 'gj_storefront_cart_description_args', $priority );
	add_filter( 'woocommerce_loop_add_to_cart_link', 'gj_storefront_cart_description_html', $priority, 3 );
	add_filter( 'woocommerce_get_query_vars', 'gj_storefront_query_vars', $priority );
	add_filter( 'woocommerce_account_menu_items', 'gj_storefront_account_menu', $priority );
	add_filter( 'woocommerce_add_to_cart_fragments', 'gj_storefront_cart_fragment', $priority );
	add_filter( 'woocommerce_output_related_products_args', 'gj_storefront_related_args', $priority );
	add_filter( 'woocommerce_product_upsells_products_heading', 'gj_storefront_upsell_heading', $priority );
	add_action( 'wp', 'gj_storefront_ensure_linked_product_hooks', $priority );
	add_action( 'woocommerce_before_shop_loop_item_title', 'gj_storefront_demo_label', 6 );
	add_action( 'woocommerce_before_shop_loop', 'gj_storefront_collection_kicker', 4 );
	add_action( 'woocommerce_account_saved_endpoint', 'gj_storefront_render_saved' );
	add_action( 'template_redirect', 'gj_storefront_handle_saved', $priority );
	add_action( 'woocommerce_before_shop_loop_item', 'gj_storefront_card_save', 5 );
	add_action( 'woocommerce_single_product_summary', 'gj_storefront_single_save', 35 );
	add_action( 'woocommerce_single_product_summary', 'gj_storefront_render_guides', 36 );
	add_filter( 'term_description', 'gj_storefront_public_term_description' );
	add_filter( 'woocommerce_taxonomy_archive_description_raw', 'gj_storefront_archive_description' );
}

/**
 * Storefront stylesheet and mobile navigation.
 */
function gj_storefront_enqueue_assets() {
	$style = gj_module_path( 'storefront' ) . '/assets/style.css';
	$deps  = array( 'gj-child' );
	if ( function_exists( 'wp_style_is' ) && wp_style_is( 'woocommerce-general', 'registered' ) ) {
		$deps[] = 'woocommerce-general';
	}

	if ( gj_file_is_readable( $style ) ) {
		wp_enqueue_style(
			'gj-storefront',
			gj_module_uri( 'storefront' ) . '/assets/style.css',
			$deps,
			gj_asset_version( $style )
		);
	}

	$script = gj_module_path( 'storefront' ) . '/assets/navigation.js';
	if ( gj_file_is_readable( $script ) ) {
		wp_enqueue_script(
			'gj-storefront-navigation',
			gj_module_uri( 'storefront' ) . '/assets/navigation.js',
			array(),
			gj_asset_version( $script ),
			true
		);
	}
}

/**
 * Replace Astra header and footer markup. Other callbacks on those hooks stay registered.
 */
function gj_storefront_prepare_chrome() {
	remove_all_actions( 'astra_header' );
	remove_all_actions( 'astra_footer' );
	add_action( 'astra_header', 'gj_storefront_render_header' );
	add_action( 'astra_footer', 'gj_storefront_render_footer' );
}

/**
 * Mark the front page, catalogue, and product views.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function gj_storefront_body_class( $classes ) {
	if ( ! is_array( $classes ) ) {
		$classes = array();
	}

	if ( function_exists( 'is_front_page' ) && is_front_page() && ( ! function_exists( 'is_shop' ) || ! is_shop() ) ) {
		$classes[] = 'gj-front';
	}

	if ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() ) ) {
		$classes[] = 'gj-catalog';
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		$classes[] = 'gj-product';
	}

	if ( function_exists( 'is_tax' ) && ( is_tax( 'pa_occasion' ) || is_tax( 'pa_colour' ) || is_tax( 'pa_color' ) ) ) {
		$classes[] = 'gj-collection';
	}

	return $classes;
}

/**
 * Product-card class on catalogue lists. The product page and checkout are left alone.
 *
 * @param string[] $classes Product classes.
 * @return string[]
 */
function gj_storefront_product_class( $classes ) {
	if ( ! is_array( $classes ) ) {
		$classes = array();
	}

	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return $classes;
	}

	if ( function_exists( 'wc_get_loop_prop' ) && null === wc_get_loop_prop( 'total', null ) ) {
		return $classes;
	}

	$classes[] = 'gj-storefront-card';
	return $classes;
}

/**
 * Mark the WooCommerce product list.
 *
 * @param string $html Loop opening markup.
 * @return string
 */
function gj_storefront_loop_start( $html ) {
	if ( false === strpos( $html, 'gj-storefront-loop' ) ) {
		$updated = preg_replace( '/class=(["\'])/', 'class=$1gj-storefront-loop ', $html, 1 );
		if ( is_string( $updated ) ) {
			$html = $updated;
		}
	}

	return $html;
}

gj_storefront_register();
