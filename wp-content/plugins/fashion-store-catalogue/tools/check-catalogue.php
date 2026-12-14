<?php
/**
 * Offline checks for catalogue discovery behaviour. WordPress is not loaded.
 *
 * Usage: php wp-content/plugins/fashion-store-catalogue/tools/check-catalogue.php
 *
 * @package Fashion_Store_Catalogue
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', dirname( $root, 3 ) . '/' );

require $root . '/includes/helpers.php';

$failures = array();

/**
 * Records a failed check.
 *
 * @param bool   $condition Condition.
 * @param string $message   Failure message.
 */
function fs_catalogue_check( $condition, $message ) {
	global $failures;
	if ( ! $condition ) {
		$failures[] = $message;
	}
}

$native = array(
	'menu_order' => 'Default sorting',
	'popularity' => 'Sort by popularity',
	'rating'     => 'Sort by average rating',
	'date'       => 'Sort by latest',
	'price'      => 'Sort by price: low to high',
	'price-desc' => 'Sort by price: high to low',
);
$extended = fs_catalogue_catalog_orderby_keys( $native );
foreach ( array_keys( $native ) as $key ) {
	fs_catalogue_check( isset( $extended[ $key ] ) && $extended[ $key ] === $native[ $key ], 'Sorting removed or changed ' . $key . '.' );
}
fs_catalogue_check( isset( $extended['title'], $extended['title-desc'] ), 'Name sorting keys are missing.' );

fs_catalogue_check( '#112233' === fs_catalogue_sanitize_swatch_colour( ' #112233 ' ), 'Hex swatch was rejected.' );
fs_catalogue_check( '#abc' === fs_catalogue_sanitize_swatch_colour( '#ABC' ), 'Short hex was not normalised.' );
fs_catalogue_check( '' === fs_catalogue_sanitize_swatch_colour( 'red' ), 'A named colour was accepted.' );
fs_catalogue_check( '' === fs_catalogue_sanitize_swatch_colour( 'Sterling Silver' ), 'A material name was accepted as a swatch.' );
fs_catalogue_check( '' === fs_catalogue_sanitize_swatch_colour( '#12345' ), 'An invalid hex colour was accepted.' );

fs_catalogue_check( 'out' === fs_catalogue_stock_badge_label_key( false, false, 0, 2 ), 'Out of stock was not labelled.' );
fs_catalogue_check( 'backorder' === fs_catalogue_stock_badge_label_key( false, true, 0, 2 ), 'Backorder was not labelled.' );
fs_catalogue_check( 'low' === fs_catalogue_stock_badge_label_key( true, false, 2, 2 ), 'Low stock was not labelled.' );
fs_catalogue_check( '' === fs_catalogue_stock_badge_label_key( true, false, 6, 2 ), 'In-stock product received a badge.' );
fs_catalogue_check( '' === fs_catalogue_stock_badge_label_key( true, false, null, 2 ), 'Unmanaged stock received a low-stock badge.' );

fs_catalogue_check( '' === fs_catalogue_preferred_owner_text( '   ', '' ), 'Empty owner text invented a fact.' );
fs_catalogue_check( 'Cotton lawn' === fs_catalogue_preferred_owner_text( 'Cotton lawn', 'Shop default' ), 'Product text lost to the shop default.' );
fs_catalogue_check( 'Shop default' === fs_catalogue_preferred_owner_text( '', 'Shop default' ), 'Shop default was ignored.' );
fs_catalogue_check( '' === fs_catalogue_preferred_owner_text( '<p> </p>', '<p></p>' ), 'Empty HTML was treated as a measurement.' );
fs_catalogue_check( fs_catalogue_image_url_is_photograph( 'https://shop.example/wp-content/uploads/kurta.jpg' ), 'A product photograph was rejected.' );
fs_catalogue_check( ! fs_catalogue_image_url_is_photograph( 'https://shop.example/wp-content/uploads/woocommerce-placeholder.webp' ), 'The WooCommerce placeholder was treated as a photograph.' );
fs_catalogue_check( ! fs_catalogue_image_url_is_photograph( '' ), 'An empty image address was treated as a photograph.' );

fs_catalogue_check( fs_catalogue_guide_applies( array( 'womens-clothing', 'garments' ), 'garment' ), 'Garment guide missed the garments branch.' );
fs_catalogue_check( ! fs_catalogue_guide_applies( array( 'rings', 'jewellery' ), 'garment' ), 'A ring inherited the garment guide.' );
fs_catalogue_check( fs_catalogue_guide_applies( array( 'rings' ), 'ring' ), 'Ring guide missed the rings category.' );
fs_catalogue_check( fs_catalogue_guide_applies( array( 'bangles' ), 'bangle' ), 'Bangle guide missed the bangles category.' );
fs_catalogue_check( ! fs_catalogue_guide_applies( array( 'bracelets' ), 'bangle' ), 'A bracelet inherited the bangle guide.' );

fs_catalogue_check(
	fs_catalogue_wishlist_item_is_safe(
		array(
			'id'    => 12,
			'url'   => 'https://shop.example/product/demo/',
			'image' => 'https://shop.example/photo.jpg',
		)
	),
	'A normal wishlist item was rejected.'
);
fs_catalogue_check(
	! fs_catalogue_wishlist_item_is_safe(
		array(
			'id'  => 12,
			'url' => 'javascript:alert(1)',
		)
	),
	'A javascript wishlist URL was accepted.'
);
fs_catalogue_check( ! fs_catalogue_wishlist_item_is_safe( array( 'id' => 0, 'url' => 'https://shop.example/' ) ), 'A zero product id was accepted.' );

$sku_terms = fs_catalogue_search_terms_for_sku( array( 'DEMO-JW-RING-001', '-secret', str_repeat( 'a', 81 ), 14 ) );
fs_catalogue_check( array( 'DEMO-JW-RING-001', '14' ) === $sku_terms['positive'], 'SKU search dropped a usable term.' );
fs_catalogue_check( array( 'secret' ) === $sku_terms['negative'], 'SKU search missed an exclusion.' );
fs_catalogue_check( array() === fs_catalogue_search_terms_for_sku( 'DEMO-JW-RING-001' )['positive'], 'A raw string was treated as search terms.' );

$name_search = " AND (((wp_posts.post_title LIKE '%Earrings%') OR (wp_posts.post_excerpt LIKE '%Earrings%') OR (wp_posts.post_content LIKE '%Earrings%'))) AND (wp_posts.post_password = '') ";
$with_sku    = fs_catalogue_insert_sku_search_sql( $name_search, "wp_posts.ID IN (SELECT 1) OR wp_posts.ID IN (SELECT 2)" );
fs_catalogue_check( false !== strpos( $with_sku, "post_title LIKE '%Earrings%'" ), 'SKU search removed the name match.' );
fs_catalogue_check( false !== strpos( $with_sku, 'post_password' ), 'SKU search removed the password condition.' );
fs_catalogue_check( false !== strpos( $with_sku, 'OR (wp_posts.ID IN (SELECT 1) OR wp_posts.ID IN (SELECT 2))' ), 'SKU search was not added beside the name match.' );
fs_catalogue_check( $name_search === fs_catalogue_insert_sku_search_sql( $name_search, '' ), 'An empty SKU clause changed the name search.' );
$already = fs_catalogue_insert_sku_search_sql( " AND ((meta_key = '_sku')) ", 'wp_posts.ID IN (SELECT 1)' );
fs_catalogue_check( false === strpos( $already, 'SELECT 1' ), 'SKU search was inserted twice.' );

$home = 'http://127.0.0.1:8082/';
$cart = fs_catalogue_build_add_to_cart_url( $home, 65 );
fs_catalogue_check( 'http://127.0.0.1:8082/?add-to-cart=65' === $cart, 'Add to cart URL was not the storefront home. Got ' . $cart );
fs_catalogue_check( fs_catalogue_add_to_cart_url_is_safe( $cart, $home ), 'The storefront add-to-cart URL failed validation.' );
fs_catalogue_check( '' === fs_catalogue_build_add_to_cart_url( 'javascript:alert(1)', 65 ), 'A script home URL produced an add-to-cart link.' );
fs_catalogue_check( '' === fs_catalogue_build_add_to_cart_url( $home, 0 ), 'Product 0 received an add-to-cart URL.' );
fs_catalogue_check( ! fs_catalogue_add_to_cart_url_is_safe( 'https://evil.example/?add-to-cart=65', $home ), 'An off-site add-to-cart URL was accepted.' );
fs_catalogue_check( ! fs_catalogue_add_to_cart_url_is_safe( 'http://127.0.0.1:8082/?add-to-cart=65%27', $home ), 'A non-numeric add-to-cart id was accepted.' );
fs_catalogue_check( fs_catalogue_root_relative_add_to_cart_url_is_safe( '/?add-to-cart=65' ), 'A root-relative add-to-cart URL was rejected.' );
fs_catalogue_check( ! fs_catalogue_root_relative_add_to_cart_url_is_safe( '//evil.example/?add-to-cart=65' ), 'A protocol-relative add-to-cart URL was accepted.' );
fs_catalogue_check( ! fs_catalogue_root_relative_add_to_cart_url_is_safe( '/shop/?add-to-cart=javascript:1' ), 'A script add-to-cart id was accepted.' );
$subdir = fs_catalogue_build_add_to_cart_url( 'https://shop.example/store/', 12 );
fs_catalogue_check( 'https://shop.example/store/?add-to-cart=12' === $subdir, 'A subdirectory storefront lost its path. Got ' . $subdir );
$variation_url = fs_catalogue_build_add_to_cart_url(
	$home,
	10,
	array(
		'variation_id'        => 11,
		'attribute_pa_size'   => 's',
		'attribute_pa_colour' => 'maroon',
		'evil'                => 'javascript:alert(1)',
	)
);
fs_catalogue_check( false !== strpos( $variation_url, 'add-to-cart=10' ), 'Variation add to cart lost the parent product.' );
fs_catalogue_check( false !== strpos( $variation_url, 'variation_id=11' ), 'Variation add to cart lost the variation.' );
fs_catalogue_check( false !== strpos( $variation_url, 'attribute_pa_size=s' ), 'Variation add to cart lost the size.' );
fs_catalogue_check( false !== strpos( $variation_url, 'attribute_pa_colour=maroon' ), 'Variation add to cart lost the colour.' );
fs_catalogue_check( false === strpos( $variation_url, 'evil' ) && false === strpos( $variation_url, 'javascript' ), 'Variation add to cart accepted an extra parameter.' );
fs_catalogue_check( fs_catalogue_add_to_cart_url_is_safe( $variation_url, $home ), 'The variation add-to-cart URL failed validation.' );

require $root . '/includes/data-attributes.php';
$definitions = fs_catalogue_attribute_definitions();
foreach ( array( 'Black', 'Gold', 'Rose Gold', 'Grey', 'Lavender' ) as $colour_name ) {
	fs_catalogue_check( isset( $definitions['colour']['terms'] ) && in_array( $colour_name, $definitions['colour']['terms'], true ), 'Colour classification lost ' . $colour_name . '.' );
}
foreach ( array( 'Mehndi', 'Barat', 'Walima', 'Nikah', 'Eid', 'Office', 'Party', 'Everyday' ) as $occasion_name ) {
	fs_catalogue_check( isset( $definitions['occasion']['terms'] ) && in_array( $occasion_name, $definitions['occasion']['terms'], true ), 'Occasion attribute lost ' . $occasion_name . '.' );
}

$plugin_file = file_get_contents( $root . '/fashion-store-catalogue.php' );
foreach ( array( 'class-fs-catalogue-sorting.php', 'class-fs-catalogue-swatches.php', 'class-fs-catalogue-facts.php', 'class-fs-catalogue-wishlist.php', 'class-fs-catalogue-recent.php', 'class-fs-catalogue-preview.php', 'class-fs-catalogue-badges.php', 'class-fs-catalogue-merchandising.php', 'class-fs-catalogue-search.php' ) as $file ) {
	fs_catalogue_check( false !== strpos( $plugin_file, $file ), 'Plugin bootstrap does not load ' . $file . '.' );
}

$storefront = file_get_contents( $root . '/includes/class-fs-catalogue-storefront.php' );
foreach ( array( 'WC_Widget_Product_Search', 'WC_Widget_Layered_Nav', 'WC_Widget_Price_Filter', 'wc-product-gallery-zoom', 'wc-product-gallery-lightbox', 'wc-product-gallery-slider' ) as $needle ) {
	fs_catalogue_check( false !== strpos( $storefront, $needle ), 'Storefront lost ' . $needle . '.' );
}

$installer = file_get_contents( $root . '/includes/class-fs-catalogue-installer.php' );
fs_catalogue_check( false === strpos( $installer, 'wp_insert_post' ), 'Installer gained product creation.' );
fs_catalogue_check( false !== strpos( $installer, "'woocommerce_manage_stock'" ), 'Stock management setting is missing.' );
fs_catalogue_check( false !== strpos( $installer, "'PKR'" ), 'PKR currency setting is missing.' );
fs_catalogue_check( false === strpos( $installer, 'wc_update_attribute' ), 'Installer still overwrites an existing attribute.' );

$sample = $root . '/import/sample-products-DEMONSTRATION.csv';
$handle = fopen( $sample, 'rb' );
fs_catalogue_check( false !== $handle, 'Sample CSV could not be opened.' );
$header = false !== $handle ? fgetcsv( $handle ) : array();
if ( is_array( $header ) && isset( $header[0] ) ) {
	$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $header[0] );
}
$owner_columns = array(
	'meta:fs_catalogue_fabric',
	'meta:fs_catalogue_pieces',
	'meta:fs_catalogue_stitching',
	'meta:fs_catalogue_dimensions',
	'meta:fs_catalogue_inclusions',
	'meta:fs_catalogue_size_spec',
	'meta:fs_catalogue_care',
	'meta:fs_catalogue_base_metal',
	'meta:fs_catalogue_finish',
	'meta:fs_catalogue_stone',
	'meta:fs_catalogue_jewellery_dimensions',
	'meta:fs_catalogue_jewellery_weight',
	'meta:fs_catalogue_closure',
	'meta:fs_catalogue_set_contents',
	'meta:fs_catalogue_garment_guide',
	'meta:fs_catalogue_ring_guide',
	'meta:fs_catalogue_bangle_guide',
);
foreach ( array_merge( array( 'Upsells', 'Cross-sells', 'Images', 'meta:fs_catalogue_data', 'Attribute 1 name' ), $owner_columns ) as $column ) {
	fs_catalogue_check( is_array( $header ) && in_array( $column, $header, true ), 'Sample CSV is missing ' . $column . '.' );
}

$rows = 0;
if ( false !== $handle ) {
	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		if ( array( null ) === $row || ! is_array( $header ) ) {
			continue;
		}
		++$rows;
		$data = array();
		foreach ( $header as $index => $column ) {
			$data[ $column ] = isset( $row[ $index ] ) ? $row[ $index ] : '';
		}
		fs_catalogue_check( isset( $data['meta:fs_catalogue_data'] ) && 'demonstration' === $data['meta:fs_catalogue_data'], 'A sample row is not marked demonstration.' );
		fs_catalogue_check( isset( $data['Images'] ) && '' === $data['Images'], 'A sample row has an image.' );
		fs_catalogue_check( isset( $data['Attribute 4 name'] ) && '' === $data['Attribute 4 name'], 'A sample row assigned an occasion.' );
		if ( isset( $data['SKU'] ) && 'DEMO-GAR-MEN-001' === $data['SKU'] ) {
			fs_catalogue_check( isset( $data['Cross-sells'] ) && false !== strpos( $data['Cross-sells'], 'DEMO-JW-SET-001' ), 'The demonstration garment no longer links to the jewellery set.' );
		}
		foreach ( $owner_columns as $column ) {
			fs_catalogue_check( isset( $data[ $column ] ) && '' === $data[ $column ], 'Sample row invented ' . $column . '.' );
		}
	}
	fclose( $handle );
}
fs_catalogue_check( 19 === $rows, 'Sample CSV no longer has 19 data rows.' );

$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $iterator as $file ) {
	if ( 'php' !== $file->getExtension() || 'check-catalogue.php' === $file->getFilename() ) {
		continue;
	}
	$source = file_get_contents( $file->getPathname() );
	foreach ( array( 'eval(', 'shell_exec', 'passthru(', 'base64_decode', 'extends WC_Payment_Gateway' ) as $needle ) {
		fs_catalogue_check( false === strpos( $source, $needle ), 'Forbidden ' . $needle . ' in ' . $file->getPathname() );
	}
}

if ( array() !== $failures ) {
	fwrite( STDERR, implode( PHP_EOL, $failures ) . PHP_EOL );
	exit( 1 );
}

echo 'OK catalogue checks.' . PHP_EOL;
exit( 0 );
