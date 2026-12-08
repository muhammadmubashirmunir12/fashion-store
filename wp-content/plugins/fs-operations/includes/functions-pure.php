<?php
/**
 * Pure helpers for operations settings, tracking links, and metadata.
 *
 * This file does not read the database and does not call WordPress.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== php_sapi_name() ) {
	exit;
}

/**
 * Homepage promotion keys the storefront may read.
 *
 * @return string[]
 */
function gj_operations_promo_keys() {
	return array(
		'announcement',
		'hero_kicker',
		'hero_text',
		'primary_label',
		'primary_url',
		'secondary_label',
		'secondary_url',
		'featured_intro',
	);
}

/**
 * Merchandising presentation. Lists stay empty until the owner saves them.
 *
 * Category, attribute, and page slugs point at WordPress or WooCommerce records.
 * This structure does not store product IDs or prices.
 *
 * @return array<string, mixed>
 */
function gj_operations_merchandising_defaults() {
	return array(
		'seasonal'   => array(
			'enabled'    => 'no',
			'heading'    => '',
			'intro'      => '',
			'categories' => array(),
		),
		'occasions'  => array(
			'enabled' => 'no',
			'heading' => '',
			'intro'   => '',
			'terms'   => array(),
		),
		'colours'    => array(
			'enabled' => 'no',
			'heading' => '',
			'terms'   => array(),
		),
		'gifts'      => array(
			'enabled'    => 'no',
			'heading'    => '',
			'intro'      => '',
			'collection' => '',
			'bands'      => array(),
		),
		'lookbooks'  => array(
			'enabled' => 'no',
			'pages'   => array(),
		),
	);
}

/**
 * Default option. Marketing tags and business facts stay empty.
 *
 * @return array<string, mixed>
 */
function gj_operations_default_settings() {
	$promo = array();
	foreach ( gj_operations_promo_keys() as $key ) {
		$promo[ $key ] = '';
	}

	return array(
		'brand'      => array(
			'name' => '',
		),
		'business'   => array(
			'legal_name' => '',
			'email'      => '',
			'phone'      => '',
			'address'    => '',
			'city'       => '',
			'country'    => '',
			'hours'      => '',
		),
		'store'      => array(
			'cod_description' => '',
			'shipping_note'   => '',
		),
		'promo'      => $promo,
		'seo'        => array(
			'description'    => '',
			'gsc_token'      => '',
			'share_image_id' => 0,
		),
		'marketing'  => array(
			'approved'      => 'no',
			'ga_enabled'    => 'no',
			'ga_id'         => '',
			'pixel_enabled' => 'no',
			'pixel_id'      => '',
			'consent_text'  => 'Optional marketing tags stay off until you allow them. Rejecting keeps the shop usable.',
		),
		'couriers'      => array(),
		'merchandising' => gj_operations_merchandising_defaults(),
	);
}

/**
 * Capability required for an operations action.
 *
 * Unknown actions stay with the site administrator.
 *
 * @param string $action Action name.
 * @return string
 */
function gj_operations_required_capability( $action ) {
	if ( 'tracking' === $action || 'print' === $action ) {
		return 'edit_shop_orders';
	}

	return 'manage_options';
}

/**
 * Native WordPress and WooCommerce screens. This plugin does not calculate reports.
 *
 * @return array<string, string>
 */
function gj_operations_native_screens() {
	return array(
		'sales'       => 'admin.php?page=wc-admin&path=/analytics/overview',
		'revenue'     => 'admin.php?page=wc-admin&path=/analytics/revenue',
		'inventory'   => 'admin.php?page=wc-admin&path=/analytics/stock',
		'coupons'     => 'edit.php?post_type=shop_coupon',
		'import'      => 'edit.php?post_type=product&page=product_importer',
		'export'      => 'edit.php?post_type=product&page=product_exporter',
		'permalinks'  => 'options-permalink.php',
		'reading'     => 'options-reading.php',
		'discussion'  => 'options-discussion.php',
		'products'    => 'edit.php?post_type=product',
		'attributes'  => 'edit.php?post_type=product&page=product_attributes',
		'categories'  => 'edit-tags.php?taxonomy=product_cat&post_type=product',
		'pages'       => 'edit.php?post_type=page',
		'media'       => 'upload.php',
		'orders'      => 'edit.php?post_type=shop_order',
	);
}

/**
 * Post-name permalinks, or an empty string when the choice is not that one value.
 *
 * @param string $choice Submitted choice.
 * @return string
 */
function gj_operations_permalink_structure( $choice ) {
	if ( 'post-name' === $choice ) {
		return '/%postname%/';
	}

	return '';
}

/**
 * Core sitemap readiness. This does not build a second sitemap.
 *
 * @param bool $search_visible      Whether Settings → Reading allows indexing.
 * @param bool $sitemaps_available  Whether WordPress core sitemaps are loaded.
 * @return array<string, mixed>
 */
function gj_operations_sitemap_readiness( $search_visible, $sitemaps_available ) {
	$reasons = array();
	if ( ! $sitemaps_available ) {
		$reasons[] = 'core-sitemap-missing';
	}
	if ( ! $search_visible ) {
		$reasons[] = 'discouraged';
	}

	return array(
		'ready'   => array() === $reasons,
		'reasons' => $reasons,
		'path'    => '/wp-sitemap.xml',
	);
}

/**
 * String value, or an empty string for arrays and null.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_string( $value ) {
	if ( is_string( $value ) || is_numeric( $value ) ) {
		return (string) $value;
	}

	return '';
}

/**
 * Clip a string to a number of characters.
 *
 * @param string $value Text.
 * @param int    $max   Maximum characters.
 * @return string
 */
function gj_operations_clip( $value, $max ) {
	$max = (int) $max;
	if ( $max < 1 ) {
		return '';
	}
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $value, 0, $max, 'UTF-8' );
	}

	$chars = preg_split( '//u', $value, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! is_array( $chars ) ) {
		return '';
	}

	return implode( '', array_slice( $chars, 0, $max ) );
}

/**
 * Single-line text without tags.
 *
 * @param mixed $value Raw value.
 * @param int   $max   Maximum characters.
 * @return string
 */
function gj_operations_line( $value, $max ) {
	$value = strip_tags( (string) $value );
	$value = str_replace( array( '<', '>' ), '', $value );
	$value = preg_replace( '/[\x00-\x1F\x7F]/u', ' ', $value );
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = preg_replace( '/\s+/u', ' ', $value );
	if ( ! is_string( $value ) ) {
		return '';
	}

	return gj_operations_clip( trim( $value ), $max );
}

/**
 * Public sentence. Web addresses are rejected so notes stay text.
 *
 * @param mixed $value Raw value.
 * @param int   $max   Maximum characters.
 * @return string
 */
function gj_operations_note( $value, $max ) {
	$value = gj_operations_line( $value, $max );
	if ( '' === $value ) {
		return '';
	}
	if ( preg_match( '/https?:|www\.|javascript:/i', $value ) ) {
		return '';
	}

	return $value;
}

/**
 * Short button label.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_label( $value ) {
	return gj_operations_note( $value, 40 );
}

/**
 * Brand or legal name.
 *
 * @param mixed $value Raw value.
 * @param int   $max   Maximum characters.
 * @return string
 */
function gj_operations_name( $value, $max ) {
	return gj_operations_note( $value, $max );
}

/**
 * Email address, excluding placeholder hosts.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_email( $value ) {
	$value = trim( (string) $value );
	if ( strlen( $value ) > 120 || strlen( $value ) < 3 ) {
		return '';
	}
	if ( ! filter_var( $value, FILTER_VALIDATE_EMAIL ) ) {
		return '';
	}

	$host = strrchr( $value, '@' );
	$host = is_string( $host ) ? strtolower( substr( $host, 1 ) ) : '';
	if ( in_array( $host, array( 'example.com', 'example.org', 'example.net', 'localhost' ), true ) ) {
		return '';
	}

	return $value;
}

/**
 * Phone text. Empty is allowed by the caller. A non-empty invalid value returns empty.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_phone( $value ) {
	$value = trim( (string) $value );
	if ( strlen( $value ) > 40 || ! preg_match( '/^[0-9+\-\s()]+$/', $value ) ) {
		return '';
	}

	$digits = preg_replace( '/\D+/', '', $value );
	if ( ! is_string( $digits ) ) {
		return '';
	}
	$length = strlen( $digits );
	if ( $length < 7 || $length > 15 ) {
		return '';
	}

	$compact = preg_replace( '/\s+/', ' ', $value );
	return is_string( $compact ) ? trim( $compact ) : '';
}

/**
 * Street address. Digits are allowed. Web addresses are not.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_address( $value ) {
	$value = gj_operations_line( $value, 240 );
	if ( '' === $value || preg_match( '/https?:|www\.|javascript:/i', $value ) ) {
		return '';
	}

	return $value;
}

/**
 * City or country name.
 *
 * @param mixed $value Raw value.
 * @param int   $max   Maximum characters.
 * @return string
 */
function gj_operations_place( $value, $max ) {
	$value = gj_operations_line( $value, $max );
	if ( '' === $value || preg_match( '/[0-9]|https?:|www\./i', $value ) ) {
		return '';
	}
	if ( ! preg_match( "/^[\\p{L} .'-]+$/u", $value ) ) {
		return '';
	}

	return $value;
}

/**
 * Opening hours.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_hours( $value ) {
	return gj_operations_note( $value, 160 );
}

/**
 * http or https URL without embedded credentials.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_http_url( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || strlen( $value ) > 300 ) {
		return '';
	}
	if ( ! filter_var( $value, FILTER_VALIDATE_URL ) ) {
		return '';
	}

	$parts = parse_url( $value );
	if ( ! is_array( $parts ) ) {
		return '';
	}

	$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
	if ( 'http' !== $scheme && 'https' !== $scheme ) {
		return '';
	}
	if ( ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || empty( $parts['host'] ) ) {
		return '';
	}

	return $value;
}

/**
 * Absolute http(s) URL or a same-site path.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_link( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value || strlen( $value ) > 300 ) {
		return '';
	}
	if ( preg_match( '#^https?://#i', $value ) ) {
		return gj_operations_http_url( $value );
	}
	if ( preg_match( '#^/[A-Za-z0-9/_.%-]*$#', $value ) && false === strpos( $value, '..' ) ) {
		return $value;
	}

	return '';
}

/**
 * Yes or no. Anything else is no.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_yes_no( $value ) {
	return ( 'yes' === $value ) ? 'yes' : 'no';
}

/**
 * Google Analytics 4 or Google tag measurement ID.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_ga_id( $value ) {
	$value = strtoupper( trim( (string) $value ) );
	if ( preg_match( '/^(G|GT)-[A-Z0-9]{4,20}$/', $value ) ) {
		return $value;
	}

	return '';
}

/**
 * Meta pixel ID.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_pixel_id( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^[0-9]{8,20}$/', $value ) ) {
		return $value;
	}

	return '';
}

/**
 * Google Search Console verification token.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_gsc_token( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^[A-Za-z0-9_-]{20,80}$/', $value ) ) {
		return $value;
	}

	return '';
}

/**
 * Attachment ID range. The caller checks that the attachment is an image.
 *
 * @param mixed $value Raw value.
 * @return int
 */
function gj_operations_attachment_id( $value ) {
	$id = (int) $value;
	if ( $id < 1 || $id > 99999999 ) {
		return 0;
	}

	return $id;
}

/**
 * Courier display name.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_courier_name( $value ) {
	$value = gj_operations_line( $value, 60 );
	if ( '' === $value || preg_match( '/https?:|www\.|javascript:/i', $value ) ) {
		return '';
	}
	if ( ! preg_match( "/^[\\p{L}0-9 .&'-]+$/u", $value ) ) {
		return '';
	}

	return $value;
}

/**
 * HTTPS tracking template with one {tracking} placeholder.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_tracking_template( $value ) {
	$template = trim( (string) $value );
	if ( strlen( $template ) > 300 || 1 !== substr_count( $template, '{tracking}' ) ) {
		return '';
	}
	if ( 0 !== strpos( $template, 'https://' ) ) {
		return '';
	}

	$without = str_replace( '{tracking}', '', $template );
	if ( false !== strpos( $without, '{' ) || false !== strpos( $without, '}' ) ) {
		return '';
	}
	if ( false !== strpos( $template, ' ' ) || false !== strpos( $template, '\\' ) ) {
		return '';
	}

	$probe = str_replace( '{tracking}', 'TRACKINGTEST', $template );
	if ( ! filter_var( $probe, FILTER_VALIDATE_URL ) ) {
		return '';
	}

	$parts = parse_url( $probe );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) ) {
		return '';
	}

	$host = strtolower( (string) $parts['host'] );
	if ( 'localhost' === $host || false === strpos( $host, '.' ) || ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
		return '';
	}

	return $template;
}

/**
 * Tracking number. Letters, digits, and single hyphens.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_tracking_number( $value ) {
	$value = trim( (string) $value );
	if ( ! preg_match( '/^[A-Za-z0-9-]{4,40}$/', $value ) || false !== strpos( $value, '--' ) ) {
		return '';
	}

	return $value;
}

/**
 * Build a tracking URL from a saved template and a tracking number.
 *
 * @param mixed $template Saved template.
 * @param mixed $number   Tracking number.
 * @return string
 */
function gj_operations_tracking_url( $template, $number ) {
	$template = gj_operations_tracking_template( $template );
	$number   = gj_operations_tracking_number( $number );
	if ( '' === $template || '' === $number ) {
		return '';
	}

	$url = str_replace( '{tracking}', rawurlencode( $number ), $template );
	if ( '' === gj_operations_http_url( $url ) || 0 !== strpos( $url, 'https://' ) ) {
		return '';
	}

	return $url;
}

/**
 * Normalize courier and tracking input against the saved courier list.
 *
 * @param mixed                $courier_name Submitted courier.
 * @param mixed                $number       Submitted tracking number.
 * @param array<int, mixed>    $couriers     Saved couriers.
 * @return array<string, mixed>
 */
function gj_operations_prepare_order_tracking( $courier_name, $number, $couriers ) {
	$rejected    = array();
	$raw_name    = trim( (string) $courier_name );
	$raw_number  = trim( (string) $number );
	$clean_number = gj_operations_tracking_number( $number );
	if ( '' !== $raw_number && '' === $clean_number ) {
		$rejected[] = 'tracking';
	}

	$known    = '';
	$template = '';
	$wanted   = gj_operations_courier_name( $courier_name );
	if ( '' !== $raw_name && '' === $wanted ) {
		$rejected[] = 'courier';
	}
	if ( '' !== $wanted && is_array( $couriers ) ) {
		foreach ( $couriers as $courier ) {
			if ( ! is_array( $courier ) || empty( $courier['name'] ) ) {
				continue;
			}
			if ( 0 === strcasecmp( (string) $courier['name'], $wanted ) ) {
				$known    = (string) $courier['name'];
				$template = isset( $courier['template'] ) ? (string) $courier['template'] : '';
				break;
			}
		}
		if ( '' === $known ) {
			$rejected[] = 'courier';
		}
	}

	if ( '' === $clean_number ) {
		return array(
			'courier'  => '',
			'tracking' => '',
			'url'      => '',
			'rejected' => $rejected,
		);
	}

	$url             = '';
	$stored_courier  = '';
	if ( '' !== $known ) {
		$url = gj_operations_tracking_url( $template, $clean_number );
		if ( '' === $url ) {
			$rejected[] = 'tracking-link';
		} else {
			$stored_courier = $known;
		}
	}

	return array(
		'courier'  => $stored_courier,
		'tracking' => $clean_number,
		'url'      => $url,
		'rejected' => $rejected,
	);
}

/**
 * Record a rejection key once.
 *
 * @param string[] $rejected Keys.
 * @param string   $key      Key.
 * @return void
 */
function gj_operations_reject( &$rejected, $key ) {
	if ( ! in_array( $key, $rejected, true ) ) {
		$rejected[] = $key;
	}
}

/**
 * Read a flat form field or a nested stored field.
 *
 * @param array<string, mixed> $input Form or stored option.
 * @param string               $flat  Flat key.
 * @param string               $group Nested group.
 * @param string               $key   Nested key.
 * @return mixed|null
 */
function gj_operations_input_value( $input, $flat, $group, $key ) {
	if ( array_key_exists( $flat, $input ) ) {
		return $input[ $flat ];
	}
	if ( isset( $input[ $group ] ) && is_array( $input[ $group ] ) && array_key_exists( $key, $input[ $group ] ) ) {
		return $input[ $group ][ $key ];
	}

	return null;
}

/**
 * Keep a cleaned value and record invalid non-empty input.
 *
 * @param mixed    $raw      Submitted value.
 * @param string   $clean    Cleaned value.
 * @param string   $key      Rejection key.
 * @param string[] $rejected Rejection keys.
 * @return string
 */
function gj_operations_keep( $raw, $clean, $key, &$rejected ) {
	if ( null !== $raw && '' !== trim( (string) $raw ) && '' === $clean ) {
		gj_operations_reject( $rejected, $key );
	}

	return $clean;
}

/**
 * WordPress slug. Empty when the value cannot be a slug.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_slug( $value ) {
	$value = strtolower( trim( gj_operations_string( $value ) ) );
	if ( '' === $value || strlen( $value ) > 200 ) {
		return '';
	}
	$value = preg_replace( '/[^a-z0-9_-]+/', '-', $value );
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value = trim( $value, '-' );
	if ( ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,79}$/', $value ) ) {
		return '';
	}
	if ( false !== strpos( $value, '--' ) || false !== strpos( $value, '__' ) ) {
		return '';
	}

	return $value;
}

/**
 * Page slug. A number-only slug is a product ID and is not stored.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_page_slug( $value ) {
	$slug = gj_operations_slug( $value );
	if ( '' === $slug || preg_match( '/^[0-9]+$/', $slug ) ) {
		return '';
	}

	return $slug;
}

/**
 * Whole-rupee bound. Blank stays blank. Zero and other text are invalid.
 *
 * @param mixed $value Raw value.
 * @return string|null Empty string, digits, or null when invalid.
 */
function gj_operations_price_bound( $value ) {
	$value = trim( gj_operations_string( $value ) );
	if ( '' === $value ) {
		return '';
	}
	if ( ! preg_match( '/^[1-9][0-9]{0,8}$/', $value ) ) {
		return null;
	}

	return $value;
}

/**
 * Unique slugs from a textarea or a stored list.
 *
 * @param mixed    $value    Raw list.
 * @param int      $max      Maximum slugs.
 * @param string[] $rejected Rejection keys.
 * @param string   $key      Rejection prefix.
 * @param bool     $pages    Use page slugs when true.
 * @return string[]
 */
function gj_operations_collect_slugs( $value, $max, &$rejected, $key, $pages ) {
	$rows = array();
	if ( is_string( $value ) ) {
		$split = preg_split( '/[\s,]+/', $value );
		$rows  = is_array( $split ) ? $split : array();
	} elseif ( is_array( $value ) ) {
		$rows = $value;
	} elseif ( '' !== trim( gj_operations_string( $value ) ) ) {
		gj_operations_reject( $rejected, $key );
		return array();
	}

	$slugs    = array();
	$seen     = array();
	$overflow = false;
	$max      = (int) $max;
	foreach ( $rows as $row ) {
		$raw = trim( gj_operations_string( $row ) );
		if ( '' === $raw ) {
			continue;
		}
		if ( count( $slugs ) >= $max ) {
			$overflow = true;
			break;
		}
		$slug = $pages ? gj_operations_page_slug( $raw ) : gj_operations_slug( $raw );
		if ( '' === $slug ) {
			gj_operations_reject( $rejected, $key );
			continue;
		}
		if ( isset( $seen[ $slug ] ) ) {
			gj_operations_reject( $rejected, $key . '.duplicate' );
			continue;
		}
		$seen[ $slug ] = true;
		$slugs[]       = $slug;
	}
	if ( $overflow ) {
		gj_operations_reject( $rejected, $key . '.limit' );
	}

	return $slugs;
}

/**
 * One merchandising sentence.
 *
 * @param array<string, mixed> $group    Section input.
 * @param string               $field    Field name.
 * @param int                  $max      Maximum characters.
 * @param string               $key      Rejection key.
 * @param string[]             $rejected Rejection keys.
 * @return string
 */
function gj_operations_merchandising_line( $group, $field, $max, $key, &$rejected ) {
	$raw = ( is_array( $group ) && array_key_exists( $field, $group ) ) ? $group[ $field ] : null;

	return gj_operations_keep( $raw, gj_operations_note( null === $raw ? '' : $raw, $max ), $key, $rejected );
}

/**
 * Gift price bands. A row with no minimum and no maximum is not a band.
 *
 * @param mixed    $rows     Submitted rows.
 * @param string[] $rejected Rejection keys.
 * @return array<int, array<string, string>>
 */
function gj_operations_sanitize_gift_bands( $rows, &$rejected ) {
	if ( ! is_array( $rows ) ) {
		if ( '' !== trim( gj_operations_string( $rows ) ) ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.bands' );
		}
		return array();
	}

	$bands    = array();
	$overflow = false;
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.bands' );
			continue;
		}
		$label_raw      = isset( $row['label'] ) ? $row['label'] : '';
		$min_raw        = isset( $row['min'] ) ? $row['min'] : '';
		$max_raw        = isset( $row['max'] ) ? $row['max'] : '';
		$collection_raw = isset( $row['collection'] ) ? $row['collection'] : '';
		if ( '' === trim( gj_operations_string( $label_raw ) ) && '' === trim( gj_operations_string( $min_raw ) ) && '' === trim( gj_operations_string( $max_raw ) ) && '' === trim( gj_operations_string( $collection_raw ) ) ) {
			continue;
		}
		if ( count( $bands ) >= 4 ) {
			$overflow = true;
			break;
		}

		$label = gj_operations_label( $label_raw );
		if ( '' !== trim( gj_operations_string( $label_raw ) ) && '' === $label ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.bands' );
		}
		$min = gj_operations_price_bound( $min_raw );
		$max = gj_operations_price_bound( $max_raw );
		if ( null === $min || null === $max ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.bands' );
			continue;
		}
		$collection = gj_operations_slug( $collection_raw );
		if ( '' !== trim( gj_operations_string( $collection_raw ) ) && '' === $collection ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.collection' );
		}
		if ( '' === $min && '' === $max ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.bands.price' );
			continue;
		}
		if ( '' !== $min && '' !== $max && (int) $min > (int) $max ) {
			gj_operations_reject( $rejected, 'merchandising.gifts.bands.order' );
			continue;
		}
		$bands[] = array(
			'label'      => $label,
			'min'        => $min,
			'max'        => $max,
			'collection' => $collection,
		);
	}
	if ( $overflow ) {
		gj_operations_reject( $rejected, 'merchandising.gifts.bands.limit' );
	}

	return $bands;
}

/**
 * Sanitize merchandising presentation. Product membership stays in WooCommerce.
 *
 * @param mixed    $input    Form fields or a stored option.
 * @param string[] $rejected Rejection keys.
 * @return array<string, mixed>
 */
function gj_operations_sanitize_merchandising( $input, &$rejected ) {
	$settings = gj_operations_merchandising_defaults();
	$source   = ( is_array( $input ) && isset( $input['merchandising'] ) && is_array( $input['merchandising'] ) ) ? $input['merchandising'] : array();
	$seasonal = ( isset( $source['seasonal'] ) && is_array( $source['seasonal'] ) ) ? $source['seasonal'] : array();
	$occasions = ( isset( $source['occasions'] ) && is_array( $source['occasions'] ) ) ? $source['occasions'] : array();
	$colours  = ( isset( $source['colours'] ) && is_array( $source['colours'] ) ) ? $source['colours'] : array();
	$gifts    = ( isset( $source['gifts'] ) && is_array( $source['gifts'] ) ) ? $source['gifts'] : array();
	$lookbooks = ( isset( $source['lookbooks'] ) && is_array( $source['lookbooks'] ) ) ? $source['lookbooks'] : array();

	$settings['seasonal']['enabled']    = gj_operations_yes_no( isset( $seasonal['enabled'] ) ? $seasonal['enabled'] : 'no' );
	$settings['seasonal']['heading']    = gj_operations_merchandising_line( $seasonal, 'heading', 80, 'merchandising.seasonal.heading', $rejected );
	$settings['seasonal']['intro']      = gj_operations_merchandising_line( $seasonal, 'intro', 240, 'merchandising.seasonal.intro', $rejected );
	$settings['seasonal']['categories'] = gj_operations_collect_slugs( isset( $seasonal['categories'] ) ? $seasonal['categories'] : array(), 6, $rejected, 'merchandising.seasonal.categories', false );

	$settings['occasions']['enabled'] = gj_operations_yes_no( isset( $occasions['enabled'] ) ? $occasions['enabled'] : 'no' );
	$settings['occasions']['heading'] = gj_operations_merchandising_line( $occasions, 'heading', 80, 'merchandising.occasions.heading', $rejected );
	$settings['occasions']['intro']   = gj_operations_merchandising_line( $occasions, 'intro', 240, 'merchandising.occasions.intro', $rejected );
	$settings['occasions']['terms']   = gj_operations_collect_slugs( isset( $occasions['terms'] ) ? $occasions['terms'] : array(), 12, $rejected, 'merchandising.occasions.terms', false );

	$settings['colours']['enabled'] = gj_operations_yes_no( isset( $colours['enabled'] ) ? $colours['enabled'] : 'no' );
	$settings['colours']['heading'] = gj_operations_merchandising_line( $colours, 'heading', 80, 'merchandising.colours.heading', $rejected );
	$settings['colours']['terms']   = gj_operations_collect_slugs( isset( $colours['terms'] ) ? $colours['terms'] : array(), 12, $rejected, 'merchandising.colours.terms', false );

	$collection_raw = isset( $gifts['collection'] ) ? $gifts['collection'] : null;
	$collection     = gj_operations_slug( null === $collection_raw ? '' : $collection_raw );
	if ( null !== $collection_raw && '' !== trim( gj_operations_string( $collection_raw ) ) && '' === $collection ) {
		gj_operations_reject( $rejected, 'merchandising.gifts.collection' );
	}
	$settings['gifts']['enabled']    = gj_operations_yes_no( isset( $gifts['enabled'] ) ? $gifts['enabled'] : 'no' );
	$settings['gifts']['heading']    = gj_operations_merchandising_line( $gifts, 'heading', 80, 'merchandising.gifts.heading', $rejected );
	$settings['gifts']['intro']      = gj_operations_merchandising_line( $gifts, 'intro', 240, 'merchandising.gifts.intro', $rejected );
	$settings['gifts']['collection'] = $collection;
	$settings['gifts']['bands']      = gj_operations_sanitize_gift_bands( isset( $gifts['bands'] ) ? $gifts['bands'] : array(), $rejected );

	$settings['lookbooks']['enabled'] = gj_operations_yes_no( isset( $lookbooks['enabled'] ) ? $lookbooks['enabled'] : 'no' );
	$settings['lookbooks']['pages']   = gj_operations_collect_slugs( isset( $lookbooks['pages'] ) ? $lookbooks['pages'] : array(), 6, $rejected, 'merchandising.lookbooks.pages', true );

	return $settings;
}

/**
 * Whether a saved section has a WooCommerce or WordPress target.
 *
 * @param string               $key     Section key.
 * @param array<string, mixed> $section Saved section.
 * @return bool
 */
function gj_operations_merchandising_section_has_targets( $key, $section ) {
	if ( ! is_array( $section ) ) {
		return false;
	}
	if ( 'seasonal' === $key ) {
		return isset( $section['categories'] ) && is_array( $section['categories'] ) && array() !== $section['categories'];
	}
	if ( 'occasions' === $key || 'colours' === $key ) {
		return isset( $section['terms'] ) && is_array( $section['terms'] ) && array() !== $section['terms'];
	}
	if ( 'lookbooks' === $key ) {
		return isset( $section['pages'] ) && is_array( $section['pages'] ) && array() !== $section['pages'];
	}
	if ( 'gifts' === $key ) {
		$collection = isset( $section['collection'] ) ? (string) $section['collection'] : '';
		$bands      = ( isset( $section['bands'] ) && is_array( $section['bands'] ) ) ? $section['bands'] : array();
		return '' !== $collection || array() !== $bands;
	}

	return false;
}

/**
 * Public merchandising. Disabled sections and empty targets stay hidden.
 *
 * @param array<string, mixed> $settings Sanitized settings.
 * @return array<string, mixed>
 */
function gj_operations_public_merchandising( $settings ) {
	$public = gj_operations_merchandising_defaults();
	if ( ! is_array( $settings ) || ! isset( $settings['merchandising'] ) || ! is_array( $settings['merchandising'] ) ) {
		return $public;
	}

	foreach ( $public as $key => $section ) {
		if ( ! isset( $settings['merchandising'][ $key ] ) || ! is_array( $settings['merchandising'][ $key ] ) ) {
			continue;
		}
		$saved = $settings['merchandising'][ $key ];
		if ( 'yes' !== ( isset( $saved['enabled'] ) ? $saved['enabled'] : 'no' ) ) {
			continue;
		}
		if ( ! gj_operations_merchandising_section_has_targets( $key, $saved ) ) {
			continue;
		}
		$public[ $key ] = $saved;
	}

	return $public;
}

/**
 * Replace caller merchandising defaults with the owner presentation.
 *
 * Empty owner sections clear a hardcoded list passed in by the caller.
 *
 * @param mixed                $defaults Caller defaults.
 * @param array<string, mixed> $settings Sanitized settings.
 * @return array<string, mixed>
 */
function gj_operations_apply_merchandising( $defaults, $settings ) {
	$public = gj_operations_public_merchandising( $settings );
	if ( ! is_array( $defaults ) ) {
		$defaults = array();
	}
	foreach ( $public as $key => $section ) {
		$defaults[ $key ] = $section;
	}

	return $defaults;
}

/**
 * Sanitize the operations option.
 *
 * @param mixed $input Form fields or a stored option.
 * @return array{settings: array<string, mixed>, rejected: string[]}
 */
function gj_operations_sanitize_settings( $input ) {
	$defaults = gj_operations_default_settings();
	$rejected = array();
	if ( ! is_array( $input ) ) {
		$input = array();
	}

	$brand = gj_operations_keep(
		gj_operations_input_value( $input, 'brand_name', 'brand', 'name' ),
		gj_operations_name( gj_operations_string( gj_operations_input_value( $input, 'brand_name', 'brand', 'name' ) ), 80 ),
		'brand.name',
		$rejected
	);

	$business = $defaults['business'];
	$map      = array(
		'legal_name' => array( 'legal_name', 'name', 160 ),
		'email'      => array( 'email', 'email', 0 ),
		'phone'      => array( 'phone', 'phone', 0 ),
		'address'    => array( 'address', 'address', 0 ),
		'city'       => array( 'city', 'place', 80 ),
		'country'    => array( 'country', 'place', 80 ),
		'hours'      => array( 'hours', 'hours', 0 ),
	);
	foreach ( $map as $key => $spec ) {
		$raw = gj_operations_input_value( $input, $key, 'business', $key );
		if ( 'email' === $spec[1] ) {
			$clean = gj_operations_email( null === $raw ? '' : $raw );
		} elseif ( 'phone' === $spec[1] ) {
			$clean = gj_operations_phone( null === $raw ? '' : $raw );
		} elseif ( 'address' === $spec[1] ) {
			$clean = gj_operations_address( null === $raw ? '' : $raw );
		} elseif ( 'place' === $spec[1] ) {
			$clean = gj_operations_place( null === $raw ? '' : $raw, $spec[2] );
		} elseif ( 'hours' === $spec[1] ) {
			$clean = gj_operations_hours( null === $raw ? '' : $raw );
		} else {
			$clean = gj_operations_name( null === $raw ? '' : $raw, $spec[2] );
		}
		$business[ $key ] = gj_operations_keep( $raw, $clean, 'business.' . $key, $rejected );
	}

	$store = array(
		'cod_description' => gj_operations_keep(
			gj_operations_input_value( $input, 'cod_description', 'store', 'cod_description' ),
			gj_operations_note( gj_operations_string( gj_operations_input_value( $input, 'cod_description', 'store', 'cod_description' ) ), 240 ),
			'store.cod_description',
			$rejected
		),
		'shipping_note'   => gj_operations_keep(
			gj_operations_input_value( $input, 'shipping_note', 'store', 'shipping_note' ),
			gj_operations_note( gj_operations_string( gj_operations_input_value( $input, 'shipping_note', 'store', 'shipping_note' ) ), 240 ),
			'store.shipping_note',
			$rejected
		),
	);

	$promo = $defaults['promo'];
	foreach ( gj_operations_promo_keys() as $key ) {
		$raw = gj_operations_input_value( $input, $key, 'promo', $key );
		if ( false !== strpos( $key, 'url' ) ) {
			$clean = gj_operations_link( null === $raw ? '' : $raw );
		} elseif ( false !== strpos( $key, 'label' ) ) {
			$clean = gj_operations_label( null === $raw ? '' : $raw );
		} elseif ( 'announcement' === $key || 'hero_kicker' === $key ) {
			$clean = gj_operations_note( null === $raw ? '' : $raw, 180 );
		} else {
			$clean = gj_operations_note( null === $raw ? '' : $raw, 240 );
		}
		$promo[ $key ] = gj_operations_keep( $raw, $clean, 'promo.' . $key, $rejected );
	}

	$description_raw = gj_operations_input_value( $input, 'seo_description', 'seo', 'description' );
	$gsc_raw         = gj_operations_input_value( $input, 'gsc_token', 'seo', 'gsc_token' );
	$image           = gj_operations_input_value( $input, 'share_image_id', 'seo', 'share_image_id' );
	$seo             = array(
		'description'    => gj_operations_keep( $description_raw, gj_operations_meta_description_text( null === $description_raw ? '' : $description_raw ), 'seo.description', $rejected ),
		'gsc_token'      => gj_operations_keep( $gsc_raw, gj_operations_gsc_token( null === $gsc_raw ? '' : $gsc_raw ), 'seo.gsc_token', $rejected ),
		'share_image_id' => gj_operations_attachment_id( null === $image ? 0 : $image ),
	);
	if ( null !== $image && '' !== trim( (string) $image ) && 0 === $seo['share_image_id'] && '0' !== trim( (string) $image ) ) {
		gj_operations_reject( $rejected, 'seo.share_image_id' );
	}

	$consent_raw = gj_operations_input_value( $input, 'consent_text', 'marketing', 'consent_text' );
	$consent     = gj_operations_note( null === $consent_raw ? '' : $consent_raw, 300 );
	if ( '' === $consent ) {
		if ( null !== $consent_raw && '' !== trim( (string) $consent_raw ) ) {
			gj_operations_reject( $rejected, 'marketing.consent_text' );
		}
		$consent = $defaults['marketing']['consent_text'];
	}

	$ga_raw    = gj_operations_input_value( $input, 'ga_id', 'marketing', 'ga_id' );
	$pixel_raw = gj_operations_input_value( $input, 'pixel_id', 'marketing', 'pixel_id' );
	$marketing = array(
		'approved'      => gj_operations_yes_no( gj_operations_input_value( $input, 'marketing_approved', 'marketing', 'approved' ) ),
		'ga_enabled'    => gj_operations_yes_no( gj_operations_input_value( $input, 'ga_enabled', 'marketing', 'ga_enabled' ) ),
		'ga_id'         => gj_operations_keep( $ga_raw, gj_operations_ga_id( null === $ga_raw ? '' : $ga_raw ), 'marketing.ga_id', $rejected ),
		'pixel_enabled' => gj_operations_yes_no( gj_operations_input_value( $input, 'pixel_enabled', 'marketing', 'pixel_enabled' ) ),
		'pixel_id'      => gj_operations_keep( $pixel_raw, gj_operations_pixel_id( null === $pixel_raw ? '' : $pixel_raw ), 'marketing.pixel_id', $rejected ),
		'consent_text'  => $consent,
	);

	$couriers = array();
	$seen     = array();
	$rows     = ( isset( $input['couriers'] ) && is_array( $input['couriers'] ) ) ? $input['couriers'] : array();
	foreach ( $rows as $row ) {
		if ( count( $couriers ) >= 8 ) {
			gj_operations_reject( $rejected, 'couriers.limit' );
			break;
		}
		if ( ! is_array( $row ) ) {
			gj_operations_reject( $rejected, 'couriers' );
			continue;
		}
		$name_raw     = isset( $row['name'] ) ? $row['name'] : '';
		$template_raw = isset( $row['template'] ) ? $row['template'] : '';
		if ( '' === trim( (string) $name_raw ) && '' === trim( (string) $template_raw ) ) {
			continue;
		}
		$name     = gj_operations_courier_name( $name_raw );
		$template = gj_operations_tracking_template( $template_raw );
		if ( '' === $name || '' === $template ) {
			gj_operations_reject( $rejected, 'couriers' );
			continue;
		}
		$lookup = strtolower( $name );
		if ( isset( $seen[ $lookup ] ) ) {
			gj_operations_reject( $rejected, 'couriers.duplicate' );
			continue;
		}
		$seen[ $lookup ] = true;
		$couriers[]      = array(
			'name'     => $name,
			'template' => $template,
		);
	}

	return array(
		'settings' => array(
			'brand'         => array( 'name' => $brand ),
			'business'      => $business,
			'store'         => $store,
			'promo'         => $promo,
			'seo'           => $seo,
			'marketing'     => $marketing,
			'couriers'      => $couriers,
			'merchandising' => gj_operations_sanitize_merchandising( $input, $rejected ),
		),
		'rejected' => $rejected,
	);
}

/**
 * Copy a non-empty string into the theme configuration array.
 *
 * @param array<string, mixed> $raw   Theme configuration.
 * @param string               $group Group.
 * @param string               $key   Key.
 * @param mixed                $value Value.
 * @return void
 */
function gj_operations_set_config_value( &$raw, $group, $key, $value ) {
	if ( ! is_string( $value ) || '' === $value ) {
		return;
	}
	if ( ! isset( $raw[ $group ] ) || ! is_array( $raw[ $group ] ) ) {
		$raw[ $group ] = array();
	}
	$raw[ $group ][ $key ] = $value;
}

/**
 * Overlay owner settings onto theme configuration.
 *
 * Does not call gj_config(). Currency, the payment gateway, and the WhatsApp
 * number are left untouched. Empty owner fields do not erase theme text.
 *
 * @param mixed                $raw      Value passed to the gj_config filter.
 * @param array<string, mixed> $settings Sanitized settings.
 * @return array<string, mixed>
 */
function gj_operations_merge_config( $raw, $settings ) {
	if ( ! is_array( $raw ) ) {
		$raw = array();
	}
	if ( ! isset( $settings['brand'] ) || ! is_array( $settings['brand'] ) ) {
		$settings['brand'] = array();
	}
	if ( ! isset( $settings['business'] ) || ! is_array( $settings['business'] ) ) {
		$settings['business'] = array();
	}
	if ( ! isset( $settings['store'] ) || ! is_array( $settings['store'] ) ) {
		$settings['store'] = array();
	}
	if ( ! isset( $settings['promo'] ) || ! is_array( $settings['promo'] ) ) {
		$settings['promo'] = array();
	}
	if ( ! isset( $settings['seo'] ) || ! is_array( $settings['seo'] ) ) {
		$settings['seo'] = array();
	}

	gj_operations_set_config_value( $raw, 'brand', 'name', isset( $settings['brand']['name'] ) ? $settings['brand']['name'] : '' );
	gj_operations_set_config_value( $raw, 'brand', 'tagline', isset( $settings['promo']['announcement'] ) ? $settings['promo']['announcement'] : '' );

	foreach ( array( 'legal_name', 'email', 'phone', 'address', 'city', 'country', 'hours' ) as $key ) {
		gj_operations_set_config_value( $raw, 'business', $key, isset( $settings['business'][ $key ] ) ? $settings['business'][ $key ] : '' );
	}
	gj_operations_set_config_value( $raw, 'store', 'cod_description', isset( $settings['store']['cod_description'] ) ? $settings['store']['cod_description'] : '' );
	gj_operations_set_config_value( $raw, 'store', 'shipping_note', isset( $settings['store']['shipping_note'] ) ? $settings['store']['shipping_note'] : '' );

	if ( ! isset( $raw['promo'] ) || ! is_array( $raw['promo'] ) ) {
		$raw['promo'] = array();
	}
	foreach ( gj_operations_promo_keys() as $key ) {
		if ( isset( $settings['promo'][ $key ] ) && is_string( $settings['promo'][ $key ] ) && '' !== $settings['promo'][ $key ] ) {
			$raw['promo'][ $key ] = $settings['promo'][ $key ];
		}
	}

	gj_operations_set_config_value( $raw, 'features', 'seo_description', isset( $settings['seo']['description'] ) ? $settings['seo']['description'] : '' );

	return $raw;
}

/**
 * Fill empty homepage promotion keys. Non-empty saved values replace defaults.
 *
 * @param mixed                $defaults Storefront defaults.
 * @param array<string, mixed> $promo    Saved promotion.
 * @return array<string, string>
 */
function gj_operations_apply_homepage( $defaults, $promo ) {
	if ( ! is_array( $defaults ) ) {
		$defaults = array();
	}
	if ( ! is_array( $promo ) ) {
		return $defaults;
	}

	foreach ( gj_operations_promo_keys() as $key ) {
		if ( empty( $promo[ $key ] ) || ! is_string( $promo[ $key ] ) ) {
			continue;
		}
		if ( false !== strpos( $key, 'url' ) ) {
			$url = gj_operations_link( $promo[ $key ] );
			if ( '' !== $url ) {
				$defaults[ $key ] = $url;
			}
			continue;
		}
		if ( false !== strpos( $key, 'label' ) ) {
			$label = gj_operations_label( $promo[ $key ] );
			if ( '' !== $label ) {
				$defaults[ $key ] = $label;
			}
			continue;
		}
		$text = gj_operations_note( $promo[ $key ], 240 );
		if ( '' !== $text ) {
			$defaults[ $key ] = $text;
		}
	}

	return $defaults;
}

/**
 * Visitor consent cookie. Only two values are accepted.
 *
 * @param mixed $raw Cookie value.
 * @return string
 */
function gj_operations_consent_value( $raw ) {
	if ( 'granted' === $raw || 'denied' === $raw ) {
		return $raw;
	}

	return '';
}

/**
 * Whether approved marketing tags are configured.
 *
 * @param array<string, mixed> $settings Sanitized settings.
 * @return bool
 */
function gj_operations_marketing_configured( $settings ) {
	if ( ! isset( $settings['marketing'] ) || ! is_array( $settings['marketing'] ) ) {
		return false;
	}
	if ( 'yes' !== $settings['marketing']['approved'] ) {
		return false;
	}

	$ga = ( 'yes' === $settings['marketing']['ga_enabled'] && '' !== $settings['marketing']['ga_id'] );
	$pixel = ( 'yes' === $settings['marketing']['pixel_enabled'] && '' !== $settings['marketing']['pixel_id'] );

	return $ga || $pixel;
}

/**
 * Marketing tags that may be printed. Approval and consent are both required.
 *
 * @param array<string, mixed> $settings Sanitized settings.
 * @param string               $consent  granted, denied, or empty.
 * @return array<int, array<string, string>>
 */
function gj_operations_marketing_tags( $settings, $consent ) {
	if ( 'granted' !== $consent || ! gj_operations_marketing_configured( $settings ) ) {
		return array();
	}

	$tags = array();
	if ( 'yes' === $settings['marketing']['ga_enabled'] ) {
		$id = gj_operations_ga_id( $settings['marketing']['ga_id'] );
		if ( '' !== $id ) {
			$tags[] = array(
				'provider' => 'google-analytics',
				'id'       => $id,
			);
		}
	}
	if ( 'yes' === $settings['marketing']['pixel_enabled'] ) {
		$id = gj_operations_pixel_id( $settings['marketing']['pixel_id'] );
		if ( '' !== $id ) {
			$tags[] = array(
				'provider' => 'facebook-pixel',
				'id'       => $id,
			);
		}
	}

	return $tags;
}

/**
 * Whether this plugin should print social metadata and site schema.
 *
 * @param bool $seo_plugin_active Another SEO plugin is already printing metadata.
 * @param bool $skipped           The gj_operations_skip_social_meta filter requested a skip.
 * @return bool
 */
function gj_operations_should_print_site_meta( $seo_plugin_active, $skipped ) {
	return ! $seo_plugin_active && ! $skipped;
}

/**
 * Read one dot path from a configuration array.
 *
 * @param array<string, mixed> $config Configuration.
 * @param string               $path   Dot path.
 * @return string
 */
function gj_operations_config_value( $config, $path ) {
	$value = $config;
	foreach ( explode( '.', $path ) as $segment ) {
		if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) || ! is_scalar( $value[ $segment ] ) ) {
			return '';
		}
		$value = $value[ $segment ];
	}

	return (string) $value;
}

/**
 * Facts for Organization and WebSite schema.
 *
 * @param array<string, mixed>|null $config        Effective configuration, or null.
 * @param string                    $home_url      Store home URL.
 * @param string                    $fallback_name Site title used when no business name is stored.
 * @return array<string, string>
 */
function gj_operations_schema_facts( $config, $home_url, $fallback_name ) {
	$name    = '';
	$email   = '';
	$phone   = '';
	$address = '';
	$city    = '';
	$country = '';

	if ( is_array( $config ) ) {
		$name = gj_operations_name( gj_operations_config_value( $config, 'business.legal_name' ), 160 );
		if ( '' === $name ) {
			$name = gj_operations_name( gj_operations_config_value( $config, 'brand.name' ), 80 );
		}
		$email   = gj_operations_config_value( $config, 'business.email' );
		$phone   = gj_operations_config_value( $config, 'business.phone' );
		$address = gj_operations_config_value( $config, 'business.address' );
		$city    = gj_operations_config_value( $config, 'business.city' );
		$country = gj_operations_config_value( $config, 'business.country' );
	}
	if ( '' === $name ) {
		$name = gj_operations_name( $fallback_name, 80 );
	}

	return array(
		'name'    => $name,
		'url'     => gj_operations_http_url( $home_url ),
		'email'   => gj_operations_email( $email ),
		'phone'   => gj_operations_phone( $phone ),
		'address' => gj_operations_address( $address ),
		'city'    => gj_operations_place( $city, 80 ),
		'country' => gj_operations_place( $country, 80 ),
	);
}

/**
 * Organization and WebSite schema for the front page. Product schema is not included.
 *
 * @param bool                 $is_front_page Front page request.
 * @param array<string, mixed> $facts         Facts from gj_operations_schema_facts().
 * @return array<string, mixed>
 */
function gj_operations_schema_graph( $is_front_page, $facts ) {
	if ( ! $is_front_page || ! is_array( $facts ) ) {
		return array();
	}

	$name = isset( $facts['name'] ) ? gj_operations_line( $facts['name'], 160 ) : '';
	$url  = isset( $facts['url'] ) ? gj_operations_http_url( $facts['url'] ) : '';
	if ( '' === $name || '' === $url ) {
		return array();
	}

	$organization = array(
		'@type' => 'Organization',
		'name'  => $name,
		'url'   => $url,
	);
	if ( ! empty( $facts['email'] ) ) {
		$email = gj_operations_email( $facts['email'] );
		if ( '' !== $email ) {
			$organization['email'] = $email;
		}
	}
	if ( ! empty( $facts['phone'] ) ) {
		$phone = gj_operations_phone( $facts['phone'] );
		if ( '' !== $phone ) {
			$organization['telephone'] = $phone;
		}
	}

	$street  = isset( $facts['address'] ) ? gj_operations_address( $facts['address'] ) : '';
	$city    = isset( $facts['city'] ) ? gj_operations_place( $facts['city'], 80 ) : '';
	$country = isset( $facts['country'] ) ? gj_operations_place( $facts['country'], 80 ) : '';
	if ( '' !== $street || '' !== $city || '' !== $country ) {
		$postal = array( '@type' => 'PostalAddress' );
		if ( '' !== $street ) {
			$postal['streetAddress'] = $street;
		}
		if ( '' !== $city ) {
			$postal['addressLocality'] = $city;
		}
		if ( '' !== $country ) {
			$postal['addressCountry'] = $country;
		}
		$organization['address'] = $postal;
	}

	$separator = ( false === strpos( $url, '?' ) ) ? '?' : '&';
	$website   = array(
		'@type'           => 'WebSite',
		'name'            => $name,
		'url'             => $url,
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => $url . $separator . 's={search_term_string}',
			'query-input' => 'required name=search_term_string',
		),
	);

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => array( $organization, $website ),
	);
}

/**
 * JSON-LD safe to place in a script tag.
 *
 * @param array<string, mixed> $graph Schema graph.
 * @return string
 */
function gj_operations_json_ld_script( $graph ) {
	if ( array() === $graph ) {
		return '';
	}

	$json = json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( ! is_string( $json ) || '' === $json ) {
		return '';
	}
	if ( false !== stripos( $json, '</script' ) || false !== strpos( $json, '<' ) ) {
		return '';
	}

	return $json;
}

/**
 * Owner meta description. Web addresses are rejected. Blank stays blank.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function gj_operations_meta_description_text( $value ) {
	return gj_operations_note( $value, 160 );
}

/**
 * Owner text wins. The theme value is used only when the owner left the field blank.
 *
 * @param mixed $settings_value Saved operations description.
 * @param mixed $config_value   Theme feature value.
 * @return string
 */
function gj_operations_resolve_seo_description( $settings_value, $config_value ) {
	$saved = gj_operations_meta_description_text( $settings_value );
	if ( '' !== $saved ) {
		return $saved;
	}

	return gj_operations_meta_description_text( $config_value );
}

/**
 * One description element, or none. A blocked request prints nothing.
 *
 * @param mixed $text    Description text.
 * @param bool  $blocked Another SEO plugin, or a skip request, already owns metadata.
 * @return array<int, array<string, string>>
 */
function gj_operations_description_meta( $text, $blocked ) {
	if ( $blocked ) {
		return array();
	}
	$text = gj_operations_meta_description_text( $text );
	if ( '' === $text ) {
		return array();
	}

	return array(
		array(
			'attribute' => 'name',
			'name'      => 'description',
			'content'   => $text,
		),
	);
}

/**
 * Keep a single description element and drop repeated social descriptions.
 *
 * @param mixed $tags Metadata tags.
 * @return array<int, array<string, string>>
 */
function gj_operations_single_description_meta( $tags ) {
	if ( ! is_array( $tags ) ) {
		return array();
	}

	$seen  = false;
	$clean = array();
	foreach ( $tags as $tag ) {
		if ( ! is_array( $tag ) || ! isset( $tag['name'] ) ) {
			continue;
		}
		$name = (string) $tag['name'];
		if ( 'og:description' === $name || 'twitter:description' === $name ) {
			continue;
		}
		if ( 'description' === $name ) {
			if ( $seen ) {
				continue;
			}
			$seen = true;
		}
		$clean[] = $tag;
	}

	return $clean;
}

/**
 * Open Graph, Twitter, and description tags. No product structured data.
 *
 * @param array<string, mixed> $context title, description, url, image, type.
 * @return array<int, array<string, string>>
 */
function gj_operations_social_tags( $context ) {
	if ( ! is_array( $context ) ) {
		return array();
	}

	$title       = gj_operations_line( isset( $context['title'] ) ? $context['title'] : '', 120 );
	$description = gj_operations_line( isset( $context['description'] ) ? $context['description'] : '', 200 );
	$url         = gj_operations_http_url( isset( $context['url'] ) ? $context['url'] : '' );
	$image       = gj_operations_http_url( isset( $context['image'] ) ? $context['image'] : '' );
	$type        = isset( $context['type'] ) ? (string) $context['type'] : 'website';
	if ( ! in_array( $type, array( 'website', 'article', 'product' ), true ) ) {
		$type = 'website';
	}
	if ( '' === $title || '' === $url ) {
		return array();
	}

	$tags = array(
		array(
			'attribute' => 'property',
			'name'      => 'og:title',
			'content'   => $title,
		),
		array(
			'attribute' => 'property',
			'name'      => 'og:url',
			'content'   => $url,
		),
		array(
			'attribute' => 'property',
			'name'      => 'og:type',
			'content'   => $type,
		),
		array(
			'attribute' => 'name',
			'name'      => 'twitter:title',
			'content'   => $title,
		),
		array(
			'attribute' => 'name',
			'name'      => 'twitter:card',
			'content'   => ( '' !== $image ) ? 'summary_large_image' : 'summary',
		),
	);
	if ( '' !== $description ) {
		$tags[] = array(
			'attribute' => 'name',
			'name'      => 'description',
			'content'   => $description,
		);
		$tags[] = array(
			'attribute' => 'property',
			'name'      => 'og:description',
			'content'   => $description,
		);
		$tags[] = array(
			'attribute' => 'name',
			'name'      => 'twitter:description',
			'content'   => $description,
		);
	}
	if ( '' !== $image ) {
		$tags[] = array(
			'attribute' => 'property',
			'name'      => 'og:image',
			'content'   => $image,
		);
		$tags[] = array(
			'attribute' => 'name',
			'name'      => 'twitter:image',
			'content'   => $image,
		);
	}

	return $tags;
}

/**
 * Escape a metadata attribute without WordPress loaded.
 *
 * @param string $value Attribute value.
 * @return string
 */
function gj_operations_meta_attribute( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
