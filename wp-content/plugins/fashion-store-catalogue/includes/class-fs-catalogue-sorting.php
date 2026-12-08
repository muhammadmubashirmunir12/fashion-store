<?php
/**
 * Shop sorting. Name order is added beside WooCommerce's own options.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Catalogue ordering dropdown.
 */
class FS_Catalogue_Sorting {

	/**
	 * Registers sorting hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_catalog_orderby', array( __CLASS__, 'extend_orderby' ) );
		add_filter( 'woocommerce_default_catalog_orderby_options', array( __CLASS__, 'extend_orderby' ) );
	}

	/**
	 * Adds A–Z and Z–A name sorting.
	 *
	 * @param mixed $options Existing options.
	 * @return array<string,string>
	 */
	public static function extend_orderby( $options ) {
		$options = fs_catalogue_catalog_orderby_keys( is_array( $options ) ? $options : array() );
		$options['title']      = __( 'Sort by name: A to Z', 'fashion-store-catalogue' );
		$options['title-desc'] = __( 'Sort by name: Z to A', 'fashion-store-catalogue' );
		return $options;
	}
}
