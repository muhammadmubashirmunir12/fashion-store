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
					'choose'      => __( 'Choose size and colour on the product page.', 'fashion-store-catalogue' ),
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
