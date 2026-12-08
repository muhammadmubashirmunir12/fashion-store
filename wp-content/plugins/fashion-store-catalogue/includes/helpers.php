<?php
/**
 * Pure catalogue helpers. No WordPress calls, so the offline check can load them.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds name sorting without removing WooCommerce catalogue order options.
 *
 * WooCommerce splits a value such as title-desc on the hyphen and already
 * queries title descending. This only adds the dropdown keys.
 *
 * @param array<string,string> $options Existing order options.
 * @return array<string,string>
 */
function fs_catalogue_catalog_orderby_keys( $options ) {
	if ( ! is_array( $options ) ) {
		$options = array();
	}

	if ( ! array_key_exists( 'title', $options ) ) {
		$options['title'] = 'title';
	}
	if ( ! array_key_exists( 'title-desc', $options ) ) {
		$options['title-desc'] = 'title-desc';
	}

	return $options;
}

/**
 * Accepts a hex colour an owner typed. Named colours are rejected.
 *
 * @param string $value Raw colour.
 * @return string
 */
function fs_catalogue_sanitize_swatch_colour( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value ) ) {
		return strtolower( $value );
	}

	return '';
}

/**
 * Stock badge key from public stock fields.
 *
 * Quantity is ignored unless stock is managed. Null means the shop is not
 * showing a low-stock badge for that product.
 *
 * @param bool     $in_stock     Whether WooCommerce considers the product purchasable from stock.
 * @param bool     $on_backorder Whether the product is available only on backorder.
 * @param int|null $quantity     Managed quantity, or null when stock is not managed.
 * @param int      $threshold    Low-stock threshold.
 * @return string backorder|out|low|empty
 */
function fs_catalogue_stock_badge_label_key( $in_stock, $on_backorder, $quantity, $threshold ) {
	if ( ! $in_stock && $on_backorder ) {
		return 'backorder';
	}
	if ( ! $in_stock ) {
		return 'out';
	}
	if ( null !== $quantity && (int) $quantity <= (int) $threshold ) {
		return 'low';
	}

	return '';
}

/**
 * Visible text after tags are removed.
 *
 * @param string $text Owner-entered text.
 * @return string
 */
function fs_catalogue_plain_text( $text ) {
	$plain = trim( html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
	$plain = preg_replace( '/\s+/', ' ', $plain );
	return trim( (string) $plain );
}

/**
 * Uses the product text when the owner filled it in, otherwise the shop default.
 *
 * An empty product value does not invent a measurement or care claim.
 *
 * @param string $primary  Product value.
 * @param string $fallback Shop default, or an empty string when it does not apply.
 * @return string
 */
function fs_catalogue_preferred_owner_text( $primary, $fallback ) {
	if ( '' !== fs_catalogue_plain_text( $primary ) ) {
		return (string) $primary;
	}
	if ( '' !== fs_catalogue_plain_text( $fallback ) ) {
		return (string) $fallback;
	}

	return '';
}

/**
 * Whether a size guide applies to a category branch.
 *
 * @param array<int,string> $slugs Category and ancestor slugs.
 * @param string            $guide garment|ring|bangle.
 * @return bool
 */
function fs_catalogue_guide_applies( $slugs, $guide ) {
	$slugs = is_array( $slugs ) ? $slugs : array();
	if ( 'garment' === $guide ) {
		return in_array( 'garments', $slugs, true );
	}
	if ( 'ring' === $guide ) {
		return in_array( 'rings', $slugs, true );
	}
	if ( 'bangle' === $guide ) {
		return in_array( 'bangles', $slugs, true );
	}

	return false;
}

/**
 * Whether a wishlist record is safe to turn into a link.
 *
 * @param mixed $item Stored record.
 * @return bool
 */
function fs_catalogue_wishlist_item_is_safe( $item ) {
	if ( ! is_array( $item ) ) {
		return false;
	}
	if ( ! isset( $item['id'] ) || ! is_numeric( $item['id'] ) || (int) $item['id'] < 1 ) {
		return false;
	}
	if ( empty( $item['url'] ) || ! is_string( $item['url'] ) ) {
		return false;
	}
	if ( ! preg_match( '#^https?://#i', $item['url'] ) ) {
		return false;
	}
	if ( isset( $item['image'] ) && '' !== (string) $item['image'] && ! preg_match( '#^https?://#i', (string) $item['image'] ) ) {
		return false;
	}

	return true;
}
