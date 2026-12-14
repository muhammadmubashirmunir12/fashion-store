<?php
/**
 * Native shop search, filters, galleries, and related products.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shop presentation that stays on WooCommerce core widgets and theme supports.
 */
class FS_Catalogue_Storefront {

	/**
	 * Stops the filter block from printing twice on one page.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Registers storefront hooks.
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'enable_product_gallery' ), 20 );
		add_filter( 'woocommerce_single_product_image_gallery_classes', array( __CLASS__, 'gallery_classes' ) );
		add_filter( 'woocommerce_single_product_zoom_enabled', array( __CLASS__, 'gallery_feature_enabled' ) );
		add_filter( 'woocommerce_single_product_photoswipe_enabled', array( __CLASS__, 'gallery_feature_enabled' ) );
		add_filter( 'woocommerce_single_product_flexslider_enabled', array( __CLASS__, 'gallery_feature_enabled' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'woocommerce_before_shop_loop', array( __CLASS__, 'render_filters_action' ), 15 );
		add_action( 'woocommerce_no_products_found', array( __CLASS__, 'render_filters_action' ), 5 );
		add_filter( 'render_block', array( __CLASS__, 'prepend_filters_to_collection' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_discovery' ) );
	}

	/**
	 * Turns on the core product image gallery.
	 */
	public static function enable_product_gallery() {
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
	}

	/**
	 * Marks a gallery that has no product photograph, so the placeholder stays visible.
	 *
	 * @param array<int,string> $classes Gallery classes.
	 * @return array<int,string>
	 */
	public static function gallery_classes( $classes ) {
		if ( ! is_array( $classes ) ) {
			$classes = array();
		}
		$product = self::gallery_product();
		if ( $product instanceof WC_Product && ! self::product_has_photograph( $product ) ) {
			$classes[] = 'fs-catalogue-gallery-placeholder';
		}
		return $classes;
	}

	/**
	 * Leaves zoom, lightbox, and the slider off when the product has no photograph.
	 *
	 * A later variation photograph still uses the normal gallery script on a product that has one.
	 *
	 * @param mixed $enabled Theme support value.
	 * @return mixed
	 */
	public static function gallery_feature_enabled( $enabled ) {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $enabled;
		}
		$product = self::gallery_product();
		if ( $product instanceof WC_Product && ! self::product_has_photograph( $product ) ) {
			return false;
		}
		return $enabled;
	}

	/**
	 * Product currently being viewed.
	 *
	 * @return WC_Product|null
	 */
	private static function gallery_product() {
		$product_id = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
		if ( $product_id < 1 && function_exists( 'get_the_ID' ) ) {
			$product_id = (int) get_the_ID();
		}
		if ( $product_id < 1 || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$product = wc_get_product( $product_id );
		return $product instanceof WC_Product ? $product : null;
	}

	/**
	 * Whether an attachment is a photograph the owner uploaded.
	 *
	 * @param int $attachment_id Attachment id.
	 * @return bool
	 */
	public static function attachment_is_photograph( $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( $attachment_id < 1 || ! function_exists( 'wp_get_attachment_url' ) ) {
			return false;
		}
		$url = wp_get_attachment_url( $attachment_id );
		return is_string( $url ) && fs_catalogue_image_url_is_photograph( $url );
	}

	/**
	 * Whether the product, its gallery, or a variation has a photograph.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function product_has_photograph( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return false;
		}

		$ids = array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() );
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child instanceof WC_Product ) {
					$ids[] = $child->get_image_id();
				}
			}
		}

		foreach ( $ids as $attachment_id ) {
			if ( self::attachment_is_photograph( $attachment_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Loads filter styles and the core price slider on catalogue views.
	 */
	public static function enqueue_assets() {
		if ( ! self::should_render() ) {
			return;
		}

		wp_enqueue_style(
			'fs-catalogue-filters',
			plugins_url( 'assets/filters.css', FS_CATALOGUE_FILE ),
			array(),
			FS_CATALOGUE_VERSION
		);

		if ( wp_script_is( 'wc-price-slider', 'registered' ) ) {
			wp_enqueue_script( 'wc-price-slider' );
		}
	}

	/**
	 * Loads swatch, wishlist, preview, and badge styles on catalogue views.
	 */
	public static function enqueue_discovery() {
		if ( ! self::discovery_needed() ) {
			return;
		}

		wp_enqueue_style(
			'fs-catalogue',
			plugins_url( 'assets/catalogue.css', FS_CATALOGUE_FILE ),
			array(),
			FS_CATALOGUE_VERSION
		);

		wp_enqueue_script(
			'fs-catalogue',
			plugins_url( 'assets/catalogue.js', FS_CATALOGUE_FILE ),
			array( 'jquery' ),
			FS_CATALOGUE_VERSION,
			true
		);

		wp_localize_script(
			'fs-catalogue',
			'fsCatalogue',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'previewAction' => 'fs_catalogue_preview',
				'i18n'          => array(
					'save'        => __( 'Save', 'fashion-store-catalogue' ),
					'saved'       => __( 'Saved', 'fashion-store-catalogue' ),
					'remove'      => __( 'Remove', 'fashion-store-catalogue' ),
					'view'        => __( 'View product', 'fashion-store-catalogue' ),
					'close'       => __( 'Close', 'fashion-store-catalogue' ),
					'loading'     => __( 'Loading product', 'fashion-store-catalogue' ),
					'unavailable' => __( 'That product is not available.', 'fashion-store-catalogue' ),
					'larger'      => __( 'Larger image', 'fashion-store-catalogue' ),
					'sale'        => __( 'Sale', 'fashion-store-catalogue' ),
					'addToCart'   => __( 'Add to cart', 'fashion-store-catalogue' ),
					'choose'      => __( 'Choose an in-stock option.', 'fashion-store-catalogue' ),
					'outOfStock'  => __( 'Out of stock', 'fashion-store-catalogue' ),
				),
			)
		);
	}

	/**
	 * Whether this request needs discovery assets.
	 *
	 * @return bool
	 */
	private static function discovery_needed() {
		if ( function_exists( 'is_front_page' ) && is_front_page() ) {
			return true;
		}
		if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() ) ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		return $post instanceof WP_Post && has_shortcode( $post->post_content, 'fs_catalogue_wishlist' );
	}

	/**
	 * Prints filters above the classic shop loop.
	 */
	public static function render_filters_action() {
		$html = self::capture_filters();
		if ( '' === $html ) {
			return;
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Prints the same filters above a block-theme product collection.
	 *
	 * @param string               $content Block HTML.
	 * @param array<string,mixed>  $block   Block data.
	 * @return string
	 */
	public static function prepend_filters_to_collection( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'woocommerce/product-collection' !== $block['blockName'] ) {
			return $content;
		}

		$filters = self::capture_filters();
		if ( '' === $filters ) {
			return $content;
		}

		return $filters . $content;
	}

	/**
	 * Builds the filter markup once per page.
	 *
	 * @return string
	 */
	private static function capture_filters() {
		if ( self::$rendered || ! self::should_render() ) {
			return '';
		}

		self::$rendered = true;

		ob_start();
		self::output_filters();
		return (string) ob_get_clean();
	}

	/**
	 * Outputs core WooCommerce search and layered-nav widgets.
	 */
	private static function output_filters() {
		echo '<section class="fs-catalogue-filters" aria-label="' . esc_attr__( 'Product filters', 'fashion-store-catalogue' ) . '">';

		if ( class_exists( 'WC_Widget_Product_Search' ) ) {
			the_widget(
				'WC_Widget_Product_Search',
				array(
					'title' => __( 'Search products', 'fashion-store-catalogue' ),
				)
			);
		}

		$attributes = array(
			'size'     => __( 'Size', 'fashion-store-catalogue' ),
			'colour'   => __( 'Colour', 'fashion-store-catalogue' ),
			'material' => __( 'Material', 'fashion-store-catalogue' ),
			'occasion' => __( 'Occasion', 'fashion-store-catalogue' ),
		);

		foreach ( $attributes as $slug => $label ) {
			if ( ! function_exists( 'wc_attribute_taxonomy_name' ) || ! taxonomy_exists( wc_attribute_taxonomy_name( $slug ) ) ) {
				continue;
			}

			if ( ! class_exists( 'WC_Widget_Layered_Nav' ) ) {
				continue;
			}

			the_widget(
				'WC_Widget_Layered_Nav',
				array(
					'title'        => $label,
					'attribute'    => $slug,
					'display_type' => 'list',
					'query_type'   => 'or',
				)
			);
		}

		if ( class_exists( 'WC_Widget_Price_Filter' ) ) {
			the_widget(
				'WC_Widget_Price_Filter',
				array(
					'title' => __( 'Price', 'fashion-store-catalogue' ),
				)
			);
		}

		if ( class_exists( 'WC_Widget_Layered_Nav_Filters' ) ) {
			the_widget(
				'WC_Widget_Layered_Nav_Filters',
				array(
					'title' => __( 'Active filters', 'fashion-store-catalogue' ),
				)
			);
		}

		echo '</section>';
	}

	/**
	 * Whether this request should show catalogue filters.
	 *
	 * @return bool
	 */
	private static function should_render() {
		if ( 'yes' !== get_option( 'fs_catalogue_show_filters', 'yes' ) ) {
			return false;
		}

		if ( ! function_exists( 'is_shop' ) ) {
			return false;
		}

		return is_shop() || is_product_taxonomy();
	}
}
