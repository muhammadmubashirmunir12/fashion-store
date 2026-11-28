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

require_once GJ_THEME_DIR . '/modules/storefront/includes/render.php';

/**
 * Register storefront hooks.
 */
function gj_storefront_register() {
	$priority = gj_module_hook_priority( 'storefront' );

	add_action( 'wp_enqueue_scripts', 'gj_storefront_enqueue_assets', $priority );
	add_action( 'wp', 'gj_storefront_prepare_chrome', $priority );
	add_filter( 'body_class', 'gj_storefront_body_class', $priority );
	add_filter( 'woocommerce_post_class', 'gj_storefront_product_class', $priority );
	add_filter( 'woocommerce_product_loop_start', 'gj_storefront_loop_start', $priority );
}

/**
 * Storefront stylesheet and mobile navigation.
 */
function gj_storefront_enqueue_assets() {
	$style = gj_module_path( 'storefront' ) . '/assets/style.css';
	if ( is_readable( $style ) ) {
		wp_enqueue_style(
			'gj-storefront',
			gj_module_uri( 'storefront' ) . '/assets/style.css',
			array( 'gj-child' ),
			gj_asset_version( $style )
		);
	}

	$script = gj_module_path( 'storefront' ) . '/assets/navigation.js';
	if ( is_readable( $script ) ) {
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
	remove_action( 'astra_header', 'astra_header_markup' );
	remove_action( 'astra_footer', 'astra_footer_markup' );
	add_action( 'astra_header', 'gj_storefront_render_header' );
	add_action( 'astra_footer', 'gj_storefront_render_footer' );
}

/**
 * Let the homepage run outside Astra's content width.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function gj_storefront_body_class( $classes ) {
	if ( function_exists( 'is_front_page' ) && is_front_page() && ( ! function_exists( 'is_shop' ) || ! is_shop() ) ) {
		$classes[] = 'gj-front';
	}

	return $classes;
}

/**
 * Product-card class. Checkout lines are not restyled.
 *
 * @param string[] $classes Product classes.
 * @return string[]
 */
function gj_storefront_product_class( $classes ) {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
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
