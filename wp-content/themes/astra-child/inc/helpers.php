<?php
/**
 * Shared readers for configuration and public store facts.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Check that a path is a file PHP can open.
 *
 * The Windows access check can report false inside restricted processes even
 * when the file can be opened.
 *
 * @param string $path Local file path.
 * @return bool
 */
function gj_file_is_readable( $path ) {
	if ( ! is_file( $path ) ) {
		return false;
	}
	if ( is_readable( $path ) ) {
		return true;
	}
	if ( 'Windows' !== PHP_OS_FAMILY ) {
		return false;
	}

	$handle = @fopen( $path, 'rb' );
	if ( false === $handle ) {
		return false;
	}

	fclose( $handle );
	return true;
}

/**
 * Read the store configuration.
 *
 * Use a dot path such as "brand.name". Do not call this function from a
 * gj_config filter callback; that filter receives the raw array.
 *
 * @param string|null $path    Dot path. Null returns the full array.
 * @param mixed       $default Value used when the path is missing.
 * @return mixed
 */
function gj_config( $path = null, $default = null ) {
	static $config  = null;
	static $loading = false;

	if ( null === $config ) {
		if ( $loading ) {
			return $default;
		}

		$loading = true;
		$loaded  = require GJ_THEME_DIR . '/inc/config.php';
		$raw     = is_array( $loaded ) ? $loaded : array();
		$filtered = apply_filters( 'gj_config', $raw );
		$config   = is_array( $filtered ) ? $filtered : $raw;
		$loading  = false;
	}

	if ( null === $path || '' === $path ) {
		return $config;
	}

	$value = $config;
	foreach ( explode( '.', (string) $path ) as $segment ) {
		if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
			return $default;
		}
		$value = $value[ $segment ];
	}

	return $value;
}

/**
 * Absolute path to a module directory, or an empty string when the slug is invalid.
 *
 * @param string $slug Module slug.
 * @return string
 */
function gj_module_path( $slug ) {
	$slug = strtolower( (string) $slug );
	if ( 1 !== preg_match( '/^[a-z0-9]+$/', $slug ) ) {
		return '';
	}

	return GJ_THEME_DIR . '/modules/' . $slug;
}

/**
 * Public URI to a module directory, or an empty string when the slug is invalid.
 *
 * @param string $slug Module slug.
 * @return string
 */
function gj_module_uri( $slug ) {
	$slug = strtolower( (string) $slug );
	if ( 1 !== preg_match( '/^[a-z0-9]+$/', $slug ) ) {
		return '';
	}

	return GJ_THEME_URI . '/modules/' . $slug;
}

/**
 * Cache-busting version from a file's modification time.
 *
 * @param string $absolute_file Absolute filesystem path.
 * @return string
 */
function gj_asset_version( $absolute_file ) {
	if ( is_string( $absolute_file ) && gj_file_is_readable( $absolute_file ) ) {
		$mtime = filemtime( $absolute_file );
		if ( false !== $mtime ) {
			return (string) $mtime;
		}
	}

	return GJ_THEME_VERSION;
}

/**
 * Accept a #rgb or #rrggbb colour. Anything else becomes an empty string.
 *
 * @param string $color Raw colour.
 * @return string
 */
function gj_sanitize_css_color( $color ) {
	$color = trim( (string) $color );
	if ( 1 === preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color ) ) {
		return strtolower( $color );
	}

	return '';
}

/**
 * Single-line plain text.
 *
 * @param string $value Raw value.
 * @return string
 */
function gj_text( $value ) {
	$value = trim( strip_tags( (string) $value ) );
	$value = preg_replace( '/\s+/', ' ', $value );
	if ( ! is_string( $value ) ) {
		return '';
	}

	return $value;
}

/**
 * Email address, or an empty string when the value is not an email.
 *
 * @param string $value Raw value.
 * @return string
 */
function gj_email( $value ) {
	$value = trim( (string) $value );
	if ( false === filter_var( $value, FILTER_VALIDATE_EMAIL ) ) {
		return '';
	}

	return $value;
}

/**
 * Phone text limited to digits and common separators.
 *
 * @param string $value Raw value.
 * @return string
 */
function gj_phone( $value ) {
	$value = preg_replace( '/[^0-9+\-\s()]/', '', (string) $value );
	if ( ! is_string( $value ) ) {
		return '';
	}

	return trim( $value );
}

/**
 * Absolute http(s) URL, or an empty string.
 *
 * @param string $value Raw value.
 * @return string
 */
function gj_http_url( $value ) {
	$value = trim( (string) $value );
	if ( function_exists( 'esc_url_raw' ) ) {
		$value = esc_url_raw( $value );
	}

	if ( false === filter_var( $value, FILTER_VALIDATE_URL ) ) {
		return '';
	}

	if ( 0 !== strpos( $value, 'https://' ) && 0 !== strpos( $value, 'http://' ) ) {
		return '';
	}

	return $value;
}

/**
 * Digits from a phone number.
 *
 * @param string $number Raw number.
 * @return string
 */
function gj_whatsapp_digits( $number ) {
	$digits = preg_replace( '/\D+/', '', (string) $number );
	if ( ! is_string( $digits ) ) {
		return '';
	}

	return $digits;
}

/**
 * Build a wa.me URL. An empty number returns an empty string.
 *
 * @param string $number  International number. Formatting is stripped.
 * @param string $message Optional prefilled message.
 * @return string
 */
function gj_build_whatsapp_url( $number, $message = '' ) {
	$digits = gj_whatsapp_digits( $number );
	if ( '' === $digits ) {
		return '';
	}

	$url     = 'https://wa.me/' . $digits;
	$message = (string) $message;
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}

	return $url;
}

/**
 * Business WhatsApp number.
 *
 * Fashion Store Checkout is the only stored number while that plugin is
 * active. inc/config.php is used only when the plugin is not loaded, and
 * that value stays empty until a person supplies it.
 *
 * @return string
 */
function gj_whatsapp_number() {
	if ( class_exists( 'FS_Checkout_Plugin' ) && is_callable( array( 'FS_Checkout_Plugin', 'settings' ) ) ) {
		$settings = FS_Checkout_Plugin::settings();
		if ( is_array( $settings ) && isset( $settings['whatsapp_number'] ) ) {
			return trim( (string) $settings['whatsapp_number'] );
		}

		return '';
	}

	return trim( (string) gj_config( 'whatsapp.number', '' ) );
}

/**
 * Default prefill sentence.
 *
 * The checkout plugin intro wins when the plugin is active so order links
 * and public links do not keep two sentences.
 *
 * @return string
 */
function gj_whatsapp_default_message() {
	if ( class_exists( 'FS_Checkout_Plugin' ) && is_callable( array( 'FS_Checkout_Plugin', 'settings' ) ) ) {
		$settings = FS_Checkout_Plugin::settings();
		if ( is_array( $settings ) && isset( $settings['whatsapp_intro'] ) ) {
			$intro = trim( (string) $settings['whatsapp_intro'] );
			if ( '' !== $intro ) {
				return $intro;
			}
		}
	}

	return (string) gj_config( 'whatsapp.default_message', '' );
}

/**
 * WhatsApp URL from the checkout plugin number.
 *
 * @param string $message Optional message. The configured default is used when this is empty.
 * @return string
 */
function gj_whatsapp_url( $message = '' ) {
	if ( '' === (string) $message ) {
		$message = gj_whatsapp_default_message();
	}

	return gj_build_whatsapp_url( gj_whatsapp_number(), $message );
}

/**
 * Prefill text for a product order. The URL is included only when it is http(s).
 *
 * @param string $product_name Product name.
 * @param string $product_url  Absolute product URL.
 * @return string
 */
function gj_whatsapp_product_message( $product_name, $product_url ) {
	$parts = array(
		gj_text( (string) gj_config( 'whatsapp.product_message', '' ) ),
		gj_text( $product_name ),
		gj_http_url( $product_url ),
	);
	$lines = array();

	foreach ( $parts as $part ) {
		if ( '' !== $part ) {
			$lines[] = $part;
		}
	}

	return implode( "\n", $lines );
}

/**
 * Facts that are safe to print or pass to front-end scripts.
 *
 * @return array<string, mixed>
 */
function gj_public_config() {
	$colors = array();
	foreach ( array( 'primary', 'accent', 'accent_contrast', 'background', 'surface', 'text', 'muted', 'line' ) as $key ) {
		$colors[ $key ] = gj_sanitize_css_color( (string) gj_config( 'colors.' . $key, '' ) );
	}

	return array(
		'brandName' => gj_text( (string) gj_config( 'brand.name', '' ) ),
		'tagline'   => gj_text( (string) gj_config( 'brand.tagline', '' ) ),
		'colors'    => $colors,
		'whatsappUrl' => gj_whatsapp_url(),
		'business'  => array(
			'legalName' => gj_text( (string) gj_config( 'business.legal_name', '' ) ),
			'email'     => gj_email( (string) gj_config( 'business.email', '' ) ),
			'phone'     => gj_phone( (string) gj_config( 'business.phone', '' ) ),
			'address'   => gj_text( (string) gj_config( 'business.address', '' ) ),
			'city'      => gj_text( (string) gj_config( 'business.city', '' ) ),
			'country'   => gj_text( (string) gj_config( 'business.country', '' ) ),
			'hours'     => gj_text( (string) gj_config( 'business.hours', '' ) ),
		),
		'store'     => array(
			'codDescription' => gj_text( (string) gj_config( 'store.cod_description', '' ) ),
			'shippingNote'   => gj_text( (string) gj_config( 'store.shipping_note', '' ) ),
		),
	);
}
