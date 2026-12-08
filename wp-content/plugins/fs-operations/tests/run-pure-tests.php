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

$empty_description = gj_operations_sanitize_settings( array() );
$empty_merged      = gj_operations_merge_config( $raw, $empty_description['settings'] );
gj_operations_assert( ! isset( $empty_merged['features']['seo_description'] ), 'an empty description does not create meta text' );
gj_operations_assert( '' === $empty_description['settings']['seo']['description'], 'the meta description setting starts blank' );

$seo_form = gj_operations_sanitize_settings(
	array(
		'seo_description' => 'New cloth and jewellery this season.',
	)
);
gj_operations_assert( 'New cloth and jewellery this season.' === $seo_form['settings']['seo']['description'], 'owner meta description is stored' );
$seo_merged = gj_operations_merge_config( $raw, $seo_form['settings'] );
gj_operations_assert( 'New cloth and jewellery this season.' === $seo_merged['features']['seo_description'], 'owner meta description overlays the feature value' );
gj_operations_assert( 'PKR' === $seo_merged['store']['currency'], 'meta description does not change currency' );
gj_operations_assert( '' === gj_operations_resolve_seo_description( '', '' ), 'missing seo description stays empty' );
gj_operations_assert( 'New cloth and jewellery this season.' === gj_operations_resolve_seo_description( 'New cloth and jewellery this season.', 'Theme sentence' ), 'the saved description is the one that is printed' );
gj_operations_assert( 'Theme sentence' === gj_operations_resolve_seo_description( '', 'Theme sentence' ), 'a blank owner field keeps the theme sentence' );

$feature_raw = array(
	'features' => array(
		'seo_description' => '',
		'swatches'        => 'yes',
	),
	'store'    => array(
		'currency' => 'PKR',
	),
);
$blank_merged = gj_operations_merge_config( $feature_raw, $empty_description['settings'] );
gj_operations_assert( '' === $blank_merged['features']['seo_description'], 'blank description does not invent meta text' );
gj_operations_assert( 'yes' === $blank_merged['features']['swatches'], 'other feature switches stay in place' );

$bad_seo = gj_operations_sanitize_settings( array( 'seo_description' => 'Visit https://spam.test today' ) );
gj_operations_assert( '' === $bad_seo['settings']['seo']['description'], 'a description with a web address is not stored' );
gj_operations_assert( in_array( 'seo.description', $bad_seo['rejected'], true ), 'a description with a web address is reported' );
gj_operations_assert( array() === gj_operations_description_meta( '', false ), 'empty seo description adds no meta tag' );
gj_operations_assert( array() === gj_operations_description_meta( 'New cloth and jewellery this season.', true ), 'an SEO plugin blocks the description tag' );
$one_description = gj_operations_description_meta( 'New cloth and jewellery this season.', false );
gj_operations_assert( 1 === count( $one_description ) && 'description' === $one_description[0]['name'], 'a supplied description is one meta tag' );

$printed_empty = gj_operations_single_description_meta(
	array_merge(
		gj_operations_social_tags(
			array(
				'title'       => 'Shop',
				'description' => '',
				'url'         => 'https://shop.example/',
				'type'        => 'website',
			)
		),
		gj_operations_description_meta( '', false )
	)
);
$empty_count = 0;
foreach ( $printed_empty as $tag ) {
	if ( 'description' === $tag['name'] || 'og:description' === $tag['name'] || 'twitter:description' === $tag['name'] ) {
		$empty_count++;
	}
}
gj_operations_assert( 0 === $empty_count, 'no extra description while seo description is empty' );

$printed_once = gj_operations_single_description_meta(
	array_merge(
		gj_operations_social_tags(
			array(
				'title'       => 'Shop',
				'description' => '',
				'url'         => 'https://shop.example/',
				'type'        => 'website',
			)
		),
		gj_operations_description_meta( 'New cloth and jewellery this season.', false ),
		gj_operations_description_meta( 'New cloth and jewellery this season.', false )
	)
);
$once_count   = 0;
$once_content = '';
foreach ( $printed_once as $tag ) {
	if ( 'description' === $tag['name'] || 'og:description' === $tag['name'] || 'twitter:description' === $tag['name'] ) {
		$once_count++;
		$once_content = $tag['content'];
	}
}
gj_operations_assert( 1 === $once_count && 'New cloth and jewellery this season.' === $once_content, 'a supplied description appears once' );

$collapsed = gj_operations_single_description_meta(
	array(
		array(
			'attribute' => 'name',
			'name'      => 'description',
			'content'   => 'One',
		),
		array(
			'attribute' => 'property',
			'name'      => 'og:description',
			'content'   => 'One',
		),
		array(
			'attribute' => 'name',
			'name'      => 'description',
			'content'   => 'Two',
		),
		array(
			'attribute' => 'property',
			'name'      => 'og:title',
			'content'   => 'Shop',
		),
	)
);
$collapsed_names = array();
foreach ( $collapsed as $tag ) {
	$collapsed_names[] = $tag['name'];
}
gj_operations_assert( array( 'description', 'og:title' ) === $collapsed_names, 'repeated description tags collapse to one element' );

$merch_defaults = gj_operations_default_settings();
gj_operations_assert( 'no' === $merch_defaults['merchandising']['seasonal']['enabled'], 'seasonal campaigns start off' );
gj_operations_assert( array() === $merch_defaults['merchandising']['occasions']['terms'], 'occasion terms start empty' );
gj_operations_assert( array() === $merch_defaults['merchandising']['colours']['terms'], 'colour collections start empty' );
gj_operations_assert( array() === $merch_defaults['merchandising']['gifts']['bands'], 'gift bands start empty' );
gj_operations_assert( '' === $merch_defaults['merchandising']['gifts']['collection'], 'gift collection slug starts empty' );
gj_operations_assert( array() === $merch_defaults['merchandising']['lookbooks']['pages'], 'lookbook pages start empty' );
$hidden = gj_operations_public_merchandising( $merch_defaults );
gj_operations_assert( 'no' === $hidden['seasonal']['enabled'] && array() === $hidden['occasions']['terms'], 'disabled merchandising is not published' );
$replaced = gj_operations_apply_merchandising(
	array(
		'seasonal' => array(
			'enabled'    => 'yes',
			'categories' => array( 'eid', 'wedding', 'festive' ),
		),
	),
	$merch_defaults
);
gj_operations_assert( array() === $replaced['seasonal']['categories'] && 'no' === $replaced['seasonal']['enabled'], 'owner settings replace a hardcoded campaign list' );

$campaign = gj_operations_sanitize_settings(
	array(
		'merchandising' => array(
			'seasonal'  => array(
				'enabled'    => 'yes',
				'heading'    => 'This season',
				'intro'      => 'Visit https://spam.test',
				'categories' => "Eid\nEid\nwedding\n!!!\nsummer\nwinter\nbridal\nformal\nextra",
			),
			'occasions' => array(
				'enabled' => 'yes',
				'heading' => 'By occasion',
				'terms'   => 'mehndi, baraat',
			),
			'colours'   => array(
				'enabled' => 'no',
				'heading' => 'By colour',
				'terms'   => 'gold',
			),
			'gifts'     => array(
				'enabled'    => 'yes',
				'heading'    => 'Gifts',
				'collection' => 'gift-sets',
				'bands'      => array(
					array(
						'label' => 'No prices',
						'min'   => '',
						'max'   => '',
					),
					array(
						'label' => 'Zero',
						'min'   => '0',
						'max'   => '5000',
					),
					array(
						'label' => 'Reversed',
						'min'   => '8000',
						'max'   => '2000',
					),
					array(
						'label'      => 'From the owner',
						'min'        => '2000',
						'max'        => '8000',
						'collection' => 'gift-sets',
					),
					array(
						'label' => 'Open top',
						'min'   => '9000',
						'max'   => '',
					),
					array(
						'label' => 'Open bottom',
						'min'   => '',
						'max'   => '1500',
					),
					array(
						'label' => 'Fourth',
						'min'   => '3000',
						'max'   => '4000',
					),
					array(
						'label' => 'Overflow',
						'min'   => '5000',
						'max'   => '6000',
					),
				),
			),
			'lookbooks' => array(
				'enabled' => 'yes',
				'pages'   => "spring-lookbook\n42\nspring-lookbook",
			),
		),
	)
);
gj_operations_assert( in_array( 'merchandising.seasonal.intro', $campaign['rejected'], true ), 'a campaign introduction with a web address is rejected' );
gj_operations_assert( in_array( 'merchandising.seasonal.categories.duplicate', $campaign['rejected'], true ), 'a repeated campaign slug is reported' );
gj_operations_assert( in_array( 'merchandising.seasonal.categories', $campaign['rejected'], true ), 'a campaign slug of symbols is reported' );
gj_operations_assert( in_array( 'merchandising.seasonal.categories.limit', $campaign['rejected'], true ), 'the campaign slug limit is reported' );
gj_operations_assert( array( 'eid', 'wedding', 'summer', 'winter', 'bridal', 'formal' ) === $campaign['settings']['merchandising']['seasonal']['categories'], 'six owner category slugs are stored' );
gj_operations_assert( array( 'mehndi', 'baraat' ) === $campaign['settings']['merchandising']['occasions']['terms'], 'owner occasion slugs are stored' );
gj_operations_assert( array( 'gold' ) === $campaign['settings']['merchandising']['colours']['terms'], 'a colour slug is kept while the section is off' );
gj_operations_assert( in_array( 'merchandising.gifts.bands.price', $campaign['rejected'], true ), 'a gift row with blank prices is not a band' );
gj_operations_assert( in_array( 'merchandising.gifts.bands', $campaign['rejected'], true ), 'a zero gift price is rejected' );
gj_operations_assert( in_array( 'merchandising.gifts.bands.order', $campaign['rejected'], true ), 'a reversed gift band is rejected' );
gj_operations_assert( in_array( 'merchandising.gifts.bands.limit', $campaign['rejected'], true ), 'the gift band limit is reported' );
gj_operations_assert( 4 === count( $campaign['settings']['merchandising']['gifts']['bands'] ), 'four priced gift bands are stored' );
gj_operations_assert( '2000' === $campaign['settings']['merchandising']['gifts']['bands'][0]['min'] && '8000' === $campaign['settings']['merchandising']['gifts']['bands'][0]['max'], 'an owner gift band keeps both bounds' );
gj_operations_assert( '9000' === $campaign['settings']['merchandising']['gifts']['bands'][1]['min'] && '' === $campaign['settings']['merchandising']['gifts']['bands'][1]['max'], 'a one-sided gift band keeps the blank side blank' );
gj_operations_assert( array( 'spring-lookbook' ) === $campaign['settings']['merchandising']['lookbooks']['pages'], 'a lookbook page slug is stored' );
gj_operations_assert( in_array( 'merchandising.lookbooks.pages', $campaign['rejected'], true ), 'a numeric lookbook value is not stored as a product id' );
gj_operations_assert( in_array( 'merchandising.lookbooks.pages.duplicate', $campaign['rejected'], true ), 'a repeated lookbook slug is reported' );

$campaign_again = gj_operations_sanitize_settings( $campaign['settings'] );
gj_operations_assert( $campaign_again['settings']['merchandising'] === $campaign['settings']['merchandising'], 'merchandising settings survive a second read' );
$published = gj_operations_public_merchandising( $campaign['settings'] );
gj_operations_assert( array( 'eid', 'wedding', 'summer', 'winter', 'bridal', 'formal' ) === $published['seasonal']['categories'], 'an enabled campaign publishes the saved categories' );
gj_operations_assert( array() === $published['colours']['terms'] && 'no' === $published['colours']['enabled'], 'a disabled colour collection is not published' );
gj_operations_assert( array( 'spring-lookbook' ) === $published['lookbooks']['pages'], 'an enabled lookbook publishes page slugs' );
foreach ( $published['gifts']['bands'] as $band ) {
	gj_operations_assert( '' !== $band['min'] || '' !== $band['max'], 'a published gift band has a price the owner entered' );
}
$guarded_campaign = gj_operations_merge_config( $raw, $campaign['settings'] );
gj_operations_assert( 'PKR' === $guarded_campaign['store']['currency'], 'merchandising cannot change currency' );
gj_operations_assert( '' === $guarded_campaign['whatsapp']['number'], 'merchandising cannot add a WhatsApp number' );
gj_operations_assert( 'cod' === $guarded_campaign['store']['payment_gateway'], 'merchandising cannot change the payment gateway' );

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
