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
	add_action( 'admin_notices', 'gj_notice_missing_business_facts' );
	add_action( 'send_headers', 'gj_send_security_headers' );
	add_filter( 'the_generator', 'gj_hide_generator' );
}

/**
 * Declare theme supports after Astra has registered its own.
 */
function gj_setup_theme() {
	remove_action( 'wp_head', 'wp_generator' );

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

/**
 * Ask an administrator to fill business facts that are still unknown.
 */
function gj_notice_missing_business_facts() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$paths   = array(
		'business.legal_name',
		'business.email',
		'business.phone',
		'business.address',
		'business.city',
		'business.country',
	);
	$missing = array();

	foreach ( $paths as $path ) {
		$value = gj_config( $path, '' );
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			$missing[] = $path;
		}
	}

	$whatsapp = '';
	if ( '' === gj_whatsapp_number() ) {
		$whatsapp = __( 'The WhatsApp number is saved in Fashion Store Checkout settings.', 'garments-jewellery' );
	}

	if ( array() === $missing && '' === $whatsapp ) {
		return;
	}

	$message = '';
	if ( array() !== $missing ) {
		$message = sprintf(
			/* translators: %s: comma-separated configuration paths. */
			__( 'Garments & Jewellery still needs business facts before launch: %s. Add only facts supplied by the business in inc/config.php.', 'garments-jewellery' ),
			implode( ', ', $missing )
		);
	}
	if ( '' !== $whatsapp ) {
		$message = trim( $message . ' ' . $whatsapp );
	}

	echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
}

/**
 * Small response headers that do not depend on a paid security plugin.
 */
function gj_send_security_headers() {
	if ( headers_sent() ) {
		return;
	}

	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
}

/**
 * Hide the WordPress version tag.
 *
 * @return string
 */
function gj_hide_generator() {
	return '';
}
