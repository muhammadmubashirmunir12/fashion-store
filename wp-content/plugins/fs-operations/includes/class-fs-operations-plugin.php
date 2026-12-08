<?php
/**
 * Plugin bootstrap.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FS_Operations_Plugin {

	const OPTION = 'gj_operations_settings';

	/**
	 * Register feature hooks after WordPress has loaded plugins.
	 *
	 * @return void
	 */
	public static function boot() {
		static $did = false;
		if ( $did ) {
			return;
		}
		$did = true;

		load_plugin_textdomain( 'fs-operations', false, dirname( plugin_basename( FS_OPERATIONS_FILE ) ) . '/languages' );
		add_filter( 'gj_operations_homepage', array( __CLASS__, 'filter_homepage' ) );
		add_filter( 'gj_operations_merchandising', array( __CLASS__, 'filter_merchandising' ) );
		FS_Operations_Admin::init();
		FS_Operations_Seo::init();
		FS_Operations_Consent::init();
		FS_Operations_Tracking::init();
		FS_Operations_Print::init();
	}

	/**
	 * Sanitized settings. Missing options use the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings() {
		$stored = array();
		if ( function_exists( 'get_option' ) ) {
			$stored = get_option( self::OPTION, array() );
		}
		$clean = gj_operations_sanitize_settings( is_array( $stored ) ? $stored : array() );

		return $clean['settings'];
	}

	/**
	 * Overlay owner settings onto theme configuration.
	 *
	 * This callback must not call gj_config().
	 *
	 * @param mixed $raw Theme configuration.
	 * @return array<string, mixed>
	 */
	public static function filter_config( $raw ) {
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		$stored = array();
		if ( function_exists( 'get_option' ) ) {
			$stored = get_option( self::OPTION, array() );
		}
		$clean = gj_operations_sanitize_settings( is_array( $stored ) ? $stored : array() );

		return gj_operations_merge_config( $raw, $clean['settings'] );
	}

	/**
	 * Homepage promotion values for the storefront module.
	 *
	 * Storefront reads this with apply_filters( 'gj_operations_homepage', $defaults ).
	 * Empty saved values leave the storefront defaults in place.
	 *
	 * @param mixed $defaults Storefront defaults.
	 * @return array<string, string>
	 */
	public static function filter_homepage( $defaults ) {
		$settings = self::settings();
		$promo    = isset( $settings['promo'] ) && is_array( $settings['promo'] ) ? $settings['promo'] : array();

		return gj_operations_apply_homepage( $defaults, $promo );
	}

	/**
	 * Merchandising presentation for the storefront module.
	 *
	 * Storefront reads this with apply_filters( 'gj_operations_merchandising', $defaults ).
	 * Disabled sections and empty slug lists replace any list the caller passed in.
	 *
	 * @param mixed $defaults Caller defaults.
	 * @return array<string, mixed>
	 */
	public static function filter_merchandising( $defaults ) {
		return gj_operations_apply_merchandising( $defaults, self::settings() );
	}
}
