<?php
/**
 * Storefront settings stored as theme mods.
 *
 * Announcement copy and WhatsApp support placement are merchant-editable
 * in the Customizer. They are not brand keys in inc/config.php.
 * The WhatsApp number still comes from Fashion Store Checkout.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkbox values become "1" or "0".
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_storefront_sanitize_flag( $value ) {
	if ( true === $value || 1 === $value || '1' === (string) $value || 'on' === (string) $value ) {
		return '1';
	}

	return '0';
}

/**
 * Single-line announcement text.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_storefront_sanitize_line( $value ) {
	if ( function_exists( 'gj_text' ) ) {
		return gj_text( $value );
	}

	$value = trim( wp_strip_all_tags( (string) $value ) );
	$value = preg_replace( '/\s+/', ' ', $value );

	return is_string( $value ) ? $value : '';
}

/**
 * WhatsApp support placement.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_storefront_sanitize_placement( $value ) {
	$value   = sanitize_key( (string) $value );
	$allowed = array( 'off', 'header', 'footer', 'corner' );

	if ( in_array( $value, $allowed, true ) ) {
		return $value;
	}

	return 'footer';
}

/**
 * Whether the announcement bar is switched on.
 *
 * @return bool
 */
function gj_storefront_announce_enabled() {
	if ( ! function_exists( 'get_theme_mod' ) ) {
		return true;
	}

	return '1' === gj_storefront_sanitize_flag( get_theme_mod( 'gj_storefront_announce_enabled', '1' ) );
}

/**
 * Announcement sentence. A Customizer line wins; otherwise the tagline is used.
 *
 * @param array<string, mixed> $public Public config.
 * @return string
 */
function gj_storefront_announce_text( $public ) {
	if ( function_exists( 'gj_storefront_homepage_copy' ) ) {
		$copy = gj_storefront_homepage_copy();
		if ( isset( $copy['announcement'] ) && '' !== $copy['announcement'] ) {
			return $copy['announcement'];
		}
	}

	$custom = '';
	if ( function_exists( 'get_theme_mod' ) ) {
		$custom = gj_storefront_sanitize_line( get_theme_mod( 'gj_storefront_announce_text', '' ) );
	}

	if ( '' !== $custom ) {
		return $custom;
	}

	return isset( $public['tagline'] ) ? trim( (string) $public['tagline'] ) : '';
}

/**
 * Where the support link is placed. Order buttons stay in Fashion Store Checkout.
 *
 * @return string
 */
function gj_storefront_whatsapp_placement() {
	if ( ! function_exists( 'get_theme_mod' ) ) {
		return 'footer';
	}

	return gj_storefront_sanitize_placement( get_theme_mod( 'gj_storefront_whatsapp_place', 'footer' ) );
}

/**
 * Customizer controls for the announcement bar and WhatsApp support.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function gj_storefront_customize( $wp_customize ) {
	if ( ! is_object( $wp_customize ) || ! method_exists( $wp_customize, 'add_section' ) ) {
		return;
	}

	$wp_customize->add_section(
		'gj_storefront',
		array(
			'title'    => __( 'Storefront', 'garments-jewellery' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'gj_storefront_announce_enabled',
		array(
			'default'           => '1',
			'type'              => 'theme_mod',
			'sanitize_callback' => 'gj_storefront_sanitize_flag',
		)
	);

	$wp_customize->add_control(
		'gj_storefront_announce_enabled',
		array(
			'section' => 'gj_storefront',
			'label'   => __( 'Show announcement bar', 'garments-jewellery' ),
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'gj_storefront_announce_text',
		array(
			'default'           => '',
			'type'              => 'theme_mod',
			'sanitize_callback' => 'gj_storefront_sanitize_line',
		)
	);

	$wp_customize->add_control(
		'gj_storefront_announce_text',
		array(
			'section'     => 'gj_storefront',
			'label'       => __( 'Announcement', 'garments-jewellery' ),
			'description' => __( 'Leave this empty to use the tagline from the theme configuration. The bar stays hidden when both are empty.', 'garments-jewellery' ),
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'gj_storefront_whatsapp_place',
		array(
			'default'           => 'footer',
			'type'              => 'theme_mod',
			'sanitize_callback' => 'gj_storefront_sanitize_placement',
		)
	);

	$wp_customize->add_setting(
		'gj_storefront_hero_image',
		array(
			'default'           => 0,
			'type'              => 'theme_mod',
			'sanitize_callback' => 'absint',
		)
	);

	if ( class_exists( 'WP_Customize_Media_Control' ) ) {
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'gj_storefront_hero_image',
				array(
					'section'     => 'gj_storefront',
					'label'       => __( 'Hero image', 'garments-jewellery' ),
					'description' => __( 'Choose an image from the media library. Leave it empty to use a garments or jewellery category image when the owner has set one.', 'garments-jewellery' ),
					'mime_type'   => 'image',
				)
			)
		);
	}

	$wp_customize->add_control(
		'gj_storefront_whatsapp_place',
		array(
			'section'     => 'gj_storefront',
			'label'       => __( 'WhatsApp support link', 'garments-jewellery' ),
			'description' => __( 'Uses the number saved in Fashion Store Checkout. The link stays hidden until that number exists. Product, cart, and order buttons stay with that plugin.', 'garments-jewellery' ),
			'type'        => 'select',
			'choices'     => array(
				'off'    => __( 'Hidden', 'garments-jewellery' ),
				'header' => __( 'Header', 'garments-jewellery' ),
				'footer' => __( 'Footer', 'garments-jewellery' ),
				'corner' => __( 'Corner button, except cart and checkout', 'garments-jewellery' ),
			),
		)
	);
}
