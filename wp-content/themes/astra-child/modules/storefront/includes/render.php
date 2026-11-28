<?php
/**
 * Storefront markup. Brand text comes from gj_public_config().
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Public store facts, or an empty structure when config is unavailable.
 *
 * @return array<string, mixed>
 */
function gj_storefront_public() {
	if ( function_exists( 'gj_public_config' ) ) {
		$public = gj_public_config();
		if ( is_array( $public ) ) {
			return $public;
		}
	}

	return array(
		'brandName'   => '',
		'tagline'     => '',
		'whatsappUrl' => '',
		'business'    => array(),
		'store'       => array(),
	);
}

/**
 * String from a public-config group.
 *
 * @param array<string, mixed> $public Public config.
 * @param string               $group  Group key.
 * @param string               $key    Value key.
 * @return string
 */
function gj_storefront_fact( $public, $group, $key ) {
	if ( ! isset( $public[ $group ] ) || ! is_array( $public[ $group ] ) || ! isset( $public[ $group ][ $key ] ) ) {
		return '';
	}

	return trim( (string) $public[ $group ][ $key ] );
}

/**
 * Brand name, with a generic heading when config is empty.
 *
 * @param array<string, mixed> $public Public config.
 * @return string
 */
function gj_storefront_brand_name( $public ) {
	$name = isset( $public['brandName'] ) ? trim( (string) $public['brandName'] ) : '';
	if ( '' !== $name ) {
		return $name;
	}

	return __( 'Garments and jewellery', 'garments-jewellery' );
}

/**
 * Shop archive URL.
 *
 * @return string
 */
function gj_storefront_shop_url() {
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return '';
	}

	$url = wc_get_page_permalink( 'shop' );
	return is_string( $url ) ? $url : '';
}

/**
 * First matching product category.
 *
 * @param string[] $slugs Candidate slugs.
 * @return WP_Term|null
 */
function gj_storefront_category( $slugs ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return null;
	}

	foreach ( $slugs as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			return $term;
		}
	}

	return null;
}

/**
 * Homepage sections.
 */
function gj_storefront_render_home() {
	$public = gj_storefront_public();
	echo '<div class="gj-storefront gj-storefront-home">';
	gj_storefront_render_hero( $public );
	gj_storefront_render_categories();
	gj_storefront_render_arrivals();
	gj_storefront_render_featured();
	gj_storefront_render_benefits( $public );
	echo '</div>';
}

/**
 * Announcement using the configured tagline.
 *
 * @param array<string, mixed> $public Public config.
 */
function gj_storefront_render_announcement( $public ) {
	$text = isset( $public['tagline'] ) ? trim( (string) $public['tagline'] ) : '';
	if ( '' === $text ) {
		return;
	}

	echo '<div class="gj-storefront gj-storefront-announce" id="gj-announcement" data-key="' . esc_attr( md5( $text ) ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'garments-jewellery' ) . '">';
	echo '<div class="gj-storefront-wrap gj-storefront-announce-inner">';
	echo '<p>' . esc_html( $text ) . '</p>';
	echo '<button type="button" class="gj-storefront-dismiss" data-gj-announce-dismiss>' . esc_html__( 'Dismiss', 'garments-jewellery' ) . '</button>';
	echo '</div></div>';
}

/**
 * Header: brand, primary menu, and cart.
 */
function gj_storefront_render_header() {
	$public = gj_storefront_public();
	$name   = gj_storefront_brand_name( $public );

	gj_storefront_render_announcement( $public );

	echo '<header class="gj-storefront gj-storefront-header" id="masthead">';
	echo '<div class="gj-storefront-wrap gj-storefront-bar">';
	echo '<a class="gj-storefront-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';

	if ( function_exists( 'has_custom_logo' ) && has_custom_logo() ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		echo wp_get_attachment_image(
			$logo_id,
			'full',
			false,
			array(
				'class' => 'gj-storefront-logo-img',
				'alt'   => $name,
			)
		);
	} else {
		echo '<span class="gj-storefront-logo-name">' . esc_html( $name ) . '</span>';
	}

	echo '</a>';
	echo '<button type="button" class="gj-storefront-nav-toggle" data-gj-nav-toggle aria-controls="gj-navigation" aria-expanded="false">';
	echo '<span class="screen-reader-text">' . esc_html__( 'Menu', 'garments-jewellery' ) . '</span>';
	echo '<svg class="gj-storefront-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.5" d="M4 7h16M4 12h16M4 17h16"/></svg>';
	echo '</button>';
	echo '<nav id="gj-navigation" class="gj-storefront-nav" aria-label="' . esc_attr__( 'Primary', 'garments-jewellery' ) . '">';
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'menu_class'     => 'gj-storefront-menu',
			'container'      => false,
			'fallback_cb'    => 'gj_storefront_menu_fallback',
			'depth'          => 2,
		)
	);
	echo '</nav>';
	gj_storefront_cart();
	echo '</div>';
	echo '<noscript><style>@media (max-width: 63.99rem){.gj-store .gj-storefront-nav{display:block;position:static}.gj-store .gj-storefront-nav-toggle{display:none}}</style></noscript>';
	echo '</header>';
}

/**
 * Footer menu and configured contact details.
 */
function gj_storefront_render_footer() {
	$public  = gj_storefront_public();
	$name    = gj_storefront_brand_name( $public );
	$tagline = isset( $public['tagline'] ) ? trim( (string) $public['tagline'] ) : '';
	$contact = gj_storefront_contact( $public );
	$year    = function_exists( 'date_i18n' ) ? date_i18n( 'Y' ) : gmdate( 'Y' );

	echo '<footer class="gj-storefront gj-storefront-footer" id="colophon">';
	echo '<div class="gj-storefront-wrap gj-storefront-footer-grid">';
	echo '<div>';
	echo '<p class="gj-storefront-footer-name">' . esc_html( $name ) . '</p>';
	if ( '' !== $tagline ) {
		echo '<p class="gj-storefront-footer-about">' . esc_html( $tagline ) . '</p>';
	}
	echo '</div>';
	echo '<nav aria-label="' . esc_attr__( 'Footer', 'garments-jewellery' ) . '">';
	wp_nav_menu(
		array(
			'theme_location' => 'footer',
			'menu_class'     => 'gj-storefront-footer-menu',
			'container'      => false,
			'fallback_cb'    => false,
			'depth'          => 1,
		)
	);
	echo '</nav>';

	if ( '' !== $contact['email'] || '' !== $contact['phone'] || '' !== $contact['address'] || '' !== $contact['hours'] ) {
		echo '<div>';
		echo '<h2 class="gj-storefront-kicker">' . esc_html__( 'Contact', 'garments-jewellery' ) . '</h2>';
		echo '<ul class="gj-storefront-contact">';
		if ( '' !== $contact['email'] ) {
			echo '<li><a href="' . esc_url( 'mailto:' . $contact['email'] ) . '">' . esc_html( $contact['email'] ) . '</a></li>';
		}
		if ( '' !== $contact['phone'] ) {
			$dial = preg_replace( '/[^0-9+]/', '', $contact['phone'] );
			echo '<li><a href="' . esc_url( 'tel:' . $dial ) . '">' . esc_html( $contact['phone'] ) . '</a></li>';
		}
		if ( '' !== $contact['address'] ) {
			echo '<li>' . esc_html( $contact['address'] ) . '</li>';
		}
		if ( '' !== $contact['hours'] ) {
			echo '<li>' . esc_html( $contact['hours'] ) . '</li>';
		}
		echo '</ul></div>';
	}

	echo '</div>';
	echo '<div class="gj-storefront-wrap gj-storefront-footer-base"><p>';
	echo esc_html(
		sprintf(
			/* translators: 1: year, 2: brand name. */
			__( '© %1$s %2$s', 'garments-jewellery' ),
			$year,
			$name
		)
	);
	echo '</p></div>';

	if ( function_exists( 'astra_footer_content' ) ) {
		astra_footer_content();
	}

	echo '</footer>';
}

/**
 * Contact facts. Placeholder example.com addresses are not printed.
 *
 * @param array<string, mixed> $public Public config.
 * @return array<string, string>
 */
function gj_storefront_contact( $public ) {
	$email = gj_storefront_fact( $public, 'business', 'email' );
	if ( false !== stripos( $email, '@example.com' ) || false !== stripos( $email, '@example.org' ) ) {
		$email = '';
	}

	$phone   = gj_storefront_fact( $public, 'business', 'phone' );
	$address = array();
	foreach ( array( 'address', 'city', 'country' ) as $key ) {
		$part = gj_storefront_fact( $public, 'business', $key );
		if ( '' !== $part ) {
			$address[] = $part;
		}
	}

	return array(
		'email'   => $email,
		'phone'   => $phone,
		'address' => implode( ', ', $address ),
		'hours'   => gj_storefront_fact( $public, 'business', 'hours' ),
	);
}

/**
 * Hero.
 *
 * @param array<string, mixed> $public Public config.
 */
function gj_storefront_render_hero( $public ) {
	$name    = gj_storefront_brand_name( $public );
	$tagline = isset( $public['tagline'] ) ? trim( (string) $public['tagline'] ) : '';

	echo '<section class="gj-storefront-hero" aria-labelledby="gj-hero-title">';
	echo '<div class="gj-storefront-wrap gj-storefront-hero-copy">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Current edit', 'garments-jewellery' ) . '</p>';
	echo '<h1 id="gj-hero-title">' . esc_html( $name ) . '</h1>';
	if ( '' !== $tagline ) {
		echo '<p class="gj-storefront-lede">' . esc_html( $tagline ) . '</p>';
	}
	echo '<div class="gj-storefront-actions">';
	echo '<a class="gj-storefront-button" href="#gj-new-arrivals">' . esc_html__( 'Shop new arrivals', 'garments-jewellery' ) . '</a>';
	echo '<a class="gj-storefront-button gj-storefront-button-ghost" href="#gj-categories">' . esc_html__( 'View categories', 'garments-jewellery' ) . '</a>';
	echo '</div></div></section>';
}

/**
 * Garments and jewellery panels.
 */
function gj_storefront_render_categories() {
	echo '<section class="gj-storefront-section" id="gj-categories" aria-labelledby="gj-categories-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Collections', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-categories-title">' . esc_html__( 'Garments and jewellery', 'garments-jewellery' ) . '</h2>';
	echo '<div class="gj-storefront-cats">';
	gj_storefront_category_panel( array( 'garments' ), __( 'Garments', 'garments-jewellery' ) );
	gj_storefront_category_panel( array( 'jewellery', 'jewelry' ), __( 'Jewellery', 'garments-jewellery' ) );
	echo '</div></div></section>';
}

/**
 * One category panel.
 *
 * @param string[] $slugs Candidate slugs.
 * @param string   $title Visible title.
 */
function gj_storefront_category_panel( $slugs, $title ) {
	$term = gj_storefront_category( $slugs );
	$url  = '';
	$text = '';
	$image_id = 0;

	if ( $term instanceof WP_Term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$url = $link;
		}
		$text     = trim( wp_strip_all_tags( term_description( $term ) ) );
		$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
	}

	$class = 'gj-storefront-cat' . ( $image_id ? ' gj-storefront-cat-image' : '' );
	if ( '' !== $url ) {
		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">';
	} else {
		echo '<article class="' . esc_attr( $class ) . '">';
	}

	if ( $image_id ) {
		echo wp_get_attachment_image(
			$image_id,
			'large',
			false,
			array(
				'class'    => 'gj-storefront-cat-img',
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}

	echo '<span class="gj-storefront-cat-body">';
	echo '<h3>' . esc_html( $title ) . '</h3>';
	if ( '' !== $text ) {
		echo '<p>' . esc_html( $text ) . '</p>';
	} elseif ( '' === $url ) {
		echo '<p>' . esc_html__( 'This category is not in the catalogue yet.', 'garments-jewellery' ) . '</p>';
	}
	if ( '' !== $url ) {
		echo '<span class="gj-storefront-cat-action">' . esc_html__( 'View collection', 'garments-jewellery' ) . '</span>';
	}
	echo '</span>';
	echo '' !== $url ? '</a>' : '</article>';
}

/**
 * Latest published products.
 */
function gj_storefront_render_arrivals() {
	$shop = gj_storefront_shop_url();
	echo '<section class="gj-storefront-section gj-storefront-band" id="gj-new-arrivals" aria-labelledby="gj-arrivals-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<div class="gj-storefront-head">';
	echo '<div><p class="gj-storefront-kicker">' . esc_html__( 'Just added', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-arrivals-title">' . esc_html__( 'New arrivals', 'garments-jewellery' ) . '</h2></div>';
	if ( '' !== $shop ) {
		echo '<a class="gj-storefront-text-link" href="' . esc_url( $shop ) . '">' . esc_html__( 'View the shop', 'garments-jewellery' ) . '</a>';
	}
	echo '</div>';
	gj_storefront_products(
		array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'limit'      => 4,
			'orderby'    => 'date',
			'order'      => 'DESC',
		)
	);
	echo '</div></section>';
}

/**
 * Products flagged as featured in WooCommerce.
 */
function gj_storefront_render_featured() {
	echo '<section class="gj-storefront-section" id="gj-featured" aria-labelledby="gj-featured-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Selected', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-featured-title">' . esc_html__( 'Featured', 'garments-jewellery' ) . '</h2>';
	echo '<p class="gj-storefront-lede">' . esc_html__( 'A short selection from the catalogue.', 'garments-jewellery' ) . '</p>';
	gj_storefront_products(
		array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'featured'   => true,
			'limit'      => 4,
			'orderby'    => 'date',
			'order'      => 'DESC',
		)
	);
	echo '</div></section>';
}

/**
 * Delivery, hours, and payment notes from config.
 *
 * @param array<string, mixed> $public Public config.
 */
function gj_storefront_render_benefits( $public ) {
	$items = array(
		array(
			__( 'Delivery', 'garments-jewellery' ),
			gj_storefront_fact( $public, 'store', 'shippingNote' ),
		),
		array(
			__( 'Hours', 'garments-jewellery' ),
			gj_storefront_fact( $public, 'business', 'hours' ),
		),
		array(
			__( 'Payment', 'garments-jewellery' ),
			gj_storefront_fact( $public, 'store', 'codDescription' ),
		),
	);

	$visible = array();
	foreach ( $items as $item ) {
		if ( '' !== $item[1] ) {
			$visible[] = $item;
		}
	}

	if ( array() === $visible ) {
		return;
	}

	echo '<section class="gj-storefront-section gj-storefront-band" id="gj-benefits" aria-labelledby="gj-benefits-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<h2 id="gj-benefits-title" class="screen-reader-text">' . esc_html__( 'Shopping notes', 'garments-jewellery' ) . '</h2>';
	echo '<ul class="gj-storefront-benefits">';
	foreach ( $visible as $item ) {
		echo '<li><h3>' . esc_html( $item[0] ) . '</h3><p>' . esc_html( $item[1] ) . '</p></li>';
	}
	echo '</ul></div></section>';
}

/**
 * Native WooCommerce product loop.
 *
 * @param array<string, mixed> $query_args Product query.
 */
function gj_storefront_products( $query_args ) {
	if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'wc_get_template_part' ) ) {
		echo '<p class="gj-storefront-note">' . esc_html__( 'Products are listed here when WooCommerce is active.', 'garments-jewellery' ) . '</p>';
		return;
	}

	$products = wc_get_products( $query_args );
	if ( empty( $products ) ) {
		echo '<p class="gj-storefront-note">' . esc_html__( 'No products are published in this section yet.', 'garments-jewellery' ) . '</p>';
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

/**
 * Cart link. Omitted when WooCommerce is inactive.
 */
function gj_storefront_cart() {
	if ( ! function_exists( 'wc_get_cart_url' ) ) {
		return;
	}

	$count = 0;
	if ( function_exists( 'WC' ) ) {
		$wc = WC();
		if ( is_object( $wc ) && isset( $wc->cart ) && is_object( $wc->cart ) ) {
			$count = (int) $wc->cart->get_cart_contents_count();
		}
	}

	$label = sprintf(
		/* translators: %d: number of items in the cart. */
		_n( 'Cart, %d item', 'Cart, %d items', $count, 'garments-jewellery' ),
		$count
	);

	echo '<a class="gj-storefront-cart" href="' . esc_url( wc_get_cart_url() ) . '" aria-label="' . esc_attr( $label ) . '">';
	echo '<svg class="gj-storefront-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">';
	echo '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M6 7h12l-1 13H7L6 7z"/>';
	echo '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M9 7V6a3 3 0 0 1 6 0v1"/>';
	echo '</svg>';
	echo '<span>' . esc_html( (string) $count ) . '</span>';
	echo '</a>';
}

/**
 * Primary menu fallback using real home, category, and shop URLs.
 */
function gj_storefront_menu_fallback() {
	echo '<ul class="gj-storefront-menu">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'garments-jewellery' ) . '</a></li>';

	$garments = gj_storefront_category( array( 'garments' ) );
	if ( $garments instanceof WP_Term ) {
		$link = get_term_link( $garments );
		if ( ! is_wp_error( $link ) ) {
			echo '<li><a href="' . esc_url( $link ) . '">' . esc_html__( 'Garments', 'garments-jewellery' ) . '</a></li>';
		}
	}

	$jewellery = gj_storefront_category( array( 'jewellery', 'jewelry' ) );
	if ( $jewellery instanceof WP_Term ) {
		$link = get_term_link( $jewellery );
		if ( ! is_wp_error( $link ) ) {
			echo '<li><a href="' . esc_url( $link ) . '">' . esc_html__( 'Jewellery', 'garments-jewellery' ) . '</a></li>';
		}
	}

	$shop = gj_storefront_shop_url();
	if ( '' !== $shop ) {
		echo '<li><a href="' . esc_url( $shop ) . '">' . esc_html__( 'Shop', 'garments-jewellery' ) . '</a></li>';
	}
	echo '</ul>';
}
