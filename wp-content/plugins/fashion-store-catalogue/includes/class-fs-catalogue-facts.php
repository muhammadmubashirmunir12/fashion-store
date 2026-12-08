<?php
/**
 * Owner-written fabric, care, and size-guide text.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product facts the merchant types. Empty fields stay hidden.
 */
class FS_Catalogue_Facts {

	/**
	 * Product meta keys and their shop-default option keys.
	 *
	 * @return array<string,string>
	 */
	public static function guide_fields() {
		return array(
			'fs_catalogue_garment_guide' => 'fs_catalogue_default_garment_guide',
			'fs_catalogue_ring_guide'    => 'fs_catalogue_default_ring_guide',
			'fs_catalogue_bangle_guide'  => 'fs_catalogue_default_bangle_guide',
		);
	}

	/**
	 * Registers product editor and storefront hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_product_bulk_edit_end', array( __CLASS__, 'bulk_fields' ) );
		add_action( 'woocommerce_product_bulk_edit_save', array( __CLASS__, 'bulk_save' ) );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'product_tabs' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'guide_jump_link' ) );
	}

	/**
	 * Product data tab.
	 *
	 * @param array<string,array<string,mixed>> $tabs Tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function tab( $tabs ) {
		$tabs['fs_catalogue'] = array(
			'label'    => __( 'Catalogue facts', 'fashion-store-catalogue' ),
			'target'   => 'fs_catalogue_product_data',
			'class'    => array(),
			'priority' => 70,
		);
		return $tabs;
	}

	/**
	 * Product editor fields. Values start empty until the owner types them.
	 */
	public static function panel() {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;

		echo '<div id="fs_catalogue_product_data" class="panel woocommerce_options_panel hidden">';
		echo '<div class="options_group">';
		echo '<input type="hidden" name="fs_catalogue_product_details" value="1" />';
		echo '<p class="form-field">' . esc_html__( 'Leave a field blank when you have not recorded that fact. The shop will not invent fabric, care, or measurements.', 'fashion-store-catalogue' ) . '</p>';

		self::textarea( $product, 'fs_catalogue_fabric', __( 'Fabric', 'fashion-store-catalogue' ), __( 'Fabric or material note for this product.', 'fashion-store-catalogue' ) );
		self::textarea( $product, 'fs_catalogue_care', __( 'Care', 'fashion-store-catalogue' ), __( 'Care instructions for this product.', 'fashion-store-catalogue' ) );
		self::textarea( $product, 'fs_catalogue_garment_guide', __( 'Garment size guide', 'fashion-store-catalogue' ), __( 'Shown on this product. If blank, a garment can use the shop default from WooCommerce → Catalogue.', 'fashion-store-catalogue' ) );
		self::textarea( $product, 'fs_catalogue_ring_guide', __( 'Ring size guide', 'fashion-store-catalogue' ), __( 'Shown on this product. If blank, a ring can use the shop default.', 'fashion-store-catalogue' ) );
		self::textarea( $product, 'fs_catalogue_bangle_guide', __( 'Bangle size guide', 'fashion-store-catalogue' ), __( 'Shown on this product. If blank, a bangle can use the shop default.', 'fashion-store-catalogue' ) );
		echo '</div></div>';
	}

	/**
	 * Saves catalogue facts from the product editor.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public static function save_product( $product ) {
		if ( ! $product instanceof WC_Product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}
		if ( ! isset( $_POST['fs_catalogue_product_details'] ) ) {
			return;
		}

		$keys = array_merge(
			array( 'fs_catalogue_fabric', 'fs_catalogue_care' ),
			array_keys( self::guide_fields() )
		);
		foreach ( $keys as $key ) {
			$raw = isset( $_POST[ $key ] ) ? wp_kses_post( wp_unslash( $_POST[ $key ] ) ) : '';
			if ( '' === fs_catalogue_plain_text( $raw ) ) {
				$product->delete_meta_data( $key );
				continue;
			}
			$product->update_meta_data( $key, $raw );
		}
	}

	/**
	 * Bulk-edit inputs. A blank value does not change existing products.
	 */
	public static function bulk_fields() {
		echo '<div class="inline-edit-group">';
		echo '<label class="alignleft"><span class="title">' . esc_html__( 'Fabric note', 'fashion-store-catalogue' ) . '</span>';
		echo '<span class="input-text-wrap"><input type="text" name="fs_catalogue_fabric" value="" placeholder="' . esc_attr__( 'No change', 'fashion-store-catalogue' ) . '" /></span></label>';
		echo '</div>';
		echo '<div class="inline-edit-group">';
		echo '<label class="alignleft"><span class="title">' . esc_html__( 'Care note', 'fashion-store-catalogue' ) . '</span>';
		echo '<span class="input-text-wrap"><input type="text" name="fs_catalogue_care" value="" placeholder="' . esc_attr__( 'No change', 'fashion-store-catalogue' ) . '" /></span></label>';
		echo '</div>';
		echo '<p class="inline-edit-group">' . esc_html__( 'Leave fabric and care blank to keep each product as it is. Size guides are edited on the product or by CSV.', 'fashion-store-catalogue' ) . '</p>';
	}

	/**
	 * Applies a non-empty bulk fabric or care note.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function bulk_save( $product ) {
		if ( ! $product instanceof WC_Product || ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		foreach ( array( 'fs_catalogue_fabric', 'fs_catalogue_care' ) as $key ) {
			if ( ! isset( $_REQUEST[ $key ] ) ) {
				continue;
			}
			$value = wc_clean( wp_unslash( $_REQUEST[ $key ] ) );
			if ( '' === $value ) {
				continue;
			}
			$product->update_meta_data( $key, $value );
		}
	}

	/**
	 * Storefront tabs for facts the owner has actually written.
	 *
	 * @param array<string,array<string,mixed>> $tabs Tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_tabs( $tabs ) {
		$product = wc_get_product( get_the_ID() );
		if ( ! $product instanceof WC_Product ) {
			return $tabs;
		}

		if ( self::has_care_content( $product ) ) {
			$tabs['fs_catalogue_care'] = array(
				'title'    => __( 'Fabric and care', 'fashion-store-catalogue' ),
				'priority' => 15,
				'callback' => array( __CLASS__, 'render_care_tab' ),
			);
		}
		if ( '' !== self::guides_markup( $product ) ) {
			$tabs['fs_catalogue_guides'] = array(
				'title'    => __( 'Size guide', 'fashion-store-catalogue' ),
				'priority' => 16,
				'callback' => array( __CLASS__, 'render_guide_tab' ),
			);
		}

		return $tabs;
	}

	/**
	 * Link from the cart form to the size-guide tab when one exists.
	 */
	public static function guide_jump_link() {
		$product = wc_get_product( get_the_ID() );
		if ( ! $product instanceof WC_Product || '' === self::guides_markup( $product ) ) {
			return;
		}

		echo '<p class="fs-catalogue-guide-link"><a href="#tab-fs_catalogue_guides">' . esc_html__( 'View size guide', 'fashion-store-catalogue' ) . '</a></p>';
	}

	/**
	 * Fabric, assigned material terms, and care.
	 */
	public static function render_care_tab() {
		$product = wc_get_product( get_the_ID() );
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		self::section( __( 'Fabric', 'fashion-store-catalogue' ), (string) $product->get_meta( 'fs_catalogue_fabric' ) );

		$materials = array();
		if ( taxonomy_exists( 'pa_material' ) ) {
			$names = wc_get_product_terms( $product->get_id(), 'pa_material', array( 'fields' => 'names' ) );
			if ( is_array( $names ) ) {
				$materials = $names;
			}
		}
		if ( $materials ) {
			echo '<h3>' . esc_html__( 'Material', 'fashion-store-catalogue' ) . '</h3><ul>';
			foreach ( $materials as $name ) {
				echo '<li>' . esc_html( (string) $name ) . '</li>';
			}
			echo '</ul>';
		}

		self::section( __( 'Care', 'fashion-store-catalogue' ), (string) $product->get_meta( 'fs_catalogue_care' ) );
	}

	/**
	 * Size guides that apply to this product.
	 */
	public static function render_guide_tab() {
		$product = wc_get_product( get_the_ID() );
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		echo self::guides_markup( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Whether fabric, care, or a material term is available to show.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private static function has_care_content( $product ) {
		if ( '' !== fs_catalogue_plain_text( (string) $product->get_meta( 'fs_catalogue_fabric' ) ) ) {
			return true;
		}
		return '' !== fs_catalogue_plain_text( (string) $product->get_meta( 'fs_catalogue_care' ) );
	}

	/**
	 * Guide markup already built for this request.
	 *
	 * @var array<int,string>
	 */
	private static $guide_cache = array();

	/**
	 * Escaped size-guide sections, or an empty string.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function guides_markup( $product ) {
		$product_id = $product->get_id();
		if ( isset( self::$guide_cache[ $product_id ] ) ) {
			return self::$guide_cache[ $product_id ];
		}

		$slugs = self::category_slugs( $product_id );
		$html  = '';
		$html .= self::guide_section(
			__( 'Garment size guide', 'fashion-store-catalogue' ),
			(string) $product->get_meta( 'fs_catalogue_garment_guide' ),
			fs_catalogue_guide_applies( $slugs, 'garment' ) ? (string) get_option( 'fs_catalogue_default_garment_guide', '' ) : ''
		);
		$html .= self::guide_section(
			__( 'Ring size guide', 'fashion-store-catalogue' ),
			(string) $product->get_meta( 'fs_catalogue_ring_guide' ),
			fs_catalogue_guide_applies( $slugs, 'ring' ) ? (string) get_option( 'fs_catalogue_default_ring_guide', '' ) : ''
		);
		$html .= self::guide_section(
			__( 'Bangle size guide', 'fashion-store-catalogue' ),
			(string) $product->get_meta( 'fs_catalogue_bangle_guide' ),
			fs_catalogue_guide_applies( $slugs, 'bangle' ) ? (string) get_option( 'fs_catalogue_default_bangle_guide', '' ) : ''
		);

		self::$guide_cache[ $product_id ] = $html;
		return $html;
	}

	/**
	 * Category slugs plus ancestor slugs.
	 *
	 * @param int $product_id Product id.
	 * @return array<int,string>
	 */
	private static function category_slugs( $product_id ) {
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! is_array( $terms ) ) {
			return array();
		}

		$slugs = array();
		foreach ( $terms as $term ) {
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$slugs[] = $term->slug;
			foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $ancestor_id ) {
				$ancestor = get_term( $ancestor_id, 'product_cat' );
				if ( $ancestor instanceof WP_Term ) {
					$slugs[] = $ancestor->slug;
				}
			}
		}

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * One guide section.
	 *
	 * @param string $heading  Heading.
	 * @param string $primary  Product text.
	 * @param string $fallback Shop default.
	 * @return string
	 */
	private static function guide_section( $heading, $primary, $fallback ) {
		return self::section_markup( $heading, fs_catalogue_preferred_owner_text( $primary, $fallback ) );
	}

	/**
	 * Prints a section when it has text.
	 *
	 * @param string $heading Heading.
	 * @param string $text    Owner text.
	 */
	private static function section( $heading, $text ) {
		echo self::section_markup( $heading, $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Escaped section markup.
	 *
	 * @param string $heading Heading.
	 * @param string $text    Owner text.
	 * @return string
	 */
	private static function section_markup( $heading, $text ) {
		if ( '' === fs_catalogue_plain_text( $text ) ) {
			return '';
		}

		return '<h3>' . esc_html( $heading ) . '</h3>' . wp_kses_post( wpautop( $text ) );
	}

	/**
	 * Product editor textarea.
	 *
	 * @param WC_Product|null $product Product.
	 * @param string          $key     Meta key.
	 * @param string          $label   Label.
	 * @param string          $help    Help text.
	 */
	private static function textarea( $product, $key, $label, $help ) {
		$value = $product instanceof WC_Product ? (string) $product->get_meta( $key ) : '';
		echo '<p class="form-field">';
		echo '<label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
		echo '<textarea id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" rows="4" style="width:100%;">' . esc_textarea( $value ) . '</textarea>';
		echo '<span class="description">' . esc_html( $help ) . '</span>';
		echo '</p>';
	}
}
