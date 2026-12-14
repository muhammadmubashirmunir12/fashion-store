<?php
/**
 * Sends requests to module templates without shared template files.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register template hooks.
 */
function gj_register_template_router() {
	add_filter( 'template_include', 'gj_template_include', 20 );
	add_filter( 'woocommerce_locate_template', 'gj_locate_woocommerce_template', 20, 3 );
}

/**
 * Use the storefront front page when that module has published one.
 *
 * The WooCommerce shop homepage is left untouched.
 *
 * @param string $template Current template path.
 * @return string
 */
function gj_template_include( $template ) {
	if ( ! function_exists( 'is_front_page' ) || ! is_front_page() ) {
		return $template;
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return $template;
	}

	$front = gj_module_path( 'storefront' ) . '/templates/front-page.php';
	if ( '' !== gj_module_path( 'storefront' ) && gj_file_is_readable( $front ) ) {
		return $front;
	}

	return $template;
}

/**
 * Module allowed to replace a WooCommerce template, or an empty string.
 *
 * @param string $template_name Template path relative to the WooCommerce templates directory.
 * @return string
 */
function gj_wc_template_owner( $template_name ) {
	$template_name = (string) $template_name;

	$checkout = array( 'cart/', 'checkout/' );
	foreach ( $checkout as $prefix ) {
		if ( 0 === strpos( $template_name, $prefix ) ) {
			return 'checkout';
		}
	}

	$storefront = array(
		'archive-product.php',
		'content-product.php',
		'content-single-product.php',
		'single-product.php',
		'single-product/',
		'taxonomy-product-cat.php',
		'taxonomy-product-tag.php',
	);
	foreach ( $storefront as $prefix ) {
		if ( 0 === strpos( $template_name, $prefix ) ) {
			return 'storefront';
		}
	}

	return '';
}

/**
 * Locate an owned WooCommerce override inside that module.
 *
 * @param string $template      Template already located by WooCommerce.
 * @param string $template_name Relative template name.
 * @param string $template_path Unused WooCommerce template path argument.
 * @return string
 */
function gj_locate_woocommerce_template( $template, $template_name, $template_path = '' ) {
	unset( $template_path );

	$template_name = (string) $template_name;
	if ( '' === $template_name || false !== strpos( $template_name, '..' ) || false !== strpos( $template_name, '\\' ) ) {
		return $template;
	}

	$owner = gj_wc_template_owner( $template_name );
	if ( '' === $owner ) {
		return $template;
	}

	$base = gj_module_path( $owner );
	if ( '' === $base ) {
		return $template;
	}

	$candidate = $base . '/woocommerce/' . $template_name;
	if ( gj_file_is_readable( $candidate ) ) {
		return $candidate;
	}

	return $template;
}
