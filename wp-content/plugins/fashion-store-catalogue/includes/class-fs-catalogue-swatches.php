<?php
/**
 * Size and colour choices that sit beside the native variation dropdown.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Variation swatches. The WooCommerce select remains the form control.
 */
class FS_Catalogue_Swatches {

	const META_KEY = 'fs_catalogue_swatch';

	/**
	 * Registers swatch hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_term_fields' ), 30 );
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( __CLASS__, 'prepend_swatches' ), 10, 2 );
	}

	/**
	 * Adds a colour field to the Colour attribute terms.
	 */
	public static function register_term_fields() {
		if ( ! function_exists( 'wc_attribute_taxonomy_name' ) ) {
			return;
		}

		$taxonomy = wc_attribute_taxonomy_name( 'colour' );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return;
		}

		add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'add_field' ) );
		add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'edit_field' ) );
		add_action( 'created_' . $taxonomy, array( __CLASS__, 'save_field' ) );
		add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_field' ) );
	}

	/**
	 * Colour field on the add-term screen.
	 */
	public static function add_field() {
		wp_nonce_field( 'fs_catalogue_swatch', 'fs_catalogue_swatch_nonce' );
		echo '<div class="form-field">';
		echo '<label for="fs_catalogue_swatch">' . esc_html__( 'Swatch colour', 'fashion-store-catalogue' ) . '</label>';
		echo '<input type="text" name="fs_catalogue_swatch" id="fs_catalogue_swatch" value="" placeholder="#112233" />';
		echo '<p>' . esc_html__( 'Optional hex colour, such as #112233. Leave this blank to show the colour name without a coloured chip. The shop does not guess a colour.', 'fashion-store-catalogue' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Colour field on the edit-term screen.
	 *
	 * @param WP_Term $term Term.
	 */
	public static function edit_field( $term ) {
		$stored = fs_catalogue_sanitize_swatch_colour( (string) get_term_meta( $term->term_id, self::META_KEY, true ) );
		wp_nonce_field( 'fs_catalogue_swatch', 'fs_catalogue_swatch_nonce' );
		echo '<tr class="form-field">';
		echo '<th scope="row"><label for="fs_catalogue_swatch">' . esc_html__( 'Swatch colour', 'fashion-store-catalogue' ) . '</label></th>';
		echo '<td><input type="text" name="fs_catalogue_swatch" id="fs_catalogue_swatch" value="' . esc_attr( $stored ) . '" placeholder="#112233" />';
		echo '<p class="description">' . esc_html__( 'Optional hex colour. Leave blank to show the name only. Named colours such as red are not saved.', 'fashion-store-catalogue' ) . '</p></td>';
		echo '</tr>';
	}

	/**
	 * Saves a validated hex value, or removes the swatch when the field is blank or invalid.
	 *
	 * @param int $term_id Term id.
	 */
	public static function save_field( $term_id ) {
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		if ( ! isset( $_POST['fs_catalogue_swatch_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['fs_catalogue_swatch_nonce'] ) ), 'fs_catalogue_swatch' ) ) {
			return;
		}

		$raw = isset( $_POST['fs_catalogue_swatch'] ) ? fs_catalogue_sanitize_swatch_colour( wp_unslash( $_POST['fs_catalogue_swatch'] ) ) : '';
		if ( '' === $raw ) {
			delete_term_meta( $term_id, self::META_KEY );
			return;
		}

		update_term_meta( $term_id, self::META_KEY, $raw );
	}

	/**
	 * Prepends swatch buttons to a Size or Colour dropdown.
	 *
	 * @param string              $html Existing select markup.
	 * @param array<string,mixed> $args Dropdown arguments.
	 * @return string
	 */
	public static function prepend_swatches( $html, $args ) {
		if ( ! fs_catalogue_feature_enabled( 'swatches' ) ) {
			return $html;
		}
		if ( empty( $args['attribute'] ) || empty( $args['options'] ) || ! is_array( $args['options'] ) ) {
			return $html;
		}

		$attribute = (string) $args['attribute'];
		$kind      = self::attribute_kind( $attribute );
		if ( '' === $kind ) {
			return $html;
		}

		$selected = isset( $args['selected'] ) ? (string) $args['selected'] : '';
		$taxonomy = taxonomy_exists( $attribute ) ? $attribute : '';
		$buttons  = '';

		foreach ( $args['options'] as $option ) {
			$option = (string) $option;
			if ( '' === $option ) {
				continue;
			}

			$label = $option;
			$hex   = '';
			if ( '' !== $taxonomy ) {
				$term = get_term_by( 'slug', $option, $taxonomy );
				if ( $term instanceof WP_Term ) {
					$label = $term->name;
					if ( 'colour' === $kind ) {
						$hex = fs_catalogue_sanitize_swatch_colour( (string) get_term_meta( $term->term_id, self::META_KEY, true ) );
					}
				}
			}

			$pressed = $selected === $option ? 'true' : 'false';
			$buttons .= '<button type="button" class="fs-catalogue-swatch" data-value="' . esc_attr( $option ) . '" aria-pressed="' . esc_attr( $pressed ) . '">';
			if ( '' !== $hex ) {
				$buttons .= '<span class="fs-catalogue-swatch-chip" style="background-color:' . esc_attr( $hex ) . '"></span>';
			}
			$buttons .= '<span class="fs-catalogue-swatch-name">' . esc_html( $label ) . '</span></button>';
		}

		if ( '' === $buttons ) {
			return $html;
		}

		$label = 'colour' === $kind
			? __( 'Colour choices', 'fashion-store-catalogue' )
			: __( 'Size choices', 'fashion-store-catalogue' );

		$markup  = '<div class="fs-catalogue-swatches" role="group" aria-label="' . esc_attr( $label ) . '">';
		$markup .= $buttons;
		$markup .= '</div>';
		$markup .= '<p class="fs-catalogue-swatch-fallback">' . esc_html__( 'Or choose from the list.', 'fashion-store-catalogue' ) . '</p>';

		return $markup . $html;
	}

	/**
	 * Size and colour attributes this catalogue enhances.
	 *
	 * @param string $attribute Attribute name from the variation form.
	 * @return string size|colour|empty
	 */
	private static function attribute_kind( $attribute ) {
		if ( in_array( $attribute, array( 'pa_size', 'size' ), true ) ) {
			return 'size';
		}
		if ( in_array( $attribute, array( 'pa_colour', 'pa_color', 'colour', 'color' ), true ) ) {
			return 'colour';
		}

		return '';
	}
}
