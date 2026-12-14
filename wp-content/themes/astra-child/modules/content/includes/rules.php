<?php
/**
 * Pure content decisions. No database and no remote calls.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * FAQ pairs from the feature list. Empty or incomplete rows are dropped.
 *
 * @param mixed $faqs Configured FAQ rows.
 * @return array<int, array{0:string,1:string}>
 */
function gj_content_normalize_faqs( $faqs ) {
	if ( ! is_array( $faqs ) || array() === $faqs ) {
		return array();
	}

	$items = array();
	foreach ( $faqs as $faq ) {
		if ( ! is_array( $faq ) ) {
			continue;
		}

		$question = '';
		$answer   = '';
		if ( isset( $faq['question'] ) ) {
			$question = trim( (string) $faq['question'] );
		} elseif ( isset( $faq['q'] ) ) {
			$question = trim( (string) $faq['q'] );
		}

		if ( isset( $faq['answer'] ) ) {
			$answer = trim( (string) $faq['answer'] );
		} elseif ( isset( $faq['a'] ) ) {
			$answer = trim( (string) $faq['a'] );
		}

		if ( '' === $question || '' === $answer ) {
			continue;
		}

		$items[] = array( $question, $answer );
	}

	return $items;
}

/**
 * Terms page used for checkout acceptance.
 *
 * A published configured page wins. A draft never becomes the link.
 * The owned terms page is used only when it is published and the
 * configured page is missing or not public.
 *
 * @param int    $configured_id     Option page id.
 * @param string $configured_status Option page status.
 * @param int    $owned_id          Content-module terms page id.
 * @param string $owned_status      Content-module terms page status.
 * @return int
 */
function gj_content_terms_page_for_acceptance( $configured_id, $configured_status, $owned_id, $owned_status ) {
	$configured_id = (int) $configured_id;
	$owned_id      = (int) $owned_id;

	if ( $configured_id > 0 && 'publish' === $configured_status ) {
		return $configured_id;
	}

	if ( $owned_id > 0 && 'publish' === $owned_status ) {
		return $owned_id;
	}

	return 0;
}

/**
 * Store a price the owner typed. Blank stays blank and is not zero.
 *
 * @param mixed $value Raw price.
 * @return string
 */
function gj_content_sanitize_price( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}

	$value = str_replace( array( ' ', ',' ), '', $value );
	if ( '' === $value || ! is_numeric( $value ) ) {
		return '';
	}

	$number = (float) $value;
	if ( $number < 0 ) {
		return '';
	}

	return (string) $number;
}

/**
 * Product ids from a comma-separated list or an array. Zeros are dropped.
 *
 * @param mixed $raw Raw ids.
 * @return int[]
 */
function gj_content_parse_product_ids( $raw ) {
	if ( is_array( $raw ) ) {
		$parts = $raw;
	} else {
		$split = preg_split( '/[^0-9]+/', (string) $raw );
		$parts = is_array( $split ) ? $split : array();
	}

	$ids = array();
	foreach ( $parts as $part ) {
		$id = (int) $part;
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}

	return array_values( array_unique( $ids ) );
}

/**
 * Sentences that describe unfinished setup rather than a shop fact.
 *
 * @return string[]
 */
function gj_content_development_phrases() {
	return array(
		'This shop has not published an email address, phone number, street address, opening hours, or WhatsApp number.',
		'A delivery charge and a delivery time have not been published.',
		'Contact details have not been published yet.',
		'The shop has not published a return window, an exchange rule, or a fee.',
		'The shop has not published a return window or a fee.',
		'A legal name has not been published.',
		'A return window has not been published.',
		'Delivery charges have not been published on this page.',
		'A WhatsApp link is shown after the shop publishes a WhatsApp number.',
		'Checkout shows a shipping method only after the shop configures one.',
	);
}
