<?php
/**
 * Lookbook and gift pages.
 *
 * The owner edits the page, its image, the product ids, and, for a gift
 * collection, both ends of the price band. Draft pages are not linked.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the content-module page templates.
 *
 * @param array<string, string> $templates Page templates.
 * @return array<string, string>
 */
function gj_content_page_templates( $templates ) {
	if ( ! is_array( $templates ) ) {
		$templates = array();
	}

	$templates['modules/content/templates/lookbook.php'] = __( 'Lookbook', 'garments-jewellery' );
	$templates['modules/content/templates/gift.php']     = __( 'Gift collection', 'garments-jewellery' );

	return $templates;
}

/**
 * Product and price fields for lookbook and gift pages.
 */
function gj_content_collection_box() {
	if ( ! function_exists( 'add_meta_box' ) ) {
		return;
	}

	add_meta_box(
		'gj_content_collection',
		__( 'Collection products', 'garments-jewellery' ),
		'gj_content_collection_box_html',
		'page',
		'normal',
		'default'
	);
}

/**
 * Meta box markup.
 *
 * @param WP_Post $post Page.
 */
function gj_content_collection_box_html( $post ) {
	if ( ! $post instanceof WP_Post || ! function_exists( 'wp_nonce_field' ) ) {
		return;
	}

	$ids = (string) get_post_meta( $post->ID, '_gj_content_product_ids', true );
	$min = (string) get_post_meta( $post->ID, '_gj_content_price_min', true );
	$max = (string) get_post_meta( $post->ID, '_gj_content_price_max', true );

	wp_nonce_field( 'gj_content_collection', 'gj_content_collection_nonce' );
	echo '<p>' . esc_html__( 'Used by the Lookbook and Gift collection templates. Add photographs in the page content or as the featured image. Product ids must already exist in WooCommerce.', 'garments-jewellery' ) . '</p>';
	echo '<p><label for="gj_content_product_ids"><strong>' . esc_html__( 'Product IDs', 'garments-jewellery' ) . '</strong></label><br />';
	echo '<input class="widefat" type="text" id="gj_content_product_ids" name="gj_content_product_ids" value="' . esc_attr( $ids ) . '" />';
	echo '<span class="description">' . esc_html__( 'Comma-separated published product IDs. Draft products are not shown.', 'garments-jewellery' ) . '</span></p>';
	echo '<p><label for="gj_content_price_min"><strong>' . esc_html__( 'Minimum price', 'garments-jewellery' ) . '</strong></label><br />';
	echo '<input type="text" id="gj_content_price_min" name="gj_content_price_min" value="' . esc_attr( $min ) . '" /></p>';
	echo '<p><label for="gj_content_price_max"><strong>' . esc_html__( 'Maximum price', 'garments-jewellery' ) . '</strong></label><br />';
	echo '<input type="text" id="gj_content_price_max" name="gj_content_price_max" value="' . esc_attr( $max ) . '" />';
	echo '<span class="description">' . esc_html__( 'Gift collections need both prices. A blank price does not become a band. Lookbooks ignore these prices.', 'garments-jewellery' ) . '</span></p>';
}

/**
 * Save collection fields.
 *
 * @param int $post_id Page id.
 */
function gj_content_save_collection( $post_id ) {
	if ( ! isset( $_POST['gj_content_collection_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['gj_content_collection_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'gj_content_collection' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'edit_page', $post_id ) ) {
		return;
	}

	$raw = isset( $_POST['gj_content_product_ids'] ) ? wp_unslash( $_POST['gj_content_product_ids'] ) : '';
	$ids = gj_content_parse_product_ids( $raw );
	update_post_meta( $post_id, '_gj_content_product_ids', implode( ',', $ids ) );

	$min = isset( $_POST['gj_content_price_min'] ) ? gj_content_sanitize_price( wp_unslash( $_POST['gj_content_price_min'] ) ) : '';
	$max = isset( $_POST['gj_content_price_max'] ) ? gj_content_sanitize_price( wp_unslash( $_POST['gj_content_price_max'] ) ) : '';
	update_post_meta( $post_id, '_gj_content_price_min', $min );
	update_post_meta( $post_id, '_gj_content_price_max', $max );
}
