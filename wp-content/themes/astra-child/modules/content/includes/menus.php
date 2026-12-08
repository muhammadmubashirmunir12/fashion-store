<?php
/**
 * Primary and footer menus.
 *
 * A location that already has a menu is left alone.
 * After this module creates a menu, newly published pages can be appended.
 * Items the merchant added are not removed.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Create or update the module menus.
 */
function gj_content_ensure_menus() {
	if ( ! function_exists( 'wp_create_nav_menu' ) || ! function_exists( 'get_theme_mod' ) ) {
		return;
	}

	gj_content_ensure_menu(
		'primary',
		'gj_content_menu_primary',
		__( 'Store primary', 'garments-jewellery' ),
		'gj_content_primary_items'
	);
	gj_content_ensure_menu(
		'footer',
		'gj_content_menu_footer',
		__( 'Store footer', 'garments-jewellery' ),
		'gj_content_footer_items'
	);
}

/**
 * Ensure one theme location.
 *
 * @param string $location   Theme location.
 * @param string $option_key Option that stores this module's menu id.
 * @param string $name       Menu name used on creation.
 * @param string $items_cb   Callback that returns items.
 */
function gj_content_ensure_menu( $location, $option_key, $name, $items_cb ) {
	$locations = get_theme_mod( 'nav_menu_locations' );
	if ( ! is_array( $locations ) ) {
		$locations = array();
	}

	$assigned = isset( $locations[ $location ] ) ? (int) $locations[ $location ] : 0;
	$ours     = (int) get_option( $option_key, 0 );

	if ( $assigned && $assigned !== $ours ) {
		return;
	}

	if ( ! $assigned ) {
		if ( $ours ) {
			return;
		}

		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) || ! is_int( $menu_id ) ) {
			return;
		}

		update_option( $option_key, $menu_id, false );
		$locations[ $location ] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
		$assigned = $menu_id;
	}

	if ( function_exists( $items_cb ) ) {
		gj_content_sync_items( $assigned, call_user_func( $items_cb ) );
	}
}

/**
 * Append missing items. Existing items stay where the merchant put them.
 *
 * @param int                                   $menu_id Menu id.
 * @param array<int, array<string, string|int>> $items   Items to ensure.
 */
function gj_content_sync_items( $menu_id, $items ) {
	if ( $menu_id < 1 || ! function_exists( 'wp_get_nav_menu_items' ) || ! function_exists( 'wp_update_nav_menu_item' ) ) {
		return;
	}

	$existing = wp_get_nav_menu_items( $menu_id );
	$seen     = array();
	if ( is_array( $existing ) ) {
		foreach ( $existing as $item ) {
			if ( ! is_object( $item ) ) {
				continue;
			}
			$seen[] = (string) $item->type . ':' . (string) $item->object . ':' . (string) $item->object_id . ':' . (string) $item->url;
		}
	}

	foreach ( $items as $item ) {
		$key = (string) $item['type'] . ':' . (string) $item['object'] . ':' . (string) $item['object_id'] . ':' . (string) $item['url'];
		if ( in_array( $key, $seen, true ) ) {
			continue;
		}

		$args = array(
			'menu-item-title'     => (string) $item['title'],
			'menu-item-type'      => (string) $item['type'],
			'menu-item-status'    => 'publish',
			'menu-item-object'    => (string) $item['object'],
			'menu-item-object-id' => (int) $item['object_id'],
			'menu-item-url'       => (string) $item['url'],
		);

		$result = wp_update_nav_menu_item( $menu_id, 0, $args );
		if ( ! is_wp_error( $result ) ) {
			$seen[] = $key;
		}
	}
}

/**
 * Primary menu items that exist right now.
 *
 * @return array<int, array<string, string|int>>
 */
function gj_content_primary_items() {
	$items   = array();
	$items[] = gj_content_custom_item( __( 'Home', 'garments-jewellery' ), home_url( '/' ) );

	$shop = gj_content_shop_item();
	if ( null !== $shop ) {
		$items[] = $shop;
	}

	foreach ( array( 'garments', 'jewellery' ) as $slug ) {
		$item = gj_content_term_item( $slug );
		if ( null !== $item ) {
			$items[] = $item;
		}
	}

	foreach ( array( 'about', 'contact' ) as $slug ) {
		$item = gj_content_page_item( $slug );
		if ( null !== $item ) {
			$items[] = $item;
		}
	}

	return $items;
}

/**
 * Footer menu items that are published.
 *
 * @return array<int, array<string, string|int>>
 */
function gj_content_footer_items() {
	$items = array();
	$shop  = gj_content_shop_item();
	if ( null !== $shop ) {
		$items[] = $shop;
	}

	$slugs = array( 'about', 'contact', 'faqs', 'shipping', 'returns', 'size-guide', 'product-care', 'payment-methods', 'privacy', 'terms' );
	foreach ( $slugs as $slug ) {
		$item = gj_content_page_item( $slug );
		if ( null !== $item ) {
			$items[] = $item;
		}
	}

	return $items;
}

/**
 * Custom link item.
 *
 * @param string $title Label.
 * @param string $url   URL.
 * @return array<string, string|int>
 */
function gj_content_custom_item( $title, $url ) {
	return array(
		'title'     => $title,
		'type'      => 'custom',
		'object'    => 'custom',
		'object_id' => 0,
		'url'       => $url,
	);
}

/**
 * Shop page item, when WooCommerce has one.
 *
 * @return array<string, string|int>|null
 */
function gj_content_shop_item() {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return null;
	}

	$page_id = (int) wc_get_page_id( 'shop' );
	if ( $page_id < 1 || ! function_exists( 'get_post' ) ) {
		return null;
	}

	$page = get_post( $page_id );
	if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status ) {
		return null;
	}

	return array(
		'title'     => $page->post_title,
		'type'      => 'post_type',
		'object'    => 'page',
		'object_id' => $page_id,
		'url'       => '',
	);
}

/**
 * Published page item.
 *
 * @param string $slug Page slug.
 * @return array<string, string|int>|null
 */
function gj_content_page_item( $slug ) {
	if ( ! function_exists( 'gj_content_find_page' ) ) {
		return null;
	}

	$page = gj_content_find_page( $slug );
	if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status ) {
		return null;
	}

	return array(
		'title'     => $page->post_title,
		'type'      => 'post_type',
		'object'    => 'page',
		'object_id' => (int) $page->ID,
		'url'       => '',
	);
}

/**
 * Product category item.
 *
 * @param string $slug Category slug.
 * @return array<string, string|int>|null
 */
function gj_content_term_item( $slug ) {
	if ( ! function_exists( 'taxonomy_exists' ) || ! taxonomy_exists( 'product_cat' ) ) {
		return null;
	}

	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term instanceof WP_Term ) {
		return null;
	}

	return array(
		'title'     => $term->name,
		'type'      => 'taxonomy',
		'object'    => 'product_cat',
		'object_id' => (int) $term->term_id,
		'url'       => '',
	);
}
