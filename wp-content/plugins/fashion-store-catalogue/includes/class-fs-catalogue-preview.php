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

		$images   = self::photograph_urls( $product );
		$cart_url = '';
		if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && function_exists( 'home_url' ) ) {
			$cart_url = fs_catalogue_build_add_to_cart_url( home_url( '/' ), $product->get_id() );
		}

		wp_send_json_success(
			array(
				'name'         => $product->get_name(),
				'permalink'    => $product->get_permalink(),
				'price'        => self::plain_price( $product ),
				'excerpt'      => wp_strip_all_tags( $product->get_short_description() ),
				'type'         => $product->get_type(),
				'onSale'       => $product->is_on_sale(),
				'stock'        => wp_strip_all_tags( wc_get_stock_html( $product ) ),
				'images'       => $images,
				'addToCartUrl' => $cart_url,
				'variations'   => self::variation_payload( $product ),
			)
		);
	}

	/**
	 * Photograph addresses. The WooCommerce placeholder is not included.
	 *
	 * @param WC_Product $product Product.
	 * @return array<int,string>
	 */
	private static function photograph_urls( $product ) {
		$images = array();
		$ids    = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
		foreach ( array_slice( $ids, 0, 6 ) as $attachment_id ) {
			if ( ! FS_Catalogue_Storefront::attachment_is_photograph( $attachment_id ) ) {
				continue;
			}
			$url = wp_get_attachment_image_url( (int) $attachment_id, 'woocommerce_single' );
			if ( is_string( $url ) && fs_catalogue_image_url_is_photograph( $url ) ) {
				$images[] = esc_url_raw( $url );
			}
		}
		return $images;
	}

	/**
	 * Plain price text.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function plain_price( $product ) {
		return html_entity_decode( wp_strip_all_tags( $product->get_price_html() ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Visible variations the dialog can add when they are in stock.
	 *
	 * @param WC_Product $product Product.
	 * @return array<int,array<string,mixed>>
	 */
	private static function variation_payload( $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$rows = array();
		foreach ( $product->get_children() as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation instanceof WC_Product_Variation || ! $variation->variation_is_visible() ) {
				continue;
			}

			$attributes = array();
			foreach ( $variation->get_attributes() as $taxonomy => $slug ) {
				$slug = (string) $slug;
				if ( '' === $slug ) {
					continue;
				}
				$safe_slug = preg_match( '/^[a-z0-9_.-]+$/', $slug ) && false === strpos( $slug, '..' ) ? $slug : sanitize_title( $slug );
				if ( '' === $safe_slug ) {
					continue;
				}
				$label = $safe_slug;
				if ( taxonomy_exists( $taxonomy ) ) {
					$term = get_term_by( 'slug', $slug, $taxonomy );
					if ( $term instanceof WP_Term ) {
						$label = $term->name;
					}
				}
				$attributes[] = array(
					'label' => wp_strip_all_tags( wc_attribute_label( $taxonomy, $product ) ),
					'key'   => 'attribute_' . sanitize_title( $taxonomy ),
					'slug'  => $safe_slug,
					'value' => wp_strip_all_tags( $label ),
				);
			}

			$in_stock = $variation->is_purchasable() && $variation->is_in_stock();
			$url      = '';
			if ( $in_stock && function_exists( 'home_url' ) ) {
				$extra = array(
					'variation_id' => (string) $variation->get_id(),
				);
				foreach ( $attributes as $attribute ) {
					$extra[ $attribute['key'] ] = $attribute['slug'];
				}
				$url = fs_catalogue_build_add_to_cart_url( home_url( '/' ), $product->get_id(), $extra );
			}

			$rows[] = array(
				'id'           => $variation->get_id(),
				'inStock'      => $in_stock,
				'price'        => self::plain_price( $variation ),
				'attributes'   => $attributes,
				'addToCartUrl' => $url,
			);
			if ( count( $rows ) >= 30 ) {
				break;
			}
		}

		return $rows;
	}
}
