<?php
/**
 * Merchandising presentation.
 *
 * Complete the Look and Wear It With read WooCommerce upsells.
 * Occasion and colour sections read the global attributes.
 * Lookbooks and gift collections read owner-edited pages.
 * Price bands come from the numbers saved on those pages.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upsell heading for the current product. The product links stay WooCommerce's.
 *
 * @param string $heading Existing heading.
 * @return string
 */
function gj_storefront_upsell_heading( $heading ) {
	$family = '';
	if ( function_exists( 'wc_get_product' ) && function_exists( 'get_queried_object_id' ) ) {
		$product = wc_get_product( (int) get_queried_object_id() );
		$family  = gj_storefront_product_family( $product );
	}

	return gj_storefront_upsell_heading_for_family(
		$family,
		__( 'Complete the Look', 'garments-jewellery' ),
		__( 'Wear It With', 'garments-jewellery' ),
		(string) $heading
	);
}

/**
 * Keep WooCommerce's own upsell and cross-sell hooks in place.
 */
function gj_storefront_ensure_linked_product_hooks() {
	if ( ! function_exists( 'has_action' ) || ! function_exists( 'add_action' ) ) {
		return;
	}

	if ( function_exists( 'is_product' ) && is_product() && function_exists( 'woocommerce_upsell_display' ) ) {
		if ( false === has_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display' ) ) {
			add_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
		}
	}

	if ( function_exists( 'is_cart' ) && is_cart() && function_exists( 'woocommerce_cross_sell_display' ) ) {
		if ( false === has_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' ) ) {
			add_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', 10 );
		}
	}
}

/**
 * Garment or jewellery family for one product.
 *
 * @param mixed $product Product object.
 * @return string
 */
function gj_storefront_product_family( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) || ! function_exists( 'get_term' ) ) {
		return '';
	}

	$ids = array();
	if ( function_exists( 'wc_get_product_term_ids' ) ) {
		$ids = wc_get_product_term_ids( (int) $product->get_id(), 'product_cat' );
	}
	if ( ! is_array( $ids ) ) {
		return '';
	}

	$slugs = array();
	foreach ( $ids as $term_id ) {
		$term = get_term( (int) $term_id, 'product_cat' );
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		$slugs[] = $term->slug;
		if ( ! function_exists( 'get_ancestors' ) ) {
			continue;
		}
		foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $ancestor_id ) {
			$ancestor = get_term( (int) $ancestor_id, 'product_cat' );
			if ( $ancestor instanceof WP_Term ) {
				$slugs[] = $ancestor->slug;
			}
		}
	}

	return gj_storefront_family_from_slugs( $slugs );
}

/**
 * Label a demonstration product on a local test site.
 */
function gj_storefront_demo_label() {
	if ( ! gj_storefront_request_is_local() ) {
		return;
	}

	global $product;
	if ( ! gj_storefront_product_is_demonstration_object( $product ) ) {
		return;
	}

	echo '<span class="gj-storefront-demo">' . esc_html__( 'Demonstration', 'garments-jewellery' ) . '</span>';
}

/**
 * Whether this request is a local test host.
 *
 * @return bool
 */
function gj_storefront_request_is_local() {
	if ( ! function_exists( 'home_url' ) || ! function_exists( 'wp_parse_url' ) ) {
		return false;
	}

	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return gj_storefront_host_is_local( is_string( $host ) ? $host : '' );
}

/**
 * Whether a product carries the catalogue demonstration marker.
 *
 * @param mixed $product Product object.
 * @return bool
 */
function gj_storefront_product_is_demonstration_object( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) || ! function_exists( 'get_post_meta' ) ) {
		return false;
	}

	$flag = (string) get_post_meta( (int) $product->get_id(), 'fs_catalogue_data', true );
	$sku  = method_exists( $product, 'get_sku' ) ? (string) $product->get_sku() : '';
	return gj_storefront_is_demonstration_marker( $flag, $sku );
}

/**
 * Hide demonstration products away from local testing.
 *
 * @param mixed $product Product object.
 * @return bool
 */
function gj_storefront_hide_demonstration_product( $product ) {
	if ( ! gj_storefront_product_is_demonstration_object( $product ) ) {
		return false;
	}

	return ! gj_storefront_request_is_local();
}

/**
 * Kicker on an occasion or colour archive. The product loop stays WooCommerce's.
 */
function gj_storefront_collection_kicker() {
	if ( ! function_exists( 'is_tax' ) ) {
		return;
	}

	$label = '';
	if ( is_tax( 'pa_occasion' ) ) {
		$label = __( 'Shop by occasion', 'garments-jewellery' );
	} elseif ( is_tax( 'pa_colour' ) || is_tax( 'pa_color' ) ) {
		$label = __( 'Shop by colour', 'garments-jewellery' );
	}

	if ( '' === $label ) {
		return;
	}

	echo '<p class="gj-storefront gj-storefront-kicker">' . esc_html( $label ) . '</p>';
}

/**
 * Occasion terms the owner has assigned to a product.
 */
function gj_storefront_render_occasions() {
	$terms = gj_storefront_attribute_terms( array( 'pa_occasion' ) );
	if ( array() === $terms ) {
		return;
	}

	echo '<section class="gj-storefront-section gj-storefront-band" id="gj-occasion" aria-labelledby="gj-occasion-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Occasions', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-occasion-title">' . esc_html__( 'Shop by occasion', 'garments-jewellery' ) . '</h2>';
	echo '<div class="gj-storefront-cats">';
	foreach ( $terms as $term ) {
		gj_storefront_render_attribute_term( $term );
	}
	echo '</div></div></section>';
}

/**
 * Colour terms already stored on the shared Colour attribute.
 */
function gj_storefront_render_colours() {
	$terms = gj_storefront_attribute_terms( array( 'pa_colour', 'pa_color' ) );
	if ( array() === $terms ) {
		return;
	}

	echo '<section class="gj-storefront-section" id="gj-colour" aria-labelledby="gj-colour-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Colour', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-colour-title">' . esc_html__( 'Shop by colour', 'garments-jewellery' ) . '</h2>';
	echo '<ul class="gj-storefront-colours">';
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$hex = gj_storefront_term_swatch( $term );
		echo '<li><a class="gj-storefront-colour" href="' . esc_url( $link ) . '">';
		if ( '' !== $hex ) {
			echo '<span class="gj-storefront-colour-chip" style="background-color:' . esc_attr( $hex ) . '"></span>';
		}
		echo '<span>' . esc_html( $term->name ) . '</span></a></li>';
	}
	echo '</ul></div></section>';
}

/**
 * Published lookbook pages that have owner content or exact products.
 */
function gj_storefront_render_lookbooks() {
	$pages = gj_storefront_template_pages( 'modules/content/templates/lookbook.php' );
	$pages = array_values(
		array_filter(
			$pages,
			'gj_storefront_lookbook_page_is_visible'
		)
	);
	if ( array() === $pages ) {
		return;
	}

	echo '<section class="gj-storefront-section gj-storefront-band" id="gj-lookbook" aria-labelledby="gj-lookbook-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Looks', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-lookbook-title">' . esc_html__( 'Lookbook', 'garments-jewellery' ) . '</h2>';
	echo '<div class="gj-storefront-cats">';
	foreach ( $pages as $page ) {
		gj_storefront_render_page_panel( $page );
	}
	echo '</div></div></section>';
}

/**
 * Gift pages with a real price band, then grouped products as curated sets.
 */
function gj_storefront_render_gifting() {
	$pages  = gj_storefront_template_pages( 'modules/content/templates/gift.php' );
	$gifts  = array();
	$groups = gj_storefront_grouped_products( 4 );

	foreach ( $pages as $page ) {
		$band = gj_storefront_page_price_band( $page->ID );
		if ( null === $band ) {
			continue;
		}
		$products = gj_storefront_gift_products( $page->ID, $band );
		if ( array() === $products ) {
			continue;
		}
		$gifts[] = array(
			'page'  => $page,
			'band'  => $band,
			'count' => count( $products ),
		);
	}

	if ( array() === $gifts && array() === $groups ) {
		return;
	}

	echo '<section class="gj-storefront-section" id="gj-gifting" aria-labelledby="gj-gifting-title">';
	echo '<div class="gj-storefront-wrap">';
	if ( array() !== $gifts ) {
		echo '<p class="gj-storefront-kicker">' . esc_html__( 'Gifts', 'garments-jewellery' ) . '</p>';
		echo '<h2 id="gj-gifting-title">' . esc_html__( 'Gifting', 'garments-jewellery' ) . '</h2>';
		echo '<div class="gj-storefront-cats">';
		foreach ( $gifts as $gift ) {
			gj_storefront_render_gift_panel( $gift['page'], $gift['band'] );
		}
		echo '</div>';
	} else {
		echo '<h2 id="gj-gifting-title" class="screen-reader-text">' . esc_html__( 'Gifting', 'garments-jewellery' ) . '</h2>';
	}

	if ( array() !== $groups ) {
		echo '<div class="gj-storefront-curated">';
		echo '<h3>' . esc_html__( 'Curated sets', 'garments-jewellery' ) . '</h3>';
		gj_storefront_render_product_list( $groups );
		echo '</div>';
	}
	echo '</div></section>';
}

/**
 * Products linked from a lookbook page. Empty owner input stays empty.
 *
 * @param int $page_id Page id.
 */
function gj_storefront_render_lookbook_page( $page_id ) {
	$products = gj_storefront_products_from_ids( gj_storefront_page_product_ids( $page_id ) );
	if ( array() === $products ) {
		return;
	}

	echo '<div class="gj-content-band">';
	echo '<h2>' . esc_html__( 'Shop this look', 'garments-jewellery' ) . '</h2>';
	gj_storefront_render_product_list( $products );
	echo '</div>';
}

/**
 * Gift page products and the saved price band. A blank price prints nothing.
 *
 * @param int $page_id Page id.
 */
function gj_storefront_render_gift_page( $page_id ) {
	$band = gj_storefront_page_price_band( $page_id );
	if ( null === $band ) {
		return;
	}

	$products = gj_storefront_gift_products( $page_id, $band );
	if ( array() === $products ) {
		return;
	}

	echo '<div class="gj-content-band">';
	echo '<h2>' . esc_html__( 'In this collection', 'garments-jewellery' ) . '</h2>';
	echo '<p class="gj-storefront-band-note">' . wp_kses_post( gj_storefront_format_band( $band ) ) . '</p>';
	gj_storefront_render_product_list( $products );
	echo '</div>';
}

/**
 * Attribute terms that have products. Empty taxonomies stay hidden.
 *
 * @param string[] $taxonomies Candidate taxonomies, in preference order.
 * @return WP_Term[]
 */
function gj_storefront_attribute_terms( $taxonomies ) {
	if ( ! function_exists( 'taxonomy_exists' ) || ! function_exists( 'get_terms' ) ) {
		return array();
	}

	foreach ( $taxonomies as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) || array() === $terms ) {
			continue;
		}

		$list = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof WP_Term ) {
				$list[] = $term;
			}
		}
		if ( array() !== $list ) {
			return $list;
		}
	}

	return array();
}

/**
 * One attribute collection card.
 *
 * @param WP_Term $term Attribute term.
 */
function gj_storefront_render_attribute_term( $term ) {
	$link = get_term_link( $term );
	if ( is_wp_error( $link ) ) {
		return;
	}

	$text = '';
	if ( function_exists( 'term_description' ) && function_exists( 'gj_storefront_public_description' ) ) {
		$text = gj_storefront_public_description( term_description( $term ) );
	}
	gj_storefront_term_panel( $term->name, $link, $text, 0, false );
}

/**
 * Hex saved on the colour term. Named colours are not invented.
 *
 * @param WP_Term $term Colour term.
 * @return string
 */
function gj_storefront_term_swatch( $term ) {
	if ( ! function_exists( 'get_term_meta' ) ) {
		return '';
	}

	$hex = (string) get_term_meta( $term->term_id, 'fs_catalogue_swatch', true );
	if ( function_exists( 'fs_catalogue_sanitize_swatch_colour' ) ) {
		return fs_catalogue_sanitize_swatch_colour( $hex );
	}

	$hex = trim( $hex );
	if ( 1 === preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex ) ) {
		return strtolower( $hex );
	}

	return '';
}

/**
 * Published pages using one content-module template.
 *
 * @param string $template Template path relative to the theme.
 * @return WP_Post[]
 */
function gj_storefront_template_pages( $template ) {
	if ( ! function_exists( 'get_posts' ) ) {
		return array();
	}

	$posts = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 6,
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
			'meta_key'       => '_wp_page_template',
			'meta_value'     => $template,
		)
	);

	if ( ! is_array( $posts ) ) {
		return array();
	}

	$list = array();
	foreach ( $posts as $post ) {
		if ( $post instanceof WP_Post ) {
			$list[] = $post;
		}
	}

	return $list;
}

/**
 * A lookbook appears when the owner added words, an image, or product ids.
 *
 * @param WP_Post $page Page.
 * @return bool
 */
function gj_storefront_lookbook_page_is_visible( $page ) {
	if ( ! $page instanceof WP_Post ) {
		return false;
	}

	$content = trim( wp_strip_all_tags( (string) $page->post_content ) );
	$image   = function_exists( 'get_post_thumbnail_id' ) ? (int) get_post_thumbnail_id( $page ) : 0;
	$ids     = gj_storefront_page_product_ids( $page->ID );

	return '' !== $content || $image > 0 || array() !== $ids;
}

/**
 * Page panel for a lookbook.
 *
 * @param WP_Post $page Page.
 */
function gj_storefront_render_page_panel( $page ) {
	$url      = function_exists( 'get_permalink' ) ? (string) get_permalink( $page ) : '';
	$text     = trim( wp_strip_all_tags( (string) $page->post_excerpt ) );
	$image_id = function_exists( 'get_post_thumbnail_id' ) ? (int) get_post_thumbnail_id( $page ) : 0;
	if ( '' === $text ) {
		$text = trim( wp_strip_all_tags( (string) $page->post_content ) );
		if ( strlen( $text ) > 180 ) {
			$text = substr( $text, 0, 177 ) . '...';
		}
	}
	gj_storefront_term_panel( $page->post_title, $url, $text, $image_id, false );
}

/**
 * Gift collection panel, including the saved band.
 *
 * @param WP_Post                    $page Page.
 * @param array{min:float,max:float} $band Price band.
 */
function gj_storefront_render_gift_panel( $page, $band ) {
	$url      = function_exists( 'get_permalink' ) ? (string) get_permalink( $page ) : '';
	$image_id = function_exists( 'get_post_thumbnail_id' ) ? (int) get_post_thumbnail_id( $page ) : 0;
	$text     = wp_strip_all_tags( gj_storefront_format_band( $band ) );
	gj_storefront_term_panel( $page->post_title, $url, $text, $image_id, false );
}

/**
 * Product ids saved on a page.
 *
 * @param int $page_id Page id.
 * @return int[]
 */
function gj_storefront_page_product_ids( $page_id ) {
	if ( ! function_exists( 'get_post_meta' ) || ! function_exists( 'gj_content_parse_product_ids' ) ) {
		return array();
	}

	return gj_content_parse_product_ids( get_post_meta( $page_id, '_gj_content_product_ids', true ) );
}

/**
 * Price band saved on a gift page.
 *
 * @param int $page_id Page id.
 * @return array{min:float,max:float}|null
 */
function gj_storefront_page_price_band( $page_id ) {
	if ( ! function_exists( 'get_post_meta' ) ) {
		return null;
	}

	return gj_storefront_price_band(
		get_post_meta( $page_id, '_gj_content_price_min', true ),
		get_post_meta( $page_id, '_gj_content_price_max', true )
	);
}

/**
 * Published products for the saved ids, skipping hidden demonstration rows.
 *
 * @param int[] $ids Product ids.
 * @return array<int, object>
 */
function gj_storefront_products_from_ids( $ids ) {
	if ( ! function_exists( 'wc_get_product' ) || ! is_array( $ids ) ) {
		return array();
	}

	$products = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( (int) $id );
		if ( ! gj_storefront_product_is_listed( $product ) || gj_storefront_hide_demonstration_product( $product ) ) {
			continue;
		}
		$products[] = $product;
	}

	return $products;
}

/**
 * Products inside a gift band. Explicit ids are intersected with that band.
 *
 * @param int                            $page_id Page id.
 * @param array{min:float,max:float}     $band    Validated band.
 * @return array<int, object>
 */
function gj_storefront_gift_products( $page_id, $band ) {
	$chosen = gj_storefront_products_from_ids( gj_storefront_page_product_ids( $page_id ) );
	if ( array() !== $chosen ) {
		$matched = array();
		foreach ( $chosen as $product ) {
			$price = method_exists( $product, 'get_price' ) ? $product->get_price() : '';
			if ( gj_storefront_price_in_band( $price, $band ) ) {
				$matched[] = $product;
			}
		}
		return $matched;
	}

	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$products = wc_get_products(
		array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'limit'      => 8,
			'min_price'  => (string) $band['min'],
			'max_price'  => (string) $band['max'],
			'orderby'    => 'price',
			'order'      => 'ASC',
		)
	);
	if ( ! is_array( $products ) ) {
		return array();
	}

	$matched = array();
	foreach ( $products as $product ) {
		if ( ! gj_storefront_product_is_listed( $product ) || gj_storefront_hide_demonstration_product( $product ) ) {
			continue;
		}
		$price = method_exists( $product, 'get_price' ) ? $product->get_price() : '';
		if ( gj_storefront_price_in_band( $price, $band ) ) {
			$matched[] = $product;
		}
	}

	return $matched;
}

/**
 * Published grouped products. These are the owner's curated sets.
 *
 * @param int $limit Maximum products.
 * @return array<int, object>
 */
function gj_storefront_grouped_products( $limit ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$products = wc_get_products(
		array(
			'type'       => 'grouped',
			'status'     => 'publish',
			'visibility' => 'visible',
			'limit'      => max( 1, (int) $limit ),
			'orderby'    => 'date',
			'order'      => 'DESC',
		)
	);
	if ( ! is_array( $products ) ) {
		return array();
	}

	$list = array();
	foreach ( $products as $product ) {
		if ( gj_storefront_product_is_listed( $product ) && ! gj_storefront_hide_demonstration_product( $product ) ) {
			$list[] = $product;
		}
	}

	return $list;
}

/**
 * Plain price band using WooCommerce's currency formatting when it is loaded.
 *
 * @param array{min:float,max:float} $band Price band.
 * @return string
 */
function gj_storefront_format_band( $band ) {
	if ( function_exists( 'wc_price' ) ) {
		return wc_price( $band['min'] ) . ' – ' . wc_price( $band['max'] );
	}

	return number_format( $band['min'], 2, '.', ',' ) . ' – ' . number_format( $band['max'], 2, '.', ',' );
}
