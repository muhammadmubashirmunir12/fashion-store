<?php
/**
 * Allow-list and loader for feature modules.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Modules that may load, in hook-priority order.
 *
 * A directory under modules/ is ignored until it is added here.
 *
 * @return array<string, array<string, int|string>>
 */
function gj_module_registry() {
	return array(
		'catalog'    => array(
			'owner'    => 'catalog',
			'label'    => 'Catalog',
			'priority' => 20,
		),
		'content'    => array(
			'owner'    => 'content',
			'label'    => 'Content',
			'priority' => 30,
		),
		'storefront' => array(
			'owner'    => 'storefront',
			'label'    => 'Storefront',
			'priority' => 40,
		),
		'checkout'   => array(
			'owner'    => 'checkout',
			'label'    => 'Checkout',
			'priority' => 50,
		),
		'whatsapp'   => array(
			'owner'    => 'whatsapp',
			'label'    => 'WhatsApp',
			'priority' => 60,
		),
	);
}

/**
 * Shared hook priority for a module.
 *
 * @param string $slug Module slug.
 * @return int
 */
function gj_module_hook_priority( $slug ) {
	$registry = gj_module_registry();
	if ( isset( $registry[ $slug ]['priority'] ) ) {
		return (int) $registry[ $slug ]['priority'];
	}

	return 80;
}

/**
 * Record or return modules whose entry file was loaded.
 *
 * @param string|null $slug Slug to record. Null returns the list.
 * @return string[]
 */
function gj_loaded_modules( $slug = null ) {
	static $loaded = array();

	if ( is_string( $slug ) && '' !== $slug ) {
		$loaded[] = $slug;
	}

	return $loaded;
}

/**
 * Load each allow-listed module once.
 */
function gj_load_modules() {
	static $did = false;

	if ( $did ) {
		return;
	}
	$did = true;

	foreach ( array_keys( gj_module_registry() ) as $slug ) {
		$base = gj_module_path( $slug );
		if ( '' === $base ) {
			continue;
		}

		$file = $base . '/module.php';
		if ( ! gj_file_is_readable( $file ) ) {
			continue;
		}

		require_once $file;
		gj_loaded_modules( $slug );
	}
}

/**
 * Register loader hooks and load modules.
 */
function gj_register_module_loader() {
	add_action( 'admin_notices', 'gj_notice_missing_modules' );
	gj_load_modules();
}

/**
 * Warn an administrator when an allow-listed module file is missing.
 */
function gj_notice_missing_modules() {
	if ( ! current_user_can( 'switch_themes' ) ) {
		return;
	}

	$missing = array();
	foreach ( array_keys( gj_module_registry() ) as $slug ) {
		$base = gj_module_path( $slug );
		if ( '' === $base || ! gj_file_is_readable( $base . '/module.php' ) ) {
			$missing[] = $slug;
		}
	}

	if ( array() === $missing ) {
		return;
	}

	$message = sprintf(
		/* translators: %s: comma-separated module slugs. */
		__( 'Garments & Jewellery is missing module files: %s', 'garments-jewellery' ),
		implode( ', ', $missing )
	);

	echo '<div class="notice notice-warning"><p>' . esc_html( $message ) . '</p></div>';
}
