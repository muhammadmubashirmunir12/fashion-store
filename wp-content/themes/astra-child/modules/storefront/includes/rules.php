<?php
/**
 * Pure storefront decisions. No database and no remote calls.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Garment or jewellery family from category slugs, including ancestors.
 *
 * Jewellery alone uses Wear It With. A garment uses Complete the Look.
 * A product in both trees is presented as a garment look.
 *
 * @param string[] $slugs Category slugs.
 * @return string garment|jewellery|empty
 */
function gj_storefront_family_from_slugs( $slugs ) {
	$garment   = false;
	$jewellery = false;

	if ( ! is_array( $slugs ) ) {
		return '';
	}

	foreach ( $slugs as $slug ) {
		$slug = strtolower( trim( (string) $slug ) );
		if ( 'garments' === $slug ) {
			$garment = true;
		}
		if ( 'jewellery' === $slug || 'jewelry' === $slug ) {
			$jewellery = true;
		}
	}

	if ( $jewellery && ! $garment ) {
		return 'jewellery';
	}

	if ( $garment ) {
		return 'garment';
	}

	return '';
}

/**
 * Choose the upsell heading from the product family.
 *
 * @param string $family   garment, jewellery, or empty.
 * @param string $look     Heading for a garment.
 * @param string $wear     Heading for jewellery.
 * @param string $fallback Heading WooCommerce already uses.
 * @return string
 */
function gj_storefront_upsell_heading_for_family( $family, $look, $wear, $fallback ) {
	if ( 'jewellery' === $family ) {
		return $wear;
	}

	if ( 'garment' === $family ) {
		return $look;
	}

	return $fallback;
}

/**
 * A numeric price. Blank text is not zero.
 *
 * @param mixed $value Raw price.
 * @return float|null
 */
function gj_storefront_price_amount( $value ) {
	if ( is_int( $value ) || is_float( $value ) ) {
		if ( $value < 0 ) {
			return null;
		}

		return (float) $value;
	}

	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}

	$value = str_replace( array( ' ', ',' ), '', $value );
	if ( '' === $value || ! is_numeric( $value ) ) {
		return null;
	}

	$number = (float) $value;
	if ( $number < 0 ) {
		return null;
	}

	return $number;
}

/**
 * Owner minimum and maximum. Either blank value rejects the band.
 *
 * @param mixed $min Minimum price.
 * @param mixed $max Maximum price.
 * @return array{min:float,max:float}|null
 */
function gj_storefront_price_band( $min, $max ) {
	$low  = gj_storefront_price_amount( $min );
	$high = gj_storefront_price_amount( $max );
	if ( null === $low || null === $high || $low > $high ) {
		return null;
	}

	return array(
		'min' => $low,
		'max' => $high,
	);
}

/**
 * Whether a product price sits inside a validated band.
 *
 * @param mixed                      $price Product price.
 * @param array{min:float,max:float} $band  Validated band.
 * @return bool
 */
function gj_storefront_price_in_band( $price, $band ) {
	$amount = gj_storefront_price_amount( $price );
	if ( null === $amount || ! is_array( $band ) ) {
		return false;
	}

	return $amount >= $band['min'] && $amount <= $band['max'];
}

/**
 * Demonstration rows are identified by the catalogue marker or SKU prefix.
 *
 * @param string $flag Catalogue data flag.
 * @param string $sku  Product SKU.
 * @return bool
 */
function gj_storefront_is_demonstration_marker( $flag, $sku ) {
	if ( 'demonstration' === strtolower( trim( (string) $flag ) ) ) {
		return true;
	}

	return 0 === strpos( strtoupper( trim( (string) $sku ) ), 'DEMO-' );
}

/**
 * Local test hosts. Production hostnames are not treated as a demo site.
 *
 * @param string $host Request host.
 * @return bool
 */
function gj_storefront_host_is_local( $host ) {
	$host = strtolower( trim( (string) $host ) );
	if ( 0 === strpos( $host, '[' ) ) {
		$host = trim( $host, '[]' );
	}

	return in_array( $host, array( 'localhost', '127.0.0.1', '::1' ), true );
}
