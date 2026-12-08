<?php
/**
 * Adds catalogue controls to WooCommerce product blocks.
 *
 * Classic templates use the loop hooks. This only appends markup when a
 * product block identifies its product.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block-theme product cards.
 */
class FS_Catalogue_Blocks {

	/**
	 * Registers the block filter.
	 */
	public static function init() {
		add_filter( 'render_block', array( __CLASS__, 'append' ), 10, 2 );
	}

	/**
	 * Appends badges or buttons when the block context includes a product.
	 *
	 * @param string              $content Block HTML.
	 * @param array<string,mixed> $block   Block data.
	 * @return string
	 */
	public static function append( $content, $block ) {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( 'woocommerce/product-image' !== $name && 'woocommerce/product-button' !== $name ) {
			return $content;
		}

		$post_id = 0;
		if ( isset( $block['context']['postId'] ) ) {
			$post_id = absint( $block['context']['postId'] );
		}
		$product = $post_id ? wc_get_product( $post_id ) : null;
		if ( ! $product instanceof WC_Product ) {
			return $content;
		}

		if ( 'woocommerce/product-image' === $name ) {
			return FS_Catalogue_Badges::markup( $product ) . $content;
		}

		return $content . FS_Catalogue_Wishlist::markup( $product ) . FS_Catalogue_Preview::markup( $product );
	}
}
