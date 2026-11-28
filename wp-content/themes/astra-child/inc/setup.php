<?php
/**
 * Theme supports and menu locations.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register setup hooks.
 */
function gj_register_setup() {
	add_action( 'after_setup_theme', 'gj_setup_theme', 11 );
	add_filter( 'body_class', 'gj_body_class' );
}

/**
 * Declare theme supports after Astra has registered its own.
 */
function gj_setup_theme() {
	load_child_theme_textdomain( GJ_TEXT_DOMAIN, GJ_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 80,
		'width'       => 240,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 400,
		'single_image_width'    => 800,
		'product_grid'          => array(
			'default_rows'    => 4,
			'min_rows'        => 1,
			'max_rows'        => 8,
			'default_columns' => 3,
			'min_columns'     => 2,
			'max_columns'     => 4,
		),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary' => __( 'Primary Menu', 'garments-jewellery' ),
		'footer'  => __( 'Footer Menu', 'garments-jewellery' ),
	) );
}

/**
 * Scope module CSS under a stable body class.
 *
 * @param string[] $classes Existing classes.
 * @return string[]
 */
function gj_body_class( $classes ) {
	$classes[] = 'gj-store';
	return $classes;
}
