<?php
/**
 * Wishlist stored in the visitor's browser.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Local wishlist. The server does not receive the saved list.
 */
class FS_Catalogue_Wishlist {

	/**
	 * Registers the shortcode and product buttons.
	 */
	public static function init() {
		add_shortcode( 'fs_catalogue_wishlist', array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'button' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'button' ), 35 );
	}

	/**
	 * Wishlist page body. The browser fills the list.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$html  = '<div class="fs-catalogue-wishlist" data-fs-wishlist-list>';
		$html .= '<p>' . esc_html__( 'Saved only in this browser. The shop does not receive or store this list.', 'fashion-store-catalogue' ) . '</p>';
		$html .= '<p data-fs-wishlist-empty>' . esc_html__( 'No saved products yet.', 'fashion-store-catalogue' ) . '</p>';
		$html .= '<ul class="fs-catalogue-wishlist-items" data-fs-wishlist-items></ul>';
		$html .= '</div>';
		return $html;
	}

	/**
	 * Save button for the current product.
	 */
	public static function button() {
		if ( ! fs_catalogue_feature_enabled( 'wishlist' ) ) {
			return;
		}
		if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'gj_storefront_save_control' ) ) {
			return;
		}
		echo self::markup( self::current_product() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Save button markup.
	 *
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public static function markup( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
			return '';
		}

		$image = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
		$html  = '<button type="button" class="button fs-catalogue-wishlist-toggle" data-product-id="' . esc_attr( (string) $product->get_id() ) . '" data-name="' . esc_attr( $product->get_name() ) . '" data-url="' . esc_url( $product->get_permalink() ) . '" data-image="' . esc_url( $image ? $image : '' ) . '">';
		$html .= esc_html__( 'Save', 'fashion-store-catalogue' );
		$html .= '</button>';
		return $html;
	}

	/**
	 * Product for the current loop or single view.
	 *
	 * @return WC_Product|null
	 */
	private static function current_product() {
		$product = wc_get_product( get_the_ID() );
		if ( $product instanceof WC_Product ) {
			return $product;
		}
		global $product;
		return $product instanceof WC_Product ? $product : null;
	}
}
