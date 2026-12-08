<?php
/**
 * Recently viewed products, using WooCommerce's product-id cookie.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Records and lists products opened in this browser.
 */
class FS_Catalogue_Recent {

	const COOKIE = 'woocommerce_recently_viewed';

	/**
	 * Registers tracking and the product-page list.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'track' ), 20 );
		add_action( 'woocommerce_after_single_product', array( __CLASS__, 'render' ), 12 );
	}

	/**
	 * Whether the merchant has left recently viewed on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return 'yes' === get_option( 'fs_catalogue_track_recently_viewed', 'yes' ) && fs_catalogue_feature_enabled( 'recently_viewed' );
	}

	/**
	 * Stores the current product id in WooCommerce's recently viewed cookie.
	 */
	public static function track() {
		if ( ! self::enabled() || ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wc_setcookie' ) ) {
			return;
		}

		$product_id = absint( get_queried_object_id() );
		if ( $product_id < 1 ) {
			return;
		}

		$viewed = self::ids();
		$viewed = array_values( array_diff( $viewed, array( $product_id ) ) );
		$viewed[] = $product_id;
		if ( count( $viewed ) > 15 ) {
			$viewed = array_slice( $viewed, -15 );
		}

		wc_setcookie( self::COOKIE, implode( '|', $viewed ) );
	}

	/**
	 * Lists up to four earlier products.
	 */
	public static function render() {
		if ( ! self::enabled() || ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$current = absint( get_queried_object_id() );
		$ids     = array_values( array_diff( self::ids(), array( $current ) ) );
		$ids     = array_slice( array_reverse( $ids ), 0, 4 );
		if ( ! $ids ) {
			return;
		}

		$previous_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
		$query            = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'post__in'               => $ids,
				'orderby'                => 'post__in',
				'posts_per_page'         => 4,
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => true,
			)
		);

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();
			return;
		}

		echo '<section class="fs-catalogue-recent" aria-label="' . esc_attr__( 'Recently viewed', 'fashion-store-catalogue' ) . '">';
		echo '<h2>' . esc_html__( 'Recently viewed', 'fashion-store-catalogue' ) . '</h2>';
		echo '<p>' . esc_html__( 'Products opened in this browser, stored as product numbers in a first-party WooCommerce cookie.', 'fashion-store-catalogue' ) . '</p>';

		wc_set_loop_prop( 'name', 'recently-viewed' );
		wc_set_loop_prop( 'columns', 4 );
		woocommerce_product_loop_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			wc_get_template_part( 'content', 'product' );
		}
		woocommerce_product_loop_end();
		echo '</section>';

		wp_reset_postdata();
		if ( $previous_product instanceof WC_Product ) {
			$GLOBALS['product'] = $previous_product;
		}
	}

	/**
	 * Product ids from the cookie.
	 *
	 * @return array<int,int>
	 */
	private static function ids() {
		if ( empty( $_COOKIE[ self::COOKIE ] ) ) {
			return array();
		}

		$raw = wp_unslash( $_COOKIE[ self::COOKIE ] );
		return array_values( array_filter( wp_parse_id_list( explode( '|', (string) $raw ) ) ) );
	}
}
