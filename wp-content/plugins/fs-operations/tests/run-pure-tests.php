<?php
/**
 * CLI checks for operations settings, tracking links, metadata, and permissions.
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== php_sapi_name() ) {
	exit;
}

require dirname( __DIR__ ) . '/includes/functions-pure.php';

$failed = 0;

/**
 * @param bool   $condition Result.
 * @param string $message   Label.
 * @return void
 */
function gj_operations_assert( $condition, $message ) {
	global $failed;
	if ( $condition ) {
		echo "OK  {$message}\n";
		return;
	}
	$failed++;
	fwrite( STDERR, "FAIL {$message}\n" );
}

$raw = array(
	'brand'    => array(
		'name'    => 'Garments & Jewellery',
		'tagline' => 'From the file',
	),
	'colors'   => array( 'primary' => '#1c1917' ),
	'whatsapp' => array( 'number' => '' ),
	'business' => array(
		'legal_name' => '',
		'email'      => '',
		'phone'      => '',
		'address'    => '',
		'city'       => '',
		'country'    => '',
		'hours'      => '',
	),
	'store'    => array(
		'currency'        => 'PKR',
		'payment_gateway' => 'cod',
		'cod_description' => 'Pay in cash when your order arrives.',
		'shipping_note'   => '',
	),
	'future'   => 'keep',
);

$empty = gj_operations_sanitize_settings( array() );
$merged_empty = gj_operations_merge_config( $raw, $empty['settings'] );
gj_operations_assert( 'PKR' === $merged_empty['store']['currency'], 'empty settings leave currency alone' );
gj_operations_assert( 'cod' === $merged_empty['store']['payment_gateway'], 'empty settings leave the payment gateway alone' );
gj_operations_assert( '' === $merged_empty['whatsapp']['number'], 'empty settings leave the WhatsApp number empty' );
gj_operations_assert( 'From the file' === $merged_empty['brand']['tagline'], 'empty announcement keeps the theme tagline' );
gj_operations_assert( 'Pay in cash when your order arrives.' === $merged_empty['store']['cod_description'], 'empty cash note keeps the theme sentence' );
gj_operations_assert( '#1c1917' === $merged_empty['colors']['primary'], 'colours stay on the theme configuration' );
gj_operations_assert( 'keep' === $merged_empty['future'], 'unknown theme keys stay in place' );

$form = gj_operations_sanitize_settings(
	array(
		'brand_name'      => 'House of Noor',
		'legal_name'      => 'Noor Atelier',
		'email'           => 'owner@shop.test',
		'phone'           => '+92 300 1234567',
		'address'         => 'House 12, Street 4',
		'city'            => 'کراچی',
		'country'         => 'Pakistan',
		'hours'           => '11:00–18:00',
		'shipping_note'   => 'Delivery charges are confirmed at checkout.',
		'announcement'    => 'Eid edit',
		'hero_kicker'     => 'This week',
		'primary_url'     => 'javascript:alert(1)',
		'secondary_url'   => '/shop/',
		'gsc_token'       => '<script>alert(1)</script>',
		'ga_id'           => 'UA-123456',
		'pixel_id'        => '123',
		'marketing_approved' => 'yes',
		'ga_enabled'      => 'yes',
	)
);
gj_operations_assert( in_array( 'promo.primary_url', $form['rejected'], true ), 'javascript promotion link is rejected' );
gj_operations_assert( in_array( 'seo.gsc_token', $form['rejected'], true ), 'Search Console markup is rejected' );
gj_operations_assert( in_array( 'marketing.ga_id', $form['rejected'], true ), 'Universal Analytics ID is rejected' );
gj_operations_assert( in_array( 'marketing.pixel_id', $form['rejected'], true ), 'short pixel ID is rejected' );
gj_operations_assert( '' === $form['settings']['promo']['primary_url'], 'rejected promotion link is not stored' );
gj_operations_assert( '/shop/' === $form['settings']['promo']['secondary_url'], 'same-site promotion path is stored' );
gj_operations_assert( 'owner@shop.test' === $form['settings']['business']['email'], 'business email is stored' );
gj_operations_assert( 'کراچی' === $form['settings']['business']['city'], 'city name is stored' );

$bad = gj_operations_sanitize_settings(
	array(
		'email'        => 'owner@example.com',
		'phone'        => 'abc',
		'city'         => 'Karachi 2',
		'announcement' => 'Visit http://spam.test',
		'country'      => 'PK',
	)
);
gj_operations_assert( '' === $bad['settings']['business']['email'], 'example.com email is not stored' );
gj_operations_assert( '' === $bad['settings']['business']['phone'], 'letter phone is not stored' );
gj_operations_assert( '' === $bad['settings']['business']['city'], 'city with a digit is not stored' );
gj_operations_assert( '' === $bad['settings']['promo']['announcement'], 'announcement with a web address is not stored' );
gj_operations_assert( 'PK' === $bad['settings']['business']['country'], 'country code without digits is stored' );
gj_operations_assert( count( $bad['rejected'] ) >= 4, 'invalid business and promotion values are reported' );

$live = gj_operations_merge_config( $raw, $form['settings'] );
$live['store']['currency'] = $live['store']['currency'];
$polluted = $form['settings'];
$polluted['whatsapp'] = array( 'number' => '923001112233' );
$polluted['store']['currency'] = 'USD';
$polluted['store']['payment_gateway'] = 'stripe';
$guarded = gj_operations_merge_config( $raw, $polluted );
gj_operations_assert( 'House of Noor' === $guarded['brand']['name'], 'saved brand name overlays the theme' );
gj_operations_assert( 'Eid edit' === $guarded['brand']['tagline'], 'announcement becomes the tagline the homepage already prints' );
gj_operations_assert( 'Noor Atelier' === $guarded['business']['legal_name'], 'legal name overlays empty theme config' );
gj_operations_assert( 'PKR' === $guarded['store']['currency'], 'settings cannot change currency' );
gj_operations_assert( 'cod' === $guarded['store']['payment_gateway'], 'settings cannot change the payment gateway' );
gj_operations_assert( '' === $guarded['whatsapp']['number'], 'settings cannot add a WhatsApp number' );
gj_operations_assert( 'Delivery charges are confirmed at checkout.' === $guarded['store']['shipping_note'], 'delivery note overlays the theme' );
gj_operations_assert( 'This week' === $guarded['promo']['hero_kicker'], 'hero kicker is available on the configuration array' );

$again = gj_operations_sanitize_settings( $form['settings'] );
gj_operations_assert( $again['settings'] === $form['settings'], 'sanitized settings survive a second read' );
gj_operations_assert( array() === $again['rejected'], 'a second read does not invent rejections' );

$homepage = gj_operations_apply_homepage(
	array(
		'hero_kicker' => 'Current edit',
		'primary_url' => '/shop/',
	),
	array(
		'hero_kicker' => '',
		'primary_url' => 'javascript:alert(1)',
		'hero_text'   => 'New cloth and jewellery',
	)
);
gj_operations_assert( 'Current edit' === $homepage['hero_kicker'], 'blank promotion keeps the storefront default' );
gj_operations_assert( '/shop/' === $homepage['primary_url'], 'invalid promotion link keeps the storefront default' );
gj_operations_assert( 'New cloth and jewellery' === $homepage['hero_text'], 'saved hero text replaces an empty default' );

gj_operations_assert( 'manage_options' === gj_operations_required_capability( 'business' ), 'business settings require an administrator' );
gj_operations_assert( 'manage_options' === gj_operations_required_capability( 'marketing' ), 'marketing settings require an administrator' );
gj_operations_assert( 'manage_options' === gj_operations_required_capability( 'permalinks' ), 'permalink changes require an administrator' );
gj_operations_assert( 'edit_shop_orders' === gj_operations_required_capability( 'tracking' ), 'tracking requires an order editor' );
gj_operations_assert( 'edit_shop_orders' === gj_operations_required_capability( 'print' ), 'printing requires an order editor' );
gj_operations_assert( 'manage_options' === gj_operations_required_capability( 'unknown' ), 'unknown actions stay with an administrator' );

$screens = gj_operations_native_screens();
gj_operations_assert( false !== strpos( $screens['sales'], '/analytics/overview' ), 'sales report points at WooCommerce analytics' );
gj_operations_assert( false !== strpos( $screens['inventory'], '/analytics/stock' ), 'inventory report points at WooCommerce stock' );
gj_operations_assert( false !== strpos( $screens['coupons'], 'shop_coupon' ), 'coupons point at the WooCommerce coupon list' );
gj_operations_assert( false !== strpos( $screens['import'], 'product_importer' ), 'import points at the WooCommerce importer' );
gj_operations_assert( false !== strpos( $screens['export'], 'product_exporter' ), 'export points at the WooCommerce exporter' );
gj_operations_assert( false === strpos( implode( ' ', $screens ), 'gj-operations' ), 'native screens are not a custom report page' );

gj_operations_assert( '/%postname%/' === gj_operations_permalink_structure( 'post-name' ), 'post name is the only permalink choice' );
gj_operations_assert( '' === gj_operations_permalink_structure( '/%postname%/' ), 'a raw rewrite is not accepted from the choice field' );
gj_operations_assert( '' === gj_operations_permalink_structure( 'custom' ), 'custom permalinks are ignored' );

$ready = gj_operations_sitemap_readiness( true, true );
gj_operations_assert( true === $ready['ready'] && '/wp-sitemap.xml' === $ready['path'], 'core sitemap is ready when indexing is allowed' );
$hidden = gj_operations_sitemap_readiness( false, true );
gj_operations_assert( false === $hidden['ready'] && in_array( 'discouraged', $hidden['reasons'], true ), 'discouraged indexing blocks sitemap readiness' );
$missing = gj_operations_sitemap_readiness( true, false );
gj_operations_assert( false === $missing['ready'] && in_array( 'core-sitemap-missing', $missing['reasons'], true ), 'a missing core sitemap is reported' );

$template = 'https://track.example/parcel/{tracking}';
gj_operations_assert( 'https://track.example/parcel/AB-12' === gj_operations_tracking_url( $template, 'AB-12' ), 'tracking number fills the placeholder' );
gj_operations_assert( '' === gj_operations_tracking_template( 'http://track.example/parcel/{tracking}' ), 'http tracking template is rejected' );
gj_operations_assert( '' === gj_operations_tracking_template( 'javascript:alert({tracking})' ), 'javascript tracking template is rejected' );
gj_operations_assert( '' === gj_operations_tracking_template( 'https://track.example/parcel/' ), 'template without a placeholder is rejected' );
gj_operations_assert( '' === gj_operations_tracking_template( 'https://track.example/{tracking}/{tracking}' ), 'template with two placeholders is rejected' );
gj_operations_assert( '' === gj_operations_tracking_template( 'https://user:pass@track.example/{tracking}' ), 'template with credentials is rejected' );
gj_operations_assert( '' === gj_operations_tracking_number( 'AB/12' ), 'tracking number with a slash is rejected' );
gj_operations_assert( '' === gj_operations_tracking_number( 'AB 12' ), 'tracking number with a space is rejected' );
gj_operations_assert( '' === gj_operations_tracking_number( 'AB--12' ), 'tracking number with a repeated hyphen is rejected' );

$couriers = array(
	array(
		'name'     => 'TCS',
		'template' => $template,
	),
);
$known = gj_operations_prepare_order_tracking( 'tcs', 'AB-12', $couriers );
gj_operations_assert( 'TCS' === $known['courier'] && 'https://track.example/parcel/AB-12' === $known['url'], 'known courier builds an https link' );
$unknown = gj_operations_prepare_order_tracking( 'Other', 'AB-12', $couriers );
gj_operations_assert( '' === $unknown['courier'] && '' === $unknown['url'] && 'AB-12' === $unknown['tracking'], 'unknown courier is stored without a link' );
gj_operations_assert( in_array( 'courier', $unknown['rejected'], true ), 'unknown courier is reported' );
$bad_number = gj_operations_prepare_order_tracking( 'TCS', '<script>', $couriers );
gj_operations_assert( '' === $bad_number['tracking'] && '' === $bad_number['url'], 'invalid tracking number is dropped' );
$broken = gj_operations_prepare_order_tracking( 'TCS', 'AB-12', array( array( 'name' => 'TCS', 'template' => 'http://track.example/{tracking}' ) ) );
gj_operations_assert( '' === $broken['url'] && '' === $broken['courier'] && 'AB-12' === $broken['tracking'], 'unsafe template does not produce a link' );

$courier_form = array(
	'couriers' => array(
		array(
			'name'     => 'TCS',
			'template' => $template,
		),
		array(
			'name'     => 'tcs',
			'template' => $template,
		),
		array(
			'name'     => 'Bad',
			'template' => 'http://track.example/{tracking}',
		),
	),
);
for ( $i = 0; $i < 9; $i++ ) {
	$courier_form['couriers'][] = array(
		'name'     => 'Courier ' . $i,
		'template' => 'https://track.example/' . $i . '/{tracking}',
	);
}
$saved_couriers = gj_operations_sanitize_settings( $courier_form );
gj_operations_assert( 8 === count( $saved_couriers['settings']['couriers'] ), 'only eight couriers are stored' );
gj_operations_assert( in_array( 'couriers.limit', $saved_couriers['rejected'], true ), 'the courier limit is reported' );
gj_operations_assert( in_array( 'couriers.duplicate', $saved_couriers['rejected'], true ), 'duplicate courier names are reported' );
gj_operations_assert( in_array( 'couriers', $saved_couriers['rejected'], true ), 'an invalid courier template is reported' );

$defaults = gj_operations_default_settings();
gj_operations_assert( false === gj_operations_marketing_configured( $defaults ), 'marketing tags are not configured by default' );
gj_operations_assert( array() === gj_operations_marketing_tags( $defaults, 'granted' ), 'consent alone does not load marketing tags' );

$approved = $defaults;
$approved['marketing']['approved'] = 'yes';
$approved['marketing']['ga_enabled'] = 'yes';
$approved['marketing']['ga_id'] = 'G-AB12CD';
$approved['marketing']['pixel_enabled'] = 'yes';
$approved['marketing']['pixel_id'] = '12345678';
gj_operations_assert( array() === gj_operations_marketing_tags( $approved, '' ), 'approved tags wait for consent' );
gj_operations_assert( array() === gj_operations_marketing_tags( $approved, 'denied' ), 'rejected consent loads no tags' );
gj_operations_assert( array() === gj_operations_marketing_tags( $approved, 'granted<script>' ), 'a tampered consent value loads no tags' );
$tags = gj_operations_marketing_tags( $approved, 'granted' );
gj_operations_assert( 2 === count( $tags ), 'approved tags load after consent' );
gj_operations_assert( 'google-analytics' === $tags[0]['provider'] && 'G-AB12CD' === $tags[0]['id'], 'analytics tag uses the measurement ID' );
gj_operations_assert( 'facebook-pixel' === $tags[1]['provider'] && '12345678' === $tags[1]['id'], 'pixel tag uses the numeric ID' );
$approved['marketing']['approved'] = 'no';
gj_operations_assert( array() === gj_operations_marketing_tags( $approved, 'granted' ), 'tags stay off until approval' );

gj_operations_assert( '' === gj_operations_ga_id( 'G-123;alert(1)' ), 'analytics ID with script text is rejected' );
gj_operations_assert( 'GT-ABCD' === gj_operations_ga_id( 'gt-abcd' ), 'Google tag ID is normalised' );
gj_operations_assert( '' === gj_operations_gsc_token( 'short-token' ), 'short Search Console token is rejected' );
gj_operations_assert( 20 === strlen( gj_operations_gsc_token( 'abcdefghijklmnopqrst' ) ), 'twenty character Search Console token is accepted' );

$facts = gj_operations_schema_facts(
	$guarded,
	'https://shop.example/',
	'Fallback'
);
$graph = gj_operations_schema_graph( true, $facts );
$types = array();
foreach ( $graph['@graph'] as $node ) {
	$types[] = $node['@type'];
}
gj_operations_assert( array( 'Organization', 'WebSite' ) === $types, 'front page schema is the organization and website' );
gj_operations_assert( false === strpos( wp_json_encode_stand_in( $graph ), 'Product' ), 'site schema does not include a product' );
gj_operations_assert( array() === gj_operations_schema_graph( false, $facts ), 'product and other views do not get a second site schema' );
$json = gj_operations_json_ld_script( gj_operations_schema_graph( true, array( 'name' => '</script><script>alert(1)', 'url' => 'https://shop.example/' ) ) );
gj_operations_assert( '' !== $json && false === strpos( $json, '<' ), 'schema JSON cannot close the script tag' );

$social = gj_operations_social_tags(
	array(
		'title'       => 'Gold ring',
		'description' => '<script>alert(1)</script>',
		'url'         => 'https://shop.example/ring',
		'image'       => 'javascript:alert(1)',
		'type'        => 'product',
	)
);
$social_text = wp_json_encode_stand_in( $social );
gj_operations_assert( false === strpos( $social_text, '<script' ), 'social description drops tags' );
gj_operations_assert( false === strpos( $social_text, 'javascript:' ), 'social image rejects a javascript URL' );
gj_operations_assert( false !== strpos( $social_text, 'og:type' ) && false !== strpos( $social_text, 'product' ), 'product pages use a social type' );
gj_operations_assert( false === strpos( $social_text, 'schema.org' ), 'social tags are not a second product schema' );
$escaped = gj_operations_meta_attribute( '"><script>alert(1)</script>' );
gj_operations_assert( false === strpos( $escaped, '<' ) && false !== strpos( $escaped, '&quot;' ), 'metadata attributes are escaped' );
gj_operations_assert( false === gj_operations_should_print_site_meta( true, false ), 'an SEO plugin suppresses duplicate metadata' );
gj_operations_assert( true === gj_operations_should_print_site_meta( false, false ), 'metadata prints when no SEO plugin is active' );

/**
 * json_encode stand-in so the test file does not need WordPress.
 *
 * @param mixed $value Value.
 * @return string
 */
function wp_json_encode_stand_in( $value ) {
	$json = json_encode( $value );
	return is_string( $json ) ? $json : '';
}

if ( $failed > 0 ) {
	fwrite( STDERR, "{$failed} failed\n" );
	exit( 1 );
}

echo "All operations checks passed\n";
