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
 * Whether an image address is a product photograph rather than the WooCommerce placeholder.
 *
 * @param string $url Image address.
 * @return bool
 */
function fs_catalogue_image_url_is_photograph( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return false;
	}

	$path = (string) parse_url( $url, PHP_URL_PATH );
	$file = strtolower( basename( str_replace( '\\', '/', $path ) ) );
	if ( '' === $file || false !== strpos( $file, 'woocommerce-placeholder' ) ) {
		return false;
	}

	return true;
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

/**
 * Splits already-parsed search terms into SKU matches and exclusions.
 *
 * A leading hyphen is WordPress's exclusion prefix. Terms longer than 80
 * characters are dropped so a pasted payload cannot widen the LIKE clause.
 *
 * @param mixed $terms Search terms.
 * @return array{positive:array<int,string>,negative:array<int,string>}
 */
function fs_catalogue_search_terms_for_sku( $terms ) {
	$positive = array();
	$negative = array();
	if ( ! is_array( $terms ) ) {
		return array(
			'positive' => $positive,
			'negative' => $negative,
		);
	}

	foreach ( $terms as $term ) {
		if ( ! is_string( $term ) && ! is_numeric( $term ) ) {
			continue;
		}
		$term = trim( (string) $term );
		if ( '' === $term || strlen( $term ) > 80 ) {
			continue;
		}
		if ( '-' === $term[0] ) {
			$excluded = trim( substr( $term, 1 ) );
			if ( '' !== $excluded && strlen( $excluded ) <= 80 ) {
				$negative[] = $excluded;
			}
			continue;
		}
		$positive[] = $term;
	}

	return array(
		'positive' => array_slice( $positive, 0, 9 ),
		'negative' => array_slice( $negative, 0, 9 ),
	);
}

/**
 * Adds an SKU match beside the existing title, excerpt, and content search.
 *
 * The clause is inserted inside WordPress's search group, before the
 * password condition, so name matches, ordering, and pagination stay in place.
 * An unrecognised search string is returned unchanged.
 *
 * @param string $search  Existing posts_search SQL.
 * @param string $sku_sql Parenthesised-ready SKU condition without the OR.
 * @return string
 */
function fs_catalogue_insert_sku_search_sql( $search, $sku_sql ) {
	$search  = (string) $search;
	$sku_sql = trim( (string) $sku_sql );
	if ( '' === $search || '' === $sku_sql ) {
		return $search;
	}
	if ( false !== strpos( $search, "meta_key = '_sku'" ) ) {
		return $search;
	}

	$marker = ' AND (';
	$start  = strpos( $search, $marker );
	if ( false === $start ) {
		return $search;
	}

	$open = $start + strlen( ' AND ' );
	if ( ! isset( $search[ $open ] ) || '(' !== $search[ $open ] ) {
		return $search;
	}

	$depth  = 0;
	$length = strlen( $search );
	for ( $index = $open; $index < $length; $index++ ) {
		if ( '(' === $search[ $index ] ) {
			++$depth;
		} elseif ( ')' === $search[ $index ] ) {
			--$depth;
			if ( 0 === $depth ) {
				return substr( $search, 0, $index ) . ' OR (' . $sku_sql . ')' . substr( $search, $index );
			}
		}
	}

	return $search;
}

/**
 * Reads an absolute http(s) URL without userinfo or parent-directory segments.
 *
 * @param string $url URL.
 * @return array<string,mixed>|null
 */
function fs_catalogue_parse_http_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || preg_match( '/[\s<>"\'\\\\]/', $url ) ) {
		return null;
	}
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		return null;
	}

	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return null;
	}
	if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return null;
	}

	$scheme = strtolower( (string) $parts['scheme'] );
	if ( 'http' !== $scheme && 'https' !== $scheme ) {
		return null;
	}

	$path = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
	if ( '' === $path ) {
		$path = '/';
	}
	if ( false !== strpos( $path, '..' ) || false !== strpos( $path, '\\' ) ) {
		return null;
	}

	$parts['scheme'] = $scheme;
	$parts['host']   = strtolower( (string) $parts['host'] );
	$parts['port']   = isset( $parts['port'] ) ? (int) $parts['port'] : ( 'https' === $scheme ? 443 : 80 );
	$parts['path']   = $path;

	return $parts;
}

/**
 * Whether an add-to-cart URL stays on the storefront and names one product.
 *
 * @param string $url      Candidate URL.
 * @param string $home_url Storefront home URL.
 * @return bool
 */
function fs_catalogue_add_to_cart_url_is_safe( $url, $home_url ) {
	$candidate = fs_catalogue_parse_http_url( $url );
	$home      = fs_catalogue_parse_http_url( $home_url );
	if ( null === $candidate || null === $home ) {
		return false;
	}
	if ( $candidate['scheme'] !== $home['scheme'] || $candidate['host'] !== $home['host'] || (int) $candidate['port'] !== (int) $home['port'] ) {
		return false;
	}

	$home_path = (string) $home['path'];
	$path      = (string) $candidate['path'];
	if ( '/' !== substr( $home_path, -1 ) ) {
		$home_path .= '/';
	}
	if ( '/' !== substr( $path, -1 ) ) {
		$path .= '/';
	}
	if ( 0 !== strpos( $path, $home_path ) ) {
		return false;
	}

	$query = array();
	if ( ! empty( $candidate['query'] ) ) {
		parse_str( (string) $candidate['query'], $query );
	}
	if ( empty( $query['add-to-cart'] ) || ! is_scalar( $query['add-to-cart'] ) ) {
		return false;
	}

	return 1 === preg_match( '/^[1-9][0-9]*$/', (string) $query['add-to-cart'] );
}

/**
 * Whether a root-relative storefront path can add one product to the cart.
 *
 * Protocol-relative URLs are rejected.
 *
 * @param string $url Root-relative URL.
 * @return bool
 */
function fs_catalogue_root_relative_add_to_cart_url_is_safe( $url ) {
	$url = (string) $url;
	if ( ! preg_match( '#^/(?!/)[^\s\\\\]*$#', $url ) ) {
		return false;
	}

	$parts = parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['query'] ) ) {
		return false;
	}
	$query = array();
	parse_str( (string) $parts['query'], $query );
	if ( empty( $query['add-to-cart'] ) || ! is_scalar( $query['add-to-cart'] ) ) {
		return false;
	}

	return 1 === preg_match( '/^[1-9][0-9]*$/', (string) $query['add-to-cart'] );
}

/**
 * Builds a storefront add-to-cart URL from the public home URL.
 *
 * @param string              $home_url   Storefront home URL.
 * @param int                 $product_id Parent or simple product ID.
 * @param array<string,mixed> $extra      Optional variation id and attribute slugs.
 * @return string Empty when the result would leave the storefront.
 */
function fs_catalogue_build_add_to_cart_url( $home_url, $product_id, $extra = array() ) {
	$product_id = (int) $product_id;
	$home       = fs_catalogue_parse_http_url( $home_url );
	if ( $product_id < 1 || null === $home ) {
		return '';
	}

	$path = (string) $home['path'];
	if ( '/' !== substr( $path, -1 ) ) {
		$path .= '/';
	}

	$query = array();
	if ( ! empty( $home['query'] ) ) {
		parse_str( (string) $home['query'], $query );
		if ( ! is_array( $query ) ) {
			$query = array();
		}
	}
	unset( $query['add-to-cart'], $query['added-to-cart'], $query['variation_id'] );
	$query['add-to-cart'] = (string) $product_id;
	if ( is_array( $extra ) ) {
		if ( isset( $extra['variation_id'] ) && preg_match( '/^[1-9][0-9]*$/', (string) $extra['variation_id'] ) ) {
			$query['variation_id'] = (string) $extra['variation_id'];
		}
		foreach ( $extra as $key => $value ) {
			if ( ! is_string( $key ) || ! preg_match( '/^attribute_[a-z0-9_-]+$/', $key ) ) {
				continue;
			}
			$slug = (string) $value;
			if ( ! preg_match( '/^[a-z0-9_.-]+$/', $slug ) || false !== strpos( $slug, '..' ) ) {
				continue;
			}
			$query[ $key ] = $slug;
		}
	}

	$port    = '';
	$default = 'https' === $home['scheme'] ? 443 : 80;
	if ( (int) $home['port'] !== $default ) {
		$port = ':' . (int) $home['port'];
	}

	$url = $home['scheme'] . '://' . $home['host'] . $port . $path . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );

	return fs_catalogue_add_to_cart_url_is_safe( $url, $home_url ) ? $url : '';
}
