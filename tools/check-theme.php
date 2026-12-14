<?php
/**
 * Contract checks for the child theme. WordPress is not required.
 *
 * Usage: php tools/check-theme.php
 *
 * @package Garments_Jewellery
 */

$root  = dirname( __DIR__ );
$theme = $root . '/wp-content/themes/astra-child';
$failures = array();

function gj_check( $condition, $message ) {
	global $failures;
	if ( ! $condition ) {
		$failures[] = $message;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Stand-in so configuration can load outside WordPress.
	 *
	 * @param string $hook  Hook name.
	 * @param mixed  $value Value passed to the filter.
	 * @return mixed
	 */
	function apply_filters( $hook, $value ) {
		unset( $hook );
		return $value;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Stand-in so modules can register hooks outside WordPress.
	 *
	 * @return bool
	 */
	function add_action() {
		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * Stand-in so modules can register hooks outside WordPress.
	 *
	 * @return bool
	 */
	function add_filter() {
		return true;
	}
}

define( 'ABSPATH', $root . '/' );
define( 'GJ_THEME_VERSION', '1.0.0' );
define( 'GJ_THEME_DIR', $theme );
define( 'GJ_THEME_URI', 'https://example.com/wp-content/themes/astra-child' );
define( 'GJ_TEXT_DOMAIN', 'garments-jewellery' );

require $theme . '/inc/helpers.php';
require $theme . '/inc/assets.php';
require $theme . '/inc/template-router.php';
require $theme . '/inc/module-loader.php';

$style = file_get_contents( $theme . '/style.css' );
gj_check( false !== strpos( $style, 'Theme Name: Garments & Jewellery' ), 'style.css is missing the theme name.' );
gj_check( false !== strpos( $style, 'Template: astra' ), 'style.css must use Template: astra.' );
gj_check( false !== strpos( $style, 'Text Domain: garments-jewellery' ), 'style.css text domain is wrong.' );
gj_check( false !== strpos( $style, 'Requires PHP: 7.4' ), 'style.css must require PHP 7.4.' );

$functions = file_get_contents( $theme . '/functions.php' );
foreach ( array( 'gj_register_setup();', 'gj_register_assets();', 'gj_register_template_router();', 'gj_register_module_loader();' ) as $call ) {
	gj_check( false !== strpos( $functions, $call ), 'functions.php does not call ' . $call );
}

gj_check( 'Garments & Jewellery' === gj_config( 'brand.name' ), 'Brand name was not loaded from config.' );
gj_check( 'PKR' === gj_config( 'store.currency' ), 'Store currency must be PKR.' );
gj_check( 'cod' === gj_config( 'store.payment_gateway' ), 'Store payment gateway must be cash on delivery.' );
gj_check( '' === gj_config( 'business.email', 'missing' ), 'Business email must stay empty until the business provides it.' );
gj_check( '' === gj_config( 'business.phone', 'missing' ), 'Business phone must stay empty until the business provides it.' );
gj_check( '' === gj_config( 'business.address', 'missing' ), 'Business address must stay empty until the business provides it.' );
gj_check( '' === gj_config( 'whatsapp.number', 'missing' ), 'Theme WhatsApp number must stay empty. Fashion Store Checkout stores the live number.' );
gj_check( '' === gj_whatsapp_number(), 'WhatsApp number must stay empty until Fashion Store Checkout stores one.' );
gj_check( gj_file_is_readable( $theme . '/modules/storefront/templates/front-page.php' ), 'Storefront front page is missing.' );

foreach ( array( 'catalog', 'checkout', 'whatsapp' ) as $gj_frozen_module ) {
	$gj_frozen_source = file_get_contents( $theme . '/modules/' . $gj_frozen_module . '/module.php' );
	gj_check( false === strpos( $gj_frozen_source, 'add_action' ), $gj_frozen_module . ' module must stay a no-op.' );
	gj_check( false === strpos( $gj_frozen_source, 'add_filter' ), $gj_frozen_module . ' module must stay a no-op.' );
}
gj_check( '' === gj_whatsapp_url(), 'An empty WhatsApp number must hide the link.' );
gj_check(
	'https://wa.me/923001112233?text=Hi%20there' === gj_build_whatsapp_url( '+92 300 1112233', 'Hi there' ),
	'WhatsApp URL format is wrong.'
);
gj_check( '' === gj_build_whatsapp_url( '+', '' ), 'A number with no digits must not build a URL.' );
gj_check( '#8c6a3d' === gj_sanitize_css_color( '#8C6A3D' ), 'Hex colours should be normalised.' );
gj_check( '' === gj_sanitize_css_color( 'red' ), 'Named colours must be rejected.' );
gj_check( '' === gj_sanitize_css_color( '#12345' ), 'Invalid hex colours must be rejected.' );

$public = gj_public_config();
gj_check( 'Garments & Jewellery' === $public['brandName'], 'Public config is missing the brand name.' );
gj_check( '' === $public['whatsappUrl'], 'Public config exposed a WhatsApp URL without a number.' );
gj_check( false !== strpos( gj_whatsapp_product_message( '<b>Gold Ring</b>', 'https://example.com/ring' ), 'Gold Ring' ), 'Product message dropped the product name.' );
gj_check( false !== strpos( gj_whatsapp_product_message( 'Gold Ring', 'javascript:alert(1)' ), 'Gold Ring' ), 'Product message must still include the name.' );
gj_check( false === strpos( gj_whatsapp_product_message( 'Gold Ring', 'javascript:alert(1)' ), 'javascript:' ), 'Product message accepted a javascript URL.' );

$css = gj_design_token_css();
foreach ( array( '--gj-color-primary:#1c1917', '--gj-color-accent:#8c6a3d', '--gj-color-background:#f6f3ee', '--gj-color-text:#292524' ) as $declaration ) {
	gj_check( false !== strpos( $css, $declaration ), 'Design tokens are missing ' . $declaration );
}

gj_check( '' === gj_module_path( '../catalog' ), 'Module paths must reject traversal.' );
gj_check( '' === gj_module_uri( 'catalog/../inc' ), 'Module URIs must reject traversal.' );
gj_check( 20 === gj_module_hook_priority( 'catalog' ), 'Catalog priority changed.' );
gj_check( 60 === gj_module_hook_priority( 'whatsapp' ), 'WhatsApp priority changed.' );
gj_check( 80 === gj_module_hook_priority( 'unknown' ), 'Unknown modules need a fallback priority.' );

$priorities = array();
foreach ( gj_module_registry() as $slug => $module ) {
	gj_check( ! in_array( $module['priority'], $priorities, true ), 'Hook priority is duplicated for ' . $slug );
	$priorities[] = $module['priority'];
	$file = gj_module_path( $slug ) . '/module.php';
	gj_check( gj_file_is_readable( $file ), 'Missing module entry ' . $slug );
	$source = gj_file_is_readable( $file ) ? file_get_contents( $file ) : '';
	gj_check( false !== strpos( $source, 'function gj_' . $slug . '_register(' ), $slug . ' is missing its register function.' );
}

gj_check( 'checkout' === gj_wc_template_owner( 'cart/cart.php' ), 'Cart templates belong to checkout.' );
gj_check( 'checkout' === gj_wc_template_owner( 'checkout/form-checkout.php' ), 'Checkout templates belong to checkout.' );
gj_check( 'storefront' === gj_wc_template_owner( 'content-product.php' ), 'Product cards belong to storefront.' );
gj_check( 'storefront' === gj_wc_template_owner( 'single-product/price.php' ), 'Single product parts belong to storefront.' );
gj_check( '' === gj_wc_template_owner( 'emails/customer-note.php' ), 'Email templates stay in WooCommerce.' );

$original = $theme . '/index.php';
gj_check( $original === gj_locate_woocommerce_template( $original, 'emails/customer-note.php' ), 'Email lookup changed the template.' );
gj_check( $original === gj_locate_woocommerce_template( $original, '../wp-config.php' ), 'Template lookup allowed traversal.' );
gj_check( $original === gj_locate_woocommerce_template( $original, 'content-product.php' ), 'A missing override must keep the WooCommerce template.' );

gj_load_modules();
gj_check( array( 'catalog', 'content', 'storefront', 'checkout', 'whatsapp' ) === gj_loaded_modules(), 'Loader did not load the five modules in order.' );

$dangerous = array( 'eval(', 'shell_exec', 'passthru(', 'base64_decode', 'create_function', 'mysql_query', '$_REQUEST', 'DB_PASSWORD', 'AUTH_KEY' );
$iterator  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $theme, FilesystemIterator::SKIP_DOTS ) );
foreach ( $iterator as $file ) {
	if ( 'php' !== $file->getExtension() ) {
		continue;
	}

	$path   = $file->getPathname();
	$source = file_get_contents( $path );
	$name   = basename( $path );
	$silence = ( 'index.php' === $name && false !== strpos( $source, 'Silence is golden.' ) && false === strpos( $source, 'function ' ) );

	if ( ! $silence ) {
		gj_check( false !== strpos( $source, "defined( 'ABSPATH' ) || exit;" ), 'Missing ABSPATH guard in ' . $path );
	}

	foreach ( $dangerous as $needle ) {
		gj_check( false === strpos( $source, $needle ), 'Forbidden ' . $needle . ' in ' . $path );
	}

	if ( false !== strpos( $path, DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR ) && 'index.php' !== $name ) {
		gj_check( false === strpos( $source, '../' ), 'Module file escapes its directory: ' . $path );
		gj_check( false === strpos( $source, 'extends WC_Payment_Gateway' ), 'Custom payment gateway found in ' . $path );
	}
}

$php_files = array();
$lint_roots = array(
	$theme,
	$root . '/tools',
	$root . '/wp-content/plugins/fs-checkout',
	$root . '/wp-content/plugins/fashion-store-catalogue',
	$root . '/wp-content/plugins/fs-operations',
);
foreach ( $lint_roots as $lint_root ) {
	$lint_files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $lint_root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $lint_files as $file ) {
		if ( 'php' === $file->getExtension() ) {
			$php_files[] = $file->getPathname();
		}
	}
}

foreach ( $php_files as $path ) {
	$output = array();
	$code   = 0;
	exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $path ), $output, $code );
	gj_check( 0 === $code, 'PHP lint failed for ' . $path . ' ' . implode( ' ', $output ) );
}

if ( array() !== $failures ) {
	fwrite( STDERR, implode( PHP_EOL, $failures ) . PHP_EOL );
	exit( 1 );
}

echo 'OK ' . count( $php_files ) . ' PHP files linted.' . PHP_EOL;
exit( 0 );
