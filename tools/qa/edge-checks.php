<?php
/**
 * Extra pure edge cases for delivery matching and WhatsApp text.
 *
 * Does not boot WordPress and does not write an order.
 * Run: php tools/qa/edge-checks.php
 *
 * @package FashionStoreQA
 */

if ( 'cli' !== php_sapi_name() ) {
	exit;
}

require dirname( __DIR__, 2 ) . '/wp-content/plugins/fs-checkout/includes/functions-pure.php';

$failed = 0;

/**
 * @param bool   $condition Result.
 * @param string $message   Label.
 * @return void
 */
function qa_edge( $condition, $message ) {
	global $failed;
	if ( $condition ) {
		echo "OK  {$message}\n";
		return;
	}
	$failed++;
	fwrite( STDERR, "FAIL {$message}\n" );
}

$zones = array(
	array( 'label' => 'Karachi', 'cities' => 'Karachi', 'states' => 'SD', 'cost' => '250', 'fallback' => 'no' ),
	array( 'label' => 'Sindh (other cities)', 'cities' => '', 'states' => 'SD', 'cost' => '400', 'fallback' => 'no' ),
	array( 'label' => 'Rest of Pakistan', 'cities' => '', 'states' => '', 'cost' => '500', 'fallback' => 'yes' ),
);

$hyderabad = fs_match_delivery_zone( $zones, 'Hyderabad', 'SD' );
qa_edge( is_array( $hyderabad ) && 'Sindh (other cities)' === $hyderabad['label'] && 400.0 === $hyderabad['cost'], 'unlisted Sindh city uses the province row' );

$unknown = fs_match_delivery_zone(
	array(
		array( 'label' => 'Karachi', 'cities' => 'Karachi', 'states' => '', 'cost' => '250', 'fallback' => 'no' ),
	),
	'Quetta',
	'BA'
);
qa_edge( null === $unknown, 'unknown city without a priced fallback has no rate' );

$first = fs_match_delivery_zone(
	array(
		array( 'label' => 'First fallback', 'cities' => '', 'states' => '', 'cost' => '10', 'fallback' => 'yes' ),
		array( 'label' => 'Second fallback', 'cities' => '', 'states' => '', 'cost' => '20', 'fallback' => 'yes' ),
	),
	'Gilgit',
	'GB'
);
qa_edge( is_array( $first ) && 'First fallback' === $first['label'] && 10.0 === $first['cost'], 'first priced fallback wins' );

$both = fs_match_delivery_zone( $zones, 'Karachi', 'SD' );
qa_edge( is_array( $both ) && 250.0 === $both['cost'], 'a city row wins even when that row also names a province' );

qa_edge( ! fs_is_valid_city( 'Karachi; DROP TABLE' ), 'punctuation city is rejected' );
qa_edge( ! fs_is_valid_person_name( 'Ayesha <b>' ), 'markup in a name is rejected' );
qa_edge( fs_is_valid_email( 'guest@example.com' ), 'ordinary email passes the pure checker' );
qa_edge( ! fs_is_valid_email( 'guest@' ), 'incomplete email fails the pure checker' );
qa_edge( '' === fs_whatsapp_number( '0300' ), 'short business number is rejected' );
qa_edge( '' === fs_whatsapp_number( '000000000000' ), 'zero business number is rejected' );

$message = fs_build_order_message(
	'Hello',
	array(
		array(
			'name'      => 'Sample ring',
			'variation' => 'Size: 16',
			'quantity'  => 0,
			'price'     => 'Rs 1,000',
			'phone'     => '03001234567',
			'address'   => 'House 12',
		),
	)
);
qa_edge( false !== strpos( $message, 'x 1' ), 'quantity below 1 is stored as 1 in the message' );
qa_edge( false === strpos( $message, '03001234567' ), 'extra phone key is not copied into the message' );
qa_edge( false === strpos( $message, 'House 12' ), 'extra address key is not copied into the message' );

$clean = fs_checkout_sanitize_settings(
	array(
		'guest_checkout' => 'no',
		'cod_enabled'    => 'yes',
		'zones'          => array(
			array( 'label' => 'Free city', 'cities' => 'Lahore', 'states' => '', 'cost' => '0', 'fallback' => 'no' ),
			array( 'label' => 'Bad', 'cities' => 'Multan', 'states' => '', 'cost' => '-5', 'fallback' => 'no' ),
		),
	)
);
qa_edge( 'no' === $clean['guest_checkout'], 'guest checkout can be stored off' );
qa_edge( 'yes' === $clean['cod_enabled'], 'cash on delivery stays on when requested' );
qa_edge( '0' === $clean['zones'][0]['cost'], 'explicit zero remains a free rate after sanitize' );
qa_edge( '' === $clean['zones'][1]['cost'], 'negative rate is stored blank' );

qa_edge(
	fs_guest_can_track( 'guest@example.com', 'Guest@Example.com', 'wc_order_abc1234567', 'wc_order_abc1234567', '58', '58' ),
	'matching email, key, and order number can track'
);
qa_edge(
	! fs_guest_can_track( 'guest@example.com', 'other@example.com', 'wc_order_abc1234567', 'wc_order_abc1234567', '58', '58' ),
	'a different email cannot track'
);
qa_edge(
	! fs_guest_can_track( 'guest@example.com', 'guest@example.com', 'wc_order_abc1234567', 'wc_order_WRONGKEY', '58', '58' ),
	'a different order key cannot track'
);
qa_edge(
	! fs_guest_can_track( 'guest@example.com', 'guest@example.com', 'wc_order_abc1234567', 'wc_order_abc1234567', '58', '59' ),
	'a different order number cannot track'
);
qa_edge(
	! fs_guest_can_track( 'guest@example.com', 'guest@example.com', 'short', 'short', '58', '58' ),
	'a short order key cannot track'
);
qa_edge( fs_account_can_view_order( 4, 4 ), 'the account that owns the order can view it' );
qa_edge( ! fs_account_can_view_order( 4, 9 ), 'a different account cannot view the order' );
qa_edge( ! fs_account_can_view_order( 0, 9 ), 'a guest id cannot view an account order' );
$summary = fs_tracking_public_summary(
	array(
		'number'  => '58',
		'status'  => 'Processing',
		'date'    => '8 Dec 2026',
		'total'   => 'Rs 1,100.00',
		'payment' => 'Cash on Delivery',
		'email'   => 'guest@example.com',
		'phone'   => '03001234567',
		'address' => 'House 12',
		'items'   => array(
			array( 'name' => 'Sample', 'quantity' => 1 ),
		),
	)
);
qa_edge( ! isset( $summary['email'] ) && ! isset( $summary['phone'] ) && ! isset( $summary['address'] ), 'tracking summary drops email, phone, and address' );
qa_edge( '58' === $summary['number'] && 'Cash on Delivery' === $summary['payment'], 'tracking summary keeps status fields' );

if ( $failed > 0 ) {
	fwrite( STDERR, $failed . " edge checks failed\n" );
	exit( 1 );
}

echo "All edge checks passed\n";
exit( 0 );
