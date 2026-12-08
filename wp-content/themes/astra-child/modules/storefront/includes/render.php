<?php
/**
 * Storefront chrome. Brand text comes from gj_public_config().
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
 * Account URL. Falls back to the WordPress login screen.
 *
 * @return string
 */
function gj_storefront_account_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'myaccount' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}

	if ( function_exists( 'wp_login_url' ) ) {
		return wp_login_url();
	}

	return '';
}

/**
 * Saved-items URL for the current visitor.
 *
 * @return string
 */
function gj_storefront_saved_url() {
	$account = gj_storefront_account_url();
	if ( '' === $account ) {
		return '';
	}

	if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'wc_get_account_endpoint_url' ) ) {
		$url = wc_get_account_endpoint_url( 'saved' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}

	return $account;
}

/**
 * Permalink of a published page, or an empty string.
 *
 * @param string $slug Page slug.
 * @return string
 */
function gj_storefront_published_page_url( $slug ) {
	if ( ! function_exists( 'get_page_by_path' ) ) {
		return '';
	}

	$page = get_page_by_path( $slug );
	if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status ) {
		return '';
	}

	$link = get_permalink( $page );
	return is_string( $link ) ? $link : '';
}

/**
 * First matching product category.
 *
 * @param string[] $slugs Candidate slugs.
 * @return WP_Term|null
 */
function gj_storefront_category( $slugs ) {
	if ( ! function_exists( 'taxonomy_exists' ) || ! taxonomy_exists( 'product_cat' ) ) {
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
 * Child categories of the first matching parent.
 *
 * @param string[] $parent_slugs Parent slugs.
 * @return WP_Term[]
 */
function gj_storefront_child_terms( $parent_slugs ) {
	$parent = gj_storefront_category( $parent_slugs );
	if ( ! $parent instanceof WP_Term || ! function_exists( 'get_terms' ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => (int) $parent->term_id,
			'hide_empty' => false,
		)
	);

	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return array();
	}

	$list = array();
	foreach ( $terms as $term ) {
		if ( $term instanceof WP_Term ) {
			$list[] = $term;
		}
	}

	return $list;
}

/**
 * Cart or checkout, where a fixed control would cover the order button.
 *
 * @return bool
 */
function gj_storefront_is_cart_or_checkout() {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return true;
	}

	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return true;
	}

	return false;
}

/**
 * Support link. Hidden when Fashion Store Checkout has no number.
 *
 * @param string $class CSS class.
 */
function gj_storefront_whatsapp_link( $class ) {
	if ( ! function_exists( 'gj_whatsapp_url' ) ) {
		return;
	}

	$url = gj_whatsapp_url();
	if ( '' === $url ) {
		return;
	}

	echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">';
	echo esc_html__( 'WhatsApp support', 'garments-jewellery' );
	echo '</a>';
}

/**
 * Announcement using Customizer text, then the configured tagline.
 *
 * @param array<string, mixed> $public Public config.
 */
function gj_storefront_render_announcement( $public ) {
	if ( ! gj_storefront_announce_enabled() ) {
		return;
	}

	$text = gj_storefront_announce_text( $public );
	if ( '' === $text ) {
		return;
	}

	echo '<div class="gj-storefront gj-storefront-announce" id="gj-announcement" data-key="' . esc_attr( md5( $text ) ) . '" role="region" aria-label="' . esc_attr__( 'Announcement', 'garments-jewellery' ) . '">';
	echo '<div class="gj-storefront-wrap gj-storefront-announce-inner">';
	echo '<p>' . esc_html( $text ) . '</p>';
	echo '<button type="button" class="gj-storefront-dismiss" data-gj-announce-dismiss>';
	echo '<span class="screen-reader-text">' . esc_html__( 'Close announcement', 'garments-jewellery' ) . '</span>';
	gj_storefront_icon( 'close' );
	echo '</button>';
	echo '</div></div>';
}

/**
 * Header: brand, navigation, and shopping tools.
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

	echo '<nav id="gj-navigation" class="gj-storefront-nav" aria-label="' . esc_attr__( 'Primary', 'garments-jewellery' ) . '">';
	echo '<button type="button" class="gj-storefront-nav-close" data-gj-nav-close>';
	gj_storefront_icon( 'close' );
	echo '<span>' . esc_html__( 'Close menu', 'garments-jewellery' ) . '</span>';
	echo '</button>';
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'menu_class'     => 'gj-storefront-menu',
			'container'      => false,
			'fallback_cb'    => 'gj_storefront_menu_fallback',
			'depth'          => 2,
		)
	);
	if ( 'header' === gj_storefront_whatsapp_placement() ) {
		gj_storefront_whatsapp_link( 'gj-storefront-nav-support' );
	}
	echo '</nav>';

	echo '<div class="gj-storefront-tools">';
	gj_storefront_search();
	gj_storefront_account();
	gj_storefront_saved_link();
	gj_storefront_cart();
	echo '</div>';

	echo '<button type="button" class="gj-storefront-nav-toggle" data-gj-nav-toggle aria-controls="gj-navigation" aria-expanded="false">';
	echo '<span class="screen-reader-text">' . esc_html__( 'Menu', 'garments-jewellery' ) . '</span>';
	gj_storefront_icon( 'menu' );
	echo '</button>';
	echo '</div>';
	echo '<noscript><style>@media (max-width: 63.99rem){.gj-store .gj-storefront-nav{display:block;position:static}.gj-store .gj-storefront-nav-toggle,.gj-store .gj-storefront-nav-close{display:none}}</style></noscript>';
	echo '</header>';
}

/**
 * Product search disclosure. Native details, so it works without JavaScript.
 */
function gj_storefront_search() {
	echo '<details class="gj-storefront-search">';
	echo '<summary>';
	echo '<span class="screen-reader-text">' . esc_html__( 'Search the shop', 'garments-jewellery' ) . '</span>';
	gj_storefront_icon( 'search' );
	echo '</summary>';
	echo '<div class="gj-storefront-search-panel" id="gj-search">';
	echo '<p class="gj-storefront-search-label">' . esc_html__( 'Search the shop', 'garments-jewellery' ) . '</p>';
	if ( function_exists( 'get_product_search_form' ) ) {
		get_product_search_form();
	} elseif ( function_exists( 'get_search_form' ) ) {
		get_search_form();
	}
	echo '</div></details>';
}

/**
 * Account entry.
 */
function gj_storefront_account() {
	$url = gj_storefront_account_url();
	if ( '' === $url ) {
		return;
	}

	$label = __( 'Account', 'garments-jewellery' );
	if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() ) {
		$label = __( 'My account', 'garments-jewellery' );
	}

	echo '<a class="gj-storefront-tool" href="' . esc_url( $url ) . '">';
	gj_storefront_icon( 'account' );
	echo '<span class="screen-reader-text">' . esc_html( $label ) . '</span>';
	echo '</a>';
}

/**
 * Saved items entry. Guests go to the account screen to sign in.
 */
function gj_storefront_saved_link() {
	$url = gj_storefront_saved_url();
	if ( '' === $url || ! function_exists( 'wc_get_page_permalink' ) ) {
		return;
	}

	$logged_in = function_exists( 'is_user_logged_in' ) && is_user_logged_in();
	$count     = $logged_in ? count( gj_storefront_saved_ids() ) : 0;
	$label     = $logged_in
		? __( 'Saved items', 'garments-jewellery' )
		: __( 'Sign in to view saved items', 'garments-jewellery' );

	echo '<a class="gj-storefront-tool gj-storefront-saved" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '">';
	gj_storefront_icon( 'heart' );
	if ( $logged_in ) {
		echo '<span>' . esc_html( (string) $count ) . '</span>';
	}
	echo '</a>';
}

/**
 * Footer menu, information links, and configured contact details.
 */
function gj_storefront_render_footer() {
	$public  = gj_storefront_public();
	$name    = gj_storefront_brand_name( $public );
	$tagline = isset( $public['tagline'] ) ? trim( (string) $public['tagline'] ) : '';
	$contact = gj_storefront_contact( $public );
	$year    = function_exists( 'date_i18n' ) ? date_i18n( 'Y' ) : gmdate( 'Y' );
	$support = 'footer' === gj_storefront_whatsapp_placement() && function_exists( 'gj_whatsapp_url' ) && '' !== gj_whatsapp_url();

	echo '<footer class="gj-storefront gj-storefront-footer" id="colophon">';
	echo '<div class="gj-storefront-wrap gj-storefront-footer-grid">';
	echo '<div>';
	echo '<p class="gj-storefront-footer-name">' . esc_html( $name ) . '</p>';
	if ( '' !== $tagline ) {
		echo '<p class="gj-storefront-footer-about">' . esc_html( $tagline ) . '</p>';
	} else {
		echo '<p class="gj-storefront-footer-about">' . esc_html__( 'Garments and jewellery.', 'garments-jewellery' ) . '</p>';
	}
	echo '</div>';

	echo '<nav aria-label="' . esc_attr__( 'Footer', 'garments-jewellery' ) . '">';
	echo '<h2 class="gj-storefront-kicker">' . esc_html__( 'Explore', 'garments-jewellery' ) . '</h2>';
	wp_nav_menu(
		array(
			'theme_location' => 'footer',
			'menu_class'     => 'gj-storefront-footer-menu',
			'container'      => false,
			'fallback_cb'    => 'gj_storefront_footer_fallback',
			'depth'          => 1,
		)
	);
	echo '</nav>';

	if ( '' !== $contact['email'] || '' !== $contact['phone'] || '' !== $contact['address'] || '' !== $contact['hours'] || $support ) {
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
		if ( $support ) {
			echo '<li>';
			gj_storefront_whatsapp_link( 'gj-storefront-footer-support' );
			echo '</li>';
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
 * Fixed support link. It is not rendered on cart or checkout.
 */
function gj_storefront_render_whatsapp_corner() {
	if ( 'corner' !== gj_storefront_whatsapp_placement() || gj_storefront_is_cart_or_checkout() ) {
		return;
	}

	echo '<div class="gj-storefront gj-storefront-corner">';
	gj_storefront_whatsapp_link( 'gj-storefront-corner-link' );
	echo '</div>';
}

/**
 * Published information pages for the footer.
 *
 * @return array<int, array<string, string>>
 */
function gj_storefront_info_links() {
	$pages = array(
		'about'           => __( 'About us', 'garments-jewellery' ),
		'contact'         => __( 'Contact us', 'garments-jewellery' ),
		'faqs'            => __( 'FAQs', 'garments-jewellery' ),
		'shipping'        => __( 'Shipping and delivery', 'garments-jewellery' ),
		'returns'         => __( 'Returns and exchanges', 'garments-jewellery' ),
		'size-guide'      => __( 'Size guide', 'garments-jewellery' ),
		'product-care'    => __( 'Product care', 'garments-jewellery' ),
		'payment-methods' => __( 'Payment methods', 'garments-jewellery' ),
		'privacy'         => __( 'Privacy policy', 'garments-jewellery' ),
		'terms'           => __( 'Terms and conditions', 'garments-jewellery' ),
	);

	$links = array();
	foreach ( $pages as $slug => $label ) {
		$url = gj_storefront_published_page_url( $slug );
		if ( '' === $url ) {
			continue;
		}
		$links[] = array(
			'url'   => $url,
			'label' => $label,
		);
	}

	return $links;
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
	gj_storefront_icon( 'bag' );
	echo '<span>' . esc_html( (string) $count ) . '</span>';
	echo '</a>';
}

/**
 * Replace the cart link after WooCommerce refreshes fragments.
 *
 * @param array<string, string> $fragments Cart fragments.
 * @return array<string, string>
 */
function gj_storefront_cart_fragment( $fragments ) {
	if ( ! is_array( $fragments ) ) {
		return array();
	}

	ob_start();
	gj_storefront_cart();
	$fragments['a.gj-storefront-cart'] = (string) ob_get_clean();

	return $fragments;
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

/**
 * Footer fallback when the location has no menu yet.
 */
function gj_storefront_footer_fallback() {
	echo '<ul class="gj-storefront-footer-menu">';
	$shop = gj_storefront_shop_url();
	if ( '' !== $shop ) {
		echo '<li><a href="' . esc_url( $shop ) . '">' . esc_html__( 'Shop', 'garments-jewellery' ) . '</a></li>';
	}
	foreach ( gj_storefront_info_links() as $link ) {
		echo '<li><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a></li>';
	}
	echo '</ul>';
}
