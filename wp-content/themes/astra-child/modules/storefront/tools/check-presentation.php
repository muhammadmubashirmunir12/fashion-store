<?php
/**
 * Storefront and content presentation checks. WordPress is not required.
 *
 * Usage: php wp-content/themes/astra-child/modules/storefront/tools/check-presentation.php
 *
 * @package Garments_Jewellery
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
defined( 'ABSPATH' ) || exit;

if ( 'cli' !== PHP_SAPI ) {
	return;
}

require dirname( __DIR__ ) . '/includes/rules.php';
require dirname( __DIR__, 2 ) . '/content/includes/rules.php';

$failures = array();

/**
 * Record a failed check.
 *
 * @param bool   $condition Condition.
 * @param string $message   Failure text.
 */
function gj_presentation_check( $condition, $message ) {
	global $failures;
	if ( ! $condition ) {
		$failures[] = $message;
	}
}

gj_presentation_check( 'jewellery' === gj_storefront_family_from_slugs( array( 'earrings', 'jewellery' ) ), 'Jewellery was not recognised.' );
gj_presentation_check( 'garment' === gj_storefront_family_from_slugs( array( 'womens-clothing', 'garments' ) ), 'A garment was not recognised.' );
gj_presentation_check( 'garment' === gj_storefront_family_from_slugs( array( 'garments', 'jewellery' ) ), 'A product in both trees should use the garment look.' );
gj_presentation_check( '' === gj_storefront_family_from_slugs( array( 'wedding', 'eid' ) ), 'Occasion names were treated as a product family.' );
gj_presentation_check(
	'Complete the Look' === gj_storefront_upsell_heading_for_family( 'garment', 'Complete the Look', 'Wear It With', 'You may also like…' ),
	'Garment upsells lost Complete the Look.'
);
gj_presentation_check(
	'Wear It With' === gj_storefront_upsell_heading_for_family( 'jewellery', 'Complete the Look', 'Wear It With', 'You may also like…' ),
	'Jewellery upsells lost Wear It With.'
);
gj_presentation_check(
	'You may also like…' === gj_storefront_upsell_heading_for_family( '', 'Complete the Look', 'Wear It With', 'You may also like…' ),
	'An uncategorised product replaced the WooCommerce heading.'
);

gj_presentation_check( null === gj_storefront_price_amount( '' ), 'A blank price became a number.' );
gj_presentation_check( null === gj_storefront_price_amount( '   ' ), 'Whitespace became a price.' );
gj_presentation_check( 0.0 === gj_storefront_price_amount( '0' ), 'A typed zero was rejected.' );
gj_presentation_check( null === gj_storefront_price_band( '', '2500' ), 'A blank minimum became a band.' );
gj_presentation_check( null === gj_storefront_price_band( '1000', '' ), 'A blank maximum became a band.' );
gj_presentation_check( null === gj_storefront_price_band( '3000', '1000' ), 'An inverted band was accepted.' );
$band = gj_storefront_price_band( '1,000', '2 500' );
gj_presentation_check( is_array( $band ) && 1000.0 === $band['min'] && 2500.0 === $band['max'], 'A real price band was rejected.' );
gj_presentation_check( is_array( $band ) && ! gj_storefront_price_in_band( '', $band ), 'A product with no price entered the band.' );
gj_presentation_check( is_array( $band ) && gj_storefront_price_in_band( '1800', $band ), 'A priced product was left out of its band.' );

gj_presentation_check( gj_storefront_is_demonstration_marker( 'demonstration', 'RING-1' ), 'A demonstration flag was missed.' );
gj_presentation_check( gj_storefront_is_demonstration_marker( '', 'DEMO-JW-RING-001' ), 'A demonstration SKU was missed.' );
gj_presentation_check( ! gj_storefront_is_demonstration_marker( '', 'RING-1' ), 'A real SKU was marked as demonstration.' );
gj_presentation_check( gj_storefront_host_is_local( '127.0.0.1' ), 'The local test host was rejected.' );
gj_presentation_check( ! gj_storefront_host_is_local( 'shop.example' ), 'A public host was treated as local testing.' );

gj_presentation_check( array() === gj_content_normalize_faqs( array() ), 'An empty FAQ list invented a question.' );
gj_presentation_check( array() === gj_content_normalize_faqs( 'How do I pay?' ), 'A string became an FAQ.' );
$faqs = gj_content_normalize_faqs(
	array(
		array(
			'question' => 'How do I pay?',
			'answer'   => 'Cash on delivery.',
		),
		array(
			'question' => 'Missing answer',
			'answer'   => '',
		),
	)
);
gj_presentation_check( 1 === count( $faqs ) && 'Cash on delivery.' === $faqs[0][1], 'A complete FAQ was dropped or an empty one was kept.' );

gj_presentation_check( 15 === gj_content_terms_page_for_acceptance( 15, 'publish', 9, 'draft' ), 'A published terms page was ignored.' );
gj_presentation_check( 9 === gj_content_terms_page_for_acceptance( 15, 'draft', 9, 'publish' ), 'A published owned terms page was not used when the option pointed at a draft.' );
gj_presentation_check( 0 === gj_content_terms_page_for_acceptance( 15, 'draft', 9, 'draft' ), 'A draft terms page was offered for acceptance.' );
gj_presentation_check( '' === gj_content_sanitize_price( '' ), 'A blank gift price became zero.' );
gj_presentation_check( '' === gj_content_sanitize_price( 'soon' ), 'Text became a gift price.' );
gj_presentation_check( '1500' === gj_content_sanitize_price( '1,500' ), 'A typed gift price was rejected.' );
gj_presentation_check( array( 12, 40 ) === gj_content_parse_product_ids( '12, 0, 40, 12' ), 'Product ids were not cleaned.' );

if ( array() !== $failures ) {
	fwrite( STDERR, implode( PHP_EOL, $failures ) . PHP_EOL );
	exit( 1 );
}

echo 'Presentation checks passed.' . PHP_EOL;
