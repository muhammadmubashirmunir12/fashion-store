<?php
/**
 * Child theme stylesheet and design tokens.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register asset hooks.
 */
function gj_register_assets() {
	add_action( 'wp_enqueue_scripts', 'gj_enqueue_assets', 15 );
}

/**
 * Enqueue the child stylesheet after Astra and attach tokens from config.
 */
function gj_enqueue_assets() {
	wp_enqueue_style(
		'gj-child',
		get_stylesheet_uri(),
		array( 'astra-theme-css' ),
		gj_theme_style_version()
	);

	$inline = gj_design_token_css();
	if ( '' !== $inline ) {
		wp_add_inline_style( 'gj-child', $inline );
	}
}

/**
 * Stylesheet version that changes when the palette file changes.
 *
 * @return string
 */
function gj_theme_style_version() {
	$latest = 0;
	$files  = array(
		GJ_THEME_DIR . '/style.css',
		GJ_THEME_DIR . '/inc/config.php',
	);

	foreach ( $files as $file ) {
		if ( ! gj_file_is_readable( $file ) ) {
			continue;
		}
		$mtime = filemtime( $file );
		if ( false !== $mtime && $mtime > $latest ) {
			$latest = $mtime;
		}
	}

	if ( 0 === $latest ) {
		return GJ_THEME_VERSION;
	}

	return GJ_THEME_VERSION . '.' . $latest;
}

/**
 * CSS custom properties for the configured palette.
 *
 * @return string
 */
function gj_design_token_css() {
	$map = array(
		'primary'         => '--gj-color-primary',
		'accent'          => '--gj-color-accent',
		'accent_contrast' => '--gj-color-accent-contrast',
		'background'      => '--gj-color-background',
		'surface'         => '--gj-color-surface',
		'text'            => '--gj-color-text',
		'muted'           => '--gj-color-muted',
		'line'            => '--gj-color-line',
	);

	$declarations = array();
	foreach ( $map as $key => $variable ) {
		$color = gj_sanitize_css_color( (string) gj_config( 'colors.' . $key, '' ) );
		if ( '' === $color ) {
			continue;
		}
		$declarations[] = $variable . ':' . $color;
	}

	if ( array() === $declarations ) {
		return '';
	}

	return ':root{' . implode( ';', $declarations ) . ';}';
}
