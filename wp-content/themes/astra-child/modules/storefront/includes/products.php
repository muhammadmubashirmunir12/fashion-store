<?php
/**
 * Product loops, saved items, and product-page links.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Give each rendered cart link its own description when a product repeats.
 *
 * @param array $args WooCommerce loop link arguments.
 * @return array
 */
function gj_storefront_cart_description_args( $args ) {
	if ( ! isset( $args['aria-describedby_text'] ) ) {
		return $args;
	}

	$text = $args['aria-describedby_text'];
	unset( $args['aria-describedby_text'] );
	if ( '' === $text ) {
		return $args;
	}

	$id = wp_unique_id( 'gj-cart-description-' );
	$references = isset( $args['attributes']['aria-describedby'] ) ? $args['attributes']['aria-describedby'] : '';
	$args['attributes']['aria-describedby'] = trim( $references . ' ' . $id );
	$args['gj_cart_description'] = array( 'id' => $id, 'text' => $text );

	return $args;
}

/**
 * Print the description after WooCommerce's own link.
 *
 * @param string     $link WooCommerce link HTML.
 * @param WC_Product $product Product for this card.
 * @param array      $args WooCommerce loop link arguments.
 * @return string
 */
function gj_storefront_cart_description_html( $link, $product, $args ) {
	if ( ! isset( $args['gj_cart_description'] ) ) {
		return $link;
	}

	$description = $args['gj_cart_description'];
	return $link . '<span id="' . esc_attr( $description['id'] ) . '" class="screen-reader-text">' . esc_html( $description['text'] ) . '</span>';
}

/**
 * Product ids saved on the logged-in customer.
 *
 * @return int[]
 */
function gj_storefront_saved_ids() {
	if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() || ! function_exists( 'get_user_meta' ) ) {
		return array();
	}

	$ids = get_user_meta( get_current_user_id(), 'gj_storefront_saved', true );
	if ( ! is_array( $ids ) ) {
		return array();
	}

	$clean = array();
	foreach ( $ids as $id ) {
		$id = absint( $id );
		if ( $id > 0 ) {
			$clean[] = $id;
		}
	}

	return array_values( array_unique( $clean ) );
}

/**
 * Register the My Account saved-items endpoint.
 */
function gj_storefront_register_saved_endpoint() {
	if ( ! function_exists( 'add_rewrite_endpoint' ) || ! defined( 'EP_PAGES' ) ) {
		return;
	}

	$mask = EP_PAGES;
	if ( defined( 'EP_ROOT' ) ) {
		$mask = EP_ROOT | EP_PAGES;
	}

	add_rewrite_endpoint( 'saved', $mask );
}

/**
 * Flush rewrite rules once so the saved-items endpoint resolves.
 */
function gj_storefront_flush_saved_endpoint() {
	static $done = false;

	if ( $done || ! function_exists( 'get_option' ) || ! function_exists( 'flush_rewrite_rules' ) ) {
		return;
	}
	$done = true;

	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return;
	}
	if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
		return;
	}
	if ( '1' === (string) get_option( 'gj_storefront_saved_endpoint' ) ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'gj_storefront_saved_endpoint', '1', false );
}

/**
 * Tell WooCommerce about the saved endpoint.
 *
 * @param array<string, string> $vars Query vars.
 * @return array<string, string>
 */
function gj_storefront_query_vars( $vars ) {
	if ( ! is_array( $vars ) ) {
		$vars = array();
	}
	$vars['saved'] = 'saved';
	return $vars;
}

/**
 * Add Saved to the account menu, before logout.
 *
 * @param array<string, string> $items Menu items.
 * @return array<string, string>
 */
function gj_storefront_account_menu( $items ) {
	if ( ! is_array( $items ) ) {
		return array();
	}

	$next = array();
	foreach ( $items as $key => $label ) {
		if ( 'customer-logout' === $key ) {
			$next['saved'] = __( 'Saved', 'garments-jewellery' );
		}
		$next[ $key ] = $label;
	}

	if ( ! isset( $next['saved'] ) ) {
		$next['saved'] = __( 'Saved', 'garments-jewellery' );
	}

	return $next;
}

/**
 * Save or remove a product for the logged-in customer.
 */
function gj_storefront_handle_saved() {
	if ( ! isset( $_POST['gj_storefront_save'] ) || ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
		return;
	}

	$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
	$nonce      = isset( $_POST['gj_storefront_save_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['gj_storefront_save_nonce'] ) ) : '';

	if ( $product_id < 1 || ! wp_verify_nonce( $nonce, 'gj_storefront_save_' . $product_id ) ) {
		return;
	}

	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}

	$product = wc_get_product( $product_id );
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_status' ) || 'publish' !== $product->get_status() ) {
		return;
	}

	$ids = gj_storefront_saved_ids();
	if ( in_array( $product_id, $ids, true ) ) {
		$ids = array_values( array_diff( $ids, array( $product_id ) ) );
	} else {
		array_unshift( $ids, $product_id );
		$ids = array_slice( $ids, 0, 30 );
	}

	update_user_meta( get_current_user_id(), 'gj_storefront_saved', $ids );

	$redirect = '';
	if ( function_exists( 'wp_get_referer' ) ) {
		$redirect = (string) wp_get_referer();
	}
	if ( '' === $redirect && function_exists( 'get_permalink' ) ) {
		$redirect = (string) get_permalink( $product_id );
	}
	if ( '' === $redirect ) {
		$redirect = home_url( '/' );
	}

	wp_safe_redirect( $redirect );
	exit;
}

/**
 * Heart control on a catalogue card.
 */
function gj_storefront_card_save() {
	if ( gj_storefront_is_cart_or_checkout() ) {
		return;
	}

	global $product;
	gj_storefront_save_control( $product, true );
}

/**
 * Save control on the product page.
 */
function gj_storefront_single_save() {
	global $product;
	gj_storefront_save_control( $product, false );
}

/**
 * Save button, or a sign-in link for guests.
 *
 * @param mixed $product   Product object.
 * @param bool  $icon_only Compact card control.
 */
function gj_storefront_save_control( $product, $icon_only ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) || ! method_exists( $product, 'get_name' ) ) {
		return;
	}

	$product_id = (int) $product->get_id();
	$name       = (string) $product->get_name();
	if ( $product_id < 1 || '' === $name ) {
		return;
	}

	$saved = in_array( $product_id, gj_storefront_saved_ids(), true );
	$class = 'gj-storefront-save' . ( $icon_only ? ' gj-storefront-save-icon' : ' gj-storefront-save-text' );
	if ( $saved ) {
		$class .= ' is-saved';
	}

	if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
		if ( class_exists( 'FS_Catalogue_Wishlist' ) ) {
			return;
		}
		$url = gj_storefront_account_url();
		if ( '' === $url ) {
			return;
		}
		$label = sprintf(
			/* translators: %s: product name. */
			__( 'Sign in to save %s', 'garments-jewellery' ),
			$name
		);
		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">';
		gj_storefront_icon( 'heart' );
		if ( ! $icon_only ) {
			echo '<span>' . esc_html__( 'Save', 'garments-jewellery' ) . '</span>';
		}
		echo '</a>';
		return;
	}

	if ( $saved ) {
		$label = sprintf(
			/* translators: %s: product name. */
			__( 'Remove %s from saved items', 'garments-jewellery' ),
			$name
		);
		$text = __( 'Saved', 'garments-jewellery' );
	} else {
		$label = sprintf(
			/* translators: %s: product name. */
			__( 'Save %s', 'garments-jewellery' ),
			$name
		);
		$text = __( 'Save', 'garments-jewellery' );
	}

	echo '<form class="' . esc_attr( $class ) . '" method="post" action="">';
	wp_nonce_field( 'gj_storefront_save_' . $product_id, 'gj_storefront_save_nonce' );
	echo '<input type="hidden" name="gj_storefront_save" value="1" />';
	echo '<input type="hidden" name="product_id" value="' . esc_attr( (string) $product_id ) . '" />';
	echo '<button type="submit" aria-pressed="' . esc_attr( $saved ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '">';
	gj_storefront_icon( 'heart' );
	if ( ! $icon_only ) {
		echo '<span>' . esc_html( $text ) . '</span>';
	}
	echo '</button></form>';
}

/**
 * Links to published care, size, shipping, and payment pages.
 */
function gj_storefront_render_guides() {
	$pages = array(
		array(
			'slug'  => 'size-guide',
			'label' => __( 'Size guide', 'garments-jewellery' ),
		),
		array(
			'slug'  => 'product-care',
			'label' => __( 'Product care', 'garments-jewellery' ),
		),
		array(
			'slug'  => 'shipping',
			'label' => __( 'Shipping and delivery', 'garments-jewellery' ),
		),
		array(
			'slug'  => 'returns',
			'label' => __( 'Returns and exchanges', 'garments-jewellery' ),
		),
		array(
			'slug'  => 'payment-methods',
			'label' => __( 'Payment methods', 'garments-jewellery' ),
		),
	);

	$links = array();
	foreach ( $pages as $page ) {
		$url = gj_storefront_published_page_url( $page['slug'] );
		if ( '' === $url ) {
			continue;
		}
		$links[] = array(
			'url'   => $url,
			'label' => $page['label'],
		);
	}

	if ( array() === $links ) {
		return;
	}

	echo '<nav class="gj-storefront-guides" aria-label="' . esc_attr__( 'Product information', 'garments-jewellery' ) . '">';
	echo '<ul>';
	foreach ( $links as $link ) {
		echo '<li><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a></li>';
	}
	echo '</ul></nav>';
}

/**
 * Saved products on the account endpoint.
 */
function gj_storefront_render_saved() {
	echo '<div class="gj-storefront gj-storefront-saved-page">';
	echo '<h2>' . esc_html__( 'Saved items', 'garments-jewellery' ) . '</h2>';

	$ids = gj_storefront_saved_ids();
	if ( array() === $ids ) {
		echo '<p class="gj-storefront-note">' . esc_html__( 'You have not saved any products yet.', 'garments-jewellery' ) . '</p>';
		echo '</div>';
		return;
	}

	gj_storefront_products(
		array(
			'status'  => 'publish',
			'include' => $ids,
			'limit'   => count( $ids ),
			'orderby' => 'include',
		)
	);
	echo '</div>';
}

/**
 * Related products stay on the same four-across grid at desktop width.
 *
 * @param array<string, mixed> $args Related arguments.
 * @return array<string, mixed>
 */
function gj_storefront_related_args( $args ) {
	if ( ! is_array( $args ) ) {
		$args = array();
	}
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
}

/**
 * Published products for a homepage section.
 *
 * Null means WooCommerce is not active.
 *
 * @param array<string, mixed> $query_args Product query.
 * @return array<int, object>|null
 */
function gj_storefront_get_products( $query_args ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return null;
	}

	$products = wc_get_products( $query_args );
	return is_array( $products ) ? $products : array();
}

/**
 * Published catalogue products. Variations stay inside their parent.
 *
 * Null means WooCommerce is not active. The list is read once per request.
 *
 * @return array<int, object>|null
 */
function gj_storefront_visible_products() {
	static $products = false;

	if ( false !== $products ) {
		return $products;
	}

	$products = gj_storefront_get_products(
		array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'limit'      => -1,
			'orderby'    => 'date',
			'order'      => 'DESC',
			'return'     => 'objects',
		)
	);

	if ( ! is_array( $products ) ) {
		return $products;
	}

	$listed = array();
	foreach ( $products as $product ) {
		if ( gj_storefront_product_is_listed( $product ) ) {
			$listed[] = $product;
		}
	}

	$products = $listed;
	return $products;
}

/**
 * A parent product that can appear on a homepage rail.
 *
 * @param mixed $product Product object.
 * @return bool
 */
function gj_storefront_product_is_listed( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) || ! method_exists( $product, 'get_status' ) ) {
		return false;
	}

	if ( 'publish' !== $product->get_status() || (int) $product->get_id() < 1 ) {
		return false;
	}

	if ( method_exists( $product, 'get_parent_id' ) && (int) $product->get_parent_id() > 0 ) {
		return false;
	}

	if ( method_exists( $product, 'is_visible' ) && ! $product->is_visible() ) {
		return false;
	}

	return true;
}

/**
 * Products with a recorded sale count, highest first.
 *
 * @param int $limit Maximum products.
 * @return array<int, object>|null
 */
function gj_storefront_bestseller_products( $limit ) {
	$products = gj_storefront_visible_products();
	if ( ! is_array( $products ) ) {
		return $products;
	}

	$sold = array();
	foreach ( $products as $product ) {
		if ( ! method_exists( $product, 'get_total_sales' ) ) {
			continue;
		}
		if ( (float) $product->get_total_sales() > 0 ) {
			$sold[] = $product;
		}
	}

	usort( $sold, 'gj_storefront_compare_sales' );

	return array_slice( $sold, 0, max( 1, (int) $limit ) );
}

/**
 * Products whose current price is below the regular price.
 *
 * A sale flag alone is not enough. Variable products qualify only when a
 * published variation is actually reduced.
 *
 * @param int $limit Maximum products.
 * @return array<int, object>|null
 */
function gj_storefront_sale_products( $limit ) {
	$products = gj_storefront_visible_products();
	if ( ! is_array( $products ) ) {
		return $products;
	}

	$reduced = array();
	foreach ( $products as $product ) {
		if ( gj_storefront_product_is_discounted( $product ) ) {
			$reduced[] = $product;
		}
	}

	usort( $reduced, 'gj_storefront_compare_newest' );

	return array_slice( $reduced, 0, max( 1, (int) $limit ) );
}

/**
 * Whether the product, or one of its variations, is genuinely reduced.
 *
 * @param mixed $product Product object.
 * @return bool
 */
function gj_storefront_product_is_discounted( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'is_type' ) ) {
		return false;
	}

	if ( $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) ) {
		if ( ! method_exists( $product, 'get_children' ) ) {
			return false;
		}
		foreach ( $product->get_children() as $child_id ) {
			if ( ! function_exists( 'wc_get_product' ) ) {
				return false;
			}
			$child = wc_get_product( $child_id );
			if ( $product->is_type( 'grouped' ) && gj_storefront_product_is_discounted( $child ) ) {
				return true;
			}
			if ( $product->is_type( 'variable' ) && gj_storefront_variation_is_discounted( $child ) ) {
				return true;
			}
		}
		return false;
	}

	return gj_storefront_variation_is_discounted( $product );
}

/**
 * Whether this product's own sale price is below its regular price.
 *
 * @param mixed $product Product or variation.
 * @return bool
 */
function gj_storefront_variation_is_discounted( $product ) {
	if ( ! is_object( $product ) || ! method_exists( $product, 'get_status' ) || 'publish' !== $product->get_status() ) {
		return false;
	}

	if ( method_exists( $product, 'is_on_sale' ) && ! $product->is_on_sale() ) {
		return false;
	}

	if ( ! method_exists( $product, 'get_regular_price' ) || ! method_exists( $product, 'get_sale_price' ) ) {
		return false;
	}

	$regular = $product->get_regular_price();
	$sale    = $product->get_sale_price();
	if ( ! is_numeric( $regular ) || ! is_numeric( $sale ) ) {
		return false;
	}

	return (float) $sale < (float) $regular;
}

/**
 * Higher recorded sales first. Equal counts keep the newer product id first.
 *
 * @param object $first  Product.
 * @param object $second Product.
 * @return int
 */
function gj_storefront_compare_sales( $first, $second ) {
	$by_sales = (int) $second->get_total_sales() <=> (int) $first->get_total_sales();
	if ( 0 !== $by_sales ) {
		return $by_sales;
	}

	return (int) $second->get_id() <=> (int) $first->get_id();
}

/**
 * Newest catalogue date first.
 *
 * @param object $first  Product.
 * @param object $second Product.
 * @return int
 */
function gj_storefront_compare_newest( $first, $second ) {
	$first_date  = method_exists( $first, 'get_date_created' ) ? $first->get_date_created() : null;
	$second_date = method_exists( $second, 'get_date_created' ) ? $second->get_date_created() : null;
	$first_time  = is_object( $first_date ) && method_exists( $first_date, 'getTimestamp' ) ? (int) $first_date->getTimestamp() : 0;
	$second_time = is_object( $second_date ) && method_exists( $second_date, 'getTimestamp' ) ? (int) $second_date->getTimestamp() : 0;

	if ( $first_time !== $second_time ) {
		return $second_time <=> $first_time;
	}

	return (int) $second->get_id() <=> (int) $first->get_id();
}

/**
 * Native WooCommerce product loop.
 *
 * @param array<string, mixed> $query_args Product query.
 * @param string               $empty      Customer sentence used when the list is empty.
 */
function gj_storefront_products( $query_args, $empty = '' ) {
	$products = gj_storefront_get_products( $query_args );
	if ( null === $products ) {
		return;
	}

	if ( array() === $products ) {
		if ( '' !== $empty ) {
			echo '<p class="gj-storefront-note">' . esc_html( $empty ) . '</p>';
		}
		return;
	}

	gj_storefront_render_product_list( $products );
}

/**
 * Print a product list with the WooCommerce card template.
 *
 * @param array<int, object> $products Products.
 */
function gj_storefront_render_product_list( $products ) {
	if ( ! function_exists( 'wc_get_template_part' ) ) {
		return;
	}

	if ( function_exists( 'wc_set_loop_prop' ) ) {
		wc_set_loop_prop( 'columns', 4 );
	}

	echo '<div class="woocommerce">';
	if ( function_exists( 'woocommerce_product_loop_start' ) ) {
		woocommerce_product_loop_start();
	} else {
		echo '<ul class="products gj-storefront-loop columns-4">';
	}

	foreach ( $products as $product ) {
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			continue;
		}
		$post_object = get_post( $product->get_id() );
		if ( ! $post_object instanceof WP_Post ) {
			continue;
		}
		$GLOBALS['post'] = $post_object; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $post_object );
		wc_get_template_part( 'content', 'product' );
	}

	wp_reset_postdata();

	if ( function_exists( 'woocommerce_product_loop_end' ) ) {
		woocommerce_product_loop_end();
	} else {
		echo '</ul>';
	}
	echo '</div>';
}
