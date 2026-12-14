<?php
/**
 * Pure regression locks for behaviour that must survive the next release.
 *
 * Does not boot WordPress and does not open a database.
 * Run: php tools/qa/regression-locks.php
 *
 * @package FashionStoreQA
 */

if ( 'cli' !== php_sapi_name() ) {
	exit;
}

$root = dirname( __DIR__, 2 );
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $root . '/' );
}

require $root . '/wp-content/plugins/fashion-store-catalogue/includes/helpers.php';
require $root . '/wp-content/plugins/fs-checkout/includes/functions-pure.php';
require $root . '/wp-content/plugins/fs-operations/includes/functions-pure.php';

$failed = 0;

/**
 * @param bool   $condition Result.
 * @param string $message   Label.
 * @return void
 */
function qa_lock( $condition, $message ) {
	global $failed;
	if ( $condition ) {
		echo "OK  {$message}\n";
		return;
	}
	$failed++;
	fwrite( STDERR, "FAIL {$message}\n" );
}

/**
 * @param string $hex Colour.
 * @return array{0:float,1:float,2:float}|null
 */
function qa_lock_rgb( $hex ) {
	if ( ! preg_match( '/^#([0-9a-f]{6})$/', strtolower( $hex ), $match ) ) {
		return null;
	}
	return array(
		hexdec( substr( $match[1], 0, 2 ) ) / 255,
		hexdec( substr( $match[1], 2, 2 ) ) / 255,
		hexdec( substr( $match[1], 4, 2 ) ) / 255,
	);
}

/**
 * @param float $channel sRGB channel.
 * @return float
 */
function qa_lock_linear( $channel ) {
	if ( $channel <= 0.04045 ) {
		return $channel / 12.92;
	}
	return pow( ( $channel + 0.055 ) / 1.055, 2.4 );
}

/**
 * @param string $foreground Foreground hex.
 * @param string $background Background hex.
 * @return float|null
 */
function qa_lock_contrast( $foreground, $background ) {
	$front = qa_lock_rgb( $foreground );
	$back  = qa_lock_rgb( $background );
	if ( null === $front || null === $back ) {
		return null;
	}
	$l1 = ( 0.2126 * qa_lock_linear( $front[0] ) ) + ( 0.7152 * qa_lock_linear( $front[1] ) ) + ( 0.0722 * qa_lock_linear( $front[2] ) );
	$l2 = ( 0.2126 * qa_lock_linear( $back[0] ) ) + ( 0.7152 * qa_lock_linear( $back[1] ) ) + ( 0.0722 * qa_lock_linear( $back[2] ) );
	$lighter = max( $l1, $l2 );
	$darker  = min( $l1, $l2 );
	return ( $lighter + 0.05 ) / ( $darker + 0.05 );
}

$terms = fs_catalogue_search_terms_for_sku( array( 'QA-C-RING-001', 'QA-C-RING-001-14', '-hidden', str_repeat( 'x', 81 ) ) );
qa_lock( array( 'QA-C-RING-001', 'QA-C-RING-001-14' ) === $terms['positive'], 'parent and variation SKU terms stay searchable' );
qa_lock( array( 'hidden' ) === $terms['negative'], 'an excluded SKU term stays excluded' );
qa_lock( 9 === count( fs_catalogue_search_terms_for_sku( array( '1', '2', '3', '4', '5', '6', '7', '8', '9', '10' ) )['positive'] ), 'SKU search keeps at most nine terms' );

$search_source = file_get_contents( $root . '/wp-content/plugins/fashion-store-catalogue/includes/class-fs-catalogue-search.php' );
qa_lock( is_string( $search_source ) && false === strpos( $search_source, '$wpdb' ), 'SKU search does not use $wpdb' );
qa_lock( is_string( $search_source ) && false !== strpos( $search_source, 'new WP_Query' ), 'SKU search uses WP_Query' );

$home = 'http://127.0.0.1:8099/';
$cart = fs_catalogue_build_add_to_cart_url( $home, 65 );
qa_lock( 'http://127.0.0.1:8099/?add-to-cart=65' === $cart, 'quick preview can receive an absolute storefront add-to-cart URL' );
qa_lock( fs_catalogue_root_relative_add_to_cart_url_is_safe( '/?add-to-cart=65' ), 'a root-relative add-to-cart path names one product' );
qa_lock( ! fs_catalogue_root_relative_add_to_cart_url_is_safe( '//evil.example/?add-to-cart=65' ), 'a protocol-relative add-to-cart URL is rejected' );

$merch = file_get_contents( $root . '/wp-content/plugins/fashion-store-catalogue/includes/class-fs-catalogue-merchandising.php' );
qa_lock( is_string( $merch ) && false !== strpos( $merch, 'return 4;' ), 'cross-sells stay capped at four' );
qa_lock( is_string( $merch ) && false === strpos( $merch, 'remove_action' ), 'the merchandising cap does not remove the upsell or cross-sell surface' );

$published = file_get_contents( $root . '/wp-content/themes/astra-child/modules/storefront/includes/render.php' );
qa_lock( is_string( $published ) && false !== strpos( $published, "'publish' !== \$page->post_status" ), 'storefront page links require the published status' );

qa_lock(
	fs_guest_can_track( 'guest@example.com', 'Guest@Example.com', 'wc_order_abc1234567', 'wc_order_abc1234567', '9001', '9001' ),
	'matching isolated guest facts can track'
);
qa_lock(
	! fs_guest_can_track( 'guest@example.com', 'other@example.com', 'wc_order_abc1234567', 'wc_order_abc1234567', '9001', '9001' ),
	'a different email cannot track'
);
qa_lock( ! fs_account_can_view_order( 7, 8 ), 'a different customer cannot view the order' );
qa_lock( ! fs_account_can_view_order( 0, 8 ), 'a logged-out id cannot view the order' );

$summary = fs_tracking_public_summary(
	array(
		'number'  => '9001',
		'status'  => 'Processing',
		'date'    => '8 Dec 2026',
		'total'   => 'Rs 1,000.00',
		'payment' => 'Cash on Delivery',
		'email'   => 'guest@example.com',
		'phone'   => '03001234567',
		'address' => 'House 12',
		'items'   => array(
			array( 'name' => 'QA-C ring', 'quantity' => 1 ),
		),
	)
);
qa_lock( ! isset( $summary['email'] ) && ! isset( $summary['phone'] ) && ! isset( $summary['address'] ), 'tracking summary omits email, phone, and address' );

$empty_tags = gj_operations_social_tags(
	array(
		'title'       => 'Garments and Jewellery',
		'description' => '',
		'url'         => 'https://shop.example/',
		'type'        => 'website',
	)
);
$description_names = array();
foreach ( $empty_tags as $tag ) {
	if ( 'description' === $tag['name'] || 'og:description' === $tag['name'] ) {
		$description_names[] = $tag['name'];
	}
}
qa_lock( array() === $description_names, 'an empty description does not invent description metadata' );

$filled = gj_operations_social_tags(
	array(
		'title'       => 'Garments and Jewellery',
		'description' => 'Owner text <script>alert(1)</script>',
		'url'         => 'https://shop.example/',
		'type'        => 'website',
	)
);
$contents = array();
foreach ( $filled as $tag ) {
	if ( 'description' === $tag['name'] || 'og:description' === $tag['name'] || 'twitter:description' === $tag['name'] ) {
		$contents[] = $tag['content'];
	}
}
qa_lock( 3 === count( $contents ) && 1 === count( array_unique( $contents ) ), 'description, Open Graph, and Twitter use one text' );
qa_lock( false === strpos( implode( ' ', $contents ), '<script' ), 'the description drops markup' );
qa_lock( false === gj_operations_should_print_site_meta( true, false ), 'another SEO plugin suppresses duplicate site metadata' );

$contrast = qa_lock_contrast( '#6e6863', '#f6f3ee' );
qa_lock( null !== $contrast && $contrast >= 4.5, 'muted token on the ivory background is at least 4.5:1' );

$forbidden = array( 'fashion_store_mysql', 'fashion_store_rc', ':8080', ':8081', ':8082' );
$agent_script = file_get_contents( __DIR__ . '/isolated-agent-c.ps1' );
qa_lock( is_string( $agent_script ) && false !== strpos( $agent_script, 'fashion_store_agent_c' ), 'the isolated database script names fashion_store_agent_c' );
foreach ( $forbidden as $needle ) {
	qa_lock( is_string( $agent_script ) && false !== strpos( $agent_script, $needle ), 'the isolated database script refuses ' . $needle );
}

if ( $failed > 0 ) {
	fwrite( STDERR, $failed . " regression locks failed\n" );
	exit( 1 );
}

echo "All regression locks passed\n";
exit( 0 );
