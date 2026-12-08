<?php
/**
 * Public product summary for a quick preview dialog.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lightweight preview. Variable products link through to the product page.
 */
class FS_Catalogue_Preview {

	/**
	 * Registers the preview button and the public read endpoint.
	 */
	public static function init() {
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'button' ), 21 );
		add_action( 'wp_ajax_fs_catalogue_preview', array( __CLASS__, 'respond' ) );
		add_action( 'wp_ajax_nopriv_fs_catalogue_preview', array( __CLASS__, 'respond' ) );
	}

	/**
	 * Preview button on product cards.
	 */
	public static function button() {
		if ( ! fs_catalogue_feature_enabled( 'quick_preview' ) ) {
			return;
		}
		$product = wc_get_product( get_the_ID() );
		echo self::markup( $product instanceof WC_Product ? $product : null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Preview button markup.
	 *
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public static function markup( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
			return '';
		}

		return '<button type="button" class="button fs-catalogue-preview-open" data-product-id="' . esc_attr( (string) $product->get_id() ) . '">' . esc_html__( 'Quick preview', 'fashion-store-catalogue' ) . '</button>';
	}

	/**
	 * Returns public product fields. Nothing is written.
	 */
	public static function respond() {
		$product_id = isset( $_GET['product_id'] ) ? absint( wp_unslash( $_GET['product_id'] ) ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
			wp_send_json_error(
				array(
					'message' => __( 'That product is not available.', 'fashion-store-catalogue' ),
				),
				404
			);
		}

		$images = array();
		$ids    = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
		foreach ( array_slice( $ids, 0, 6 ) as $attachment_id ) {
			$url = wp_get_attachment_image_url( (int) $attachment_id, 'woocommerce_single' );
			if ( $url ) {
				$images[] = esc_url_raw( $url );
			}
		}

		$cart_url = '';
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && function_exists( 'home_url' ) ) {
			$cart_url = fs_catalogue_build_add_to_cart_url( home_url( '/' ), $product->get_id() );
		}

		wp_send_json_success(
			array(
				'name'         => $product->get_name(),
				'permalink'    => $product->get_permalink(),
				'price'        => html_entity_decode( wp_strip_all_tags( $product->get_price_html() ), ENT_QUOTES, 'UTF-8' ),
				'excerpt'      => wp_strip_all_tags( $product->get_short_description() ),
				'type'         => $product->get_type(),
				'onSale'       => $product->is_on_sale(),
				'stock'        => wp_strip_all_tags( wc_get_stock_html( $product ) ),
				'images'       => $images,
				'addToCartUrl' => $cart_url,
			)
		);
	}
}
