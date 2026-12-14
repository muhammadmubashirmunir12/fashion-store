<?php
/**
 * Related products, cross-sells, and native reviews.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce merchandising settings that stay on core hooks.
 */
class FS_Catalogue_Merchandising {

	/**
	 * Registers merchandising hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_related_posts_relate_by_category', '__return_true' );
		add_filter( 'woocommerce_product_related_posts_relate_by_tag', '__return_true' );
		add_filter( 'woocommerce_output_related_products_args', array( __CLASS__, 'related_args' ) );
		add_filter( 'woocommerce_cross_sells_total', array( __CLASS__, 'linked_total' ) );
		add_filter( 'woocommerce_upsells_total', array( __CLASS__, 'linked_total' ) );
	}

	/**
	 * Related products stay on WooCommerce's query, capped at four.
	 *
	 * @param array<string,mixed> $args Query args.
	 * @return array<string,mixed>
	 */
	public static function related_args( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}

	/**
	 * Caps WooCommerce upsells and cross-sells at four.
	 *
	 * Those IDs are the owner's Linked Products, including a garment linked to jewellery.
	 * This does not build another recommendation list.
	 *
	 * @return int
	 */
	public static function linked_total() {
		return 4;
	}

	/**
	 * Turns on WooCommerce reviews and star ratings without creating reviews.
	 */
	public static function enable_reviews() {
		update_option( 'woocommerce_enable_reviews', 'yes' );
		update_option( 'woocommerce_enable_review_rating', 'yes' );
	}
}
