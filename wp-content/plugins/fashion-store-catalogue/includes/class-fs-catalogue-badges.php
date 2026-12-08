<?php
/**
 * Stock badges. The sale badge stays WooCommerce's onsale flash.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loop and single-product stock badges.
 */
class FS_Catalogue_Badges {

	/**
	 * Registers badge hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'render' ), 9 );
		add_action( 'woocommerce_before_single_product_summary', array( __CLASS__, 'render' ), 11 );
	}

	/**
	 * Prints a text stock badge for the current product.
	 */
	public static function render() {
		echo self::markup( self::current_product() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Stock badge markup for a product.
	 *
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public static function markup( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		$key = self::badge_key( $product );
		if ( '' === $key ) {
			return '';
		}

		$labels = array(
			'out'       => __( 'Out of stock', 'fashion-store-catalogue' ),
			'low'       => __( 'Low stock', 'fashion-store-catalogue' ),
			'backorder' => __( 'On backorder', 'fashion-store-catalogue' ),
		);
		if ( ! isset( $labels[ $key ] ) ) {
			return '';
		}

		return '<span class="fs-catalogue-badge fs-catalogue-badge-' . esc_attr( $key ) . '">' . esc_html( $labels[ $key ] ) . '</span>';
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

	/**
	 * Badge key for a product, including variable parents.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function badge_key( $product ) {
		if ( $product->is_type( 'variable' ) ) {
			return self::variable_badge_key( $product );
		}

		$quantity = $product->managing_stock() ? $product->get_stock_quantity() : null;
		return fs_catalogue_stock_badge_label_key(
			$product->is_in_stock(),
			$product->is_on_backorder(),
			null === $quantity ? null : (int) $quantity,
			(int) wc_get_low_stock_amount( $product )
		);
	}

	/**
	 * Badge for a variable product from its variations.
	 *
	 * Low stock shows only when every in-stock variation is at or below its threshold.
	 *
	 * @param WC_Product $product Variable product.
	 * @return string
	 */
	private static function variable_badge_key( $product ) {
		$in_stock   = 0;
		$low        = 0;
		$backorder  = 0;

		foreach ( $product->get_children() as $child_id ) {
			$child = wc_get_product( $child_id );
			if ( ! $child instanceof WC_Product ) {
				continue;
			}
			if ( $child->is_on_backorder() && ! $child->is_in_stock() ) {
				++$backorder;
				continue;
			}
			if ( ! $child->is_in_stock() ) {
				continue;
			}

			++$in_stock;
			$quantity = $child->managing_stock() ? $child->get_stock_quantity() : null;
			if ( null !== $quantity && (int) $quantity <= (int) wc_get_low_stock_amount( $child ) ) {
				++$low;
			}
		}

		if ( 0 === $in_stock && $backorder > 0 ) {
			return 'backorder';
		}
		if ( 0 === $in_stock ) {
			return 'out';
		}
		if ( $low === $in_stock ) {
			return 'low';
		}

		return '';
	}
}
