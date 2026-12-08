<?php
/**
 * Homepage sections. Copy comes from the brand config and the catalogue.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Homepage sections.
 */
function gj_storefront_render_home() {
	$public = gj_storefront_public();
	echo '<div class="gj-storefront gj-storefront-home">';
	gj_storefront_render_hero( $public );
	gj_storefront_render_categories();
	gj_storefront_render_seasonal();
	gj_storefront_render_arrivals();
	gj_storefront_render_featured();
	gj_storefront_render_bestsellers();
	gj_storefront_render_sale();
	gj_storefront_render_benefits( $public );
	echo '</div>';
}

/**
 * Promotional homepage fields from Fashion Store Operations.
 *
 * Empty values keep the storefront wording.
 *
 * @return array<string, string>
 */
function gj_storefront_homepage_copy() {
	$copy = array(
		'announcement'    => '',
		'hero_kicker'     => __( 'Garments and jewellery', 'garments-jewellery' ),
		'hero_text'       => '',
		'primary_label'   => __( 'Shop', 'garments-jewellery' ),
		'primary_url'     => '',
		'secondary_label' => __( 'New arrivals', 'garments-jewellery' ),
		'secondary_url'   => '#gj-new-arrivals',
		'featured_intro'  => __( 'Products marked as featured in the catalogue.', 'garments-jewellery' ),
	);

	$filtered = apply_filters( 'gj_operations_homepage', $copy );
	if ( ! is_array( $filtered ) ) {
		return $copy;
	}

	foreach ( $copy as $key => $default ) {
		if ( ! isset( $filtered[ $key ] ) || ! is_string( $filtered[ $key ] ) ) {
			continue;
		}
		$value = trim( wp_strip_all_tags( $filtered[ $key ] ) );
		if ( '' !== $value ) {
			$copy[ $key ] = $value;
		}
	}

	return $copy;
}

/**
 * Editorial hero. A category photograph is used only when the catalogue has one.
 *
 * @param array<string, mixed> $public Public config.
 */
function gj_storefront_render_hero( $public ) {
	$name     = gj_storefront_brand_name( $public );
	$tagline  = isset( $public['tagline'] ) ? trim( (string) $public['tagline'] ) : '';
	$shop     = gj_storefront_shop_url();
	$image_id = gj_storefront_hero_image_id();
	$class    = 'gj-storefront-hero' . ( $image_id ? ' gj-storefront-hero-split' : '' );

	echo '<section class="' . esc_attr( $class ) . '" aria-labelledby="gj-hero-title">';
	echo '<div class="gj-storefront-wrap gj-storefront-hero-grid">';
	echo '<div class="gj-storefront-hero-copy">';
	$copy     = gj_storefront_homepage_copy();
	$lede     = '' !== $copy['hero_text'] ? $copy['hero_text'] : $tagline;
	$primary  = '' !== $copy['primary_url'] ? $copy['primary_url'] : $shop;
	$second   = '' !== $copy['secondary_url'] ? $copy['secondary_url'] : '#gj-new-arrivals';
	echo '<p class="gj-storefront-kicker">' . esc_html( $copy['hero_kicker'] ) . '</p>';
	echo '<h1 id="gj-hero-title">' . esc_html( $name ) . '</h1>';
	if ( '' !== $lede ) {
		echo '<p class="gj-storefront-lede">' . esc_html( $lede ) . '</p>';
	} else {
		echo '<p class="gj-storefront-lede">' . esc_html__( 'Browse the garments and jewellery published in the shop catalogue.', 'garments-jewellery' ) . '</p>';
	}
	echo '<div class="gj-storefront-actions">';
	if ( '' !== $primary && '' !== $copy['primary_label'] ) {
		echo '<a class="gj-storefront-button" href="' . esc_url( $primary ) . '">' . esc_html( $copy['primary_label'] ) . '</a>';
	}
	if ( '' !== $second && '' !== $copy['secondary_label'] ) {
		echo '<a class="gj-storefront-button gj-storefront-button-ghost" href="' . esc_url( $second ) . '">' . esc_html( $copy['secondary_label'] ) . '</a>';
	}
	echo '</div></div>';

	if ( $image_id ) {
		echo '<div class="gj-storefront-hero-media">';
		echo wp_get_attachment_image(
			$image_id,
			'large',
			false,
			array(
				'class'    => 'gj-storefront-hero-img',
				'alt'      => gj_storefront_hero_image_alt(),
				'loading'  => 'eager',
				'decoding' => 'async',
			)
		);
		echo '</div>';
	}

	echo '</div></section>';
}

/**
 * First catalogue thumbnail that can stand in as the hero photograph.
 *
 * @return int
 */
function gj_storefront_hero_image_id() {
	foreach ( array( array( 'garments' ), array( 'jewellery', 'jewelry' ) ) as $slugs ) {
		$term = gj_storefront_category( $slugs );
		if ( ! $term instanceof WP_Term || ! function_exists( 'get_term_meta' ) ) {
			continue;
		}
		$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
		if ( $image_id > 0 ) {
			return $image_id;
		}
	}

	return 0;
}

/**
 * Alt text for the hero photograph.
 *
 * @return string
 */
function gj_storefront_hero_image_alt() {
	foreach ( array( array( 'garments' ), array( 'jewellery', 'jewelry' ) ) as $slugs ) {
		$term = gj_storefront_category( $slugs );
		if ( ! $term instanceof WP_Term || ! function_exists( 'get_term_meta' ) ) {
			continue;
		}
		$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
		if ( $image_id > 0 ) {
			return $term->name;
		}
	}

	return '';
}

/**
 * Garments and jewellery panels, plus their child categories.
 */
function gj_storefront_render_categories() {
	echo '<section class="gj-storefront-section" id="gj-categories" aria-labelledby="gj-categories-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Collections', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-categories-title">' . esc_html__( 'Garments and jewellery', 'garments-jewellery' ) . '</h2>';
	echo '<div class="gj-storefront-cats">';
	gj_storefront_category_panel( array( 'garments' ), __( 'Garments', 'garments-jewellery' ) );
	gj_storefront_category_panel( array( 'jewellery', 'jewelry' ), __( 'Jewellery', 'garments-jewellery' ) );
	echo '</div>';
	gj_storefront_render_child_index();
	echo '</div></section>';
}

/**
 * Text index of child categories. Empty branches are omitted.
 */
function gj_storefront_render_child_index() {
	$groups = array(
		array(
			'title' => __( 'Garments', 'garments-jewellery' ),
			'slugs' => array( 'garments' ),
		),
		array(
			'title' => __( 'Jewellery', 'garments-jewellery' ),
			'slugs' => array( 'jewellery', 'jewelry' ),
		),
	);

	$visible = array();
	foreach ( $groups as $group ) {
		$terms = gj_storefront_child_terms( $group['slugs'] );
		if ( array() !== $terms ) {
			$group['terms'] = $terms;
			$visible[]      = $group;
		}
	}

	if ( array() === $visible ) {
		return;
	}

	echo '<div class="gj-storefront-groups">';
	foreach ( $visible as $group ) {
		echo '<div>';
		echo '<h3>' . esc_html( $group['title'] ) . '</h3>';
		echo '<ul class="gj-storefront-child-list">';
		foreach ( $group['terms'] as $term ) {
			$link = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			echo '<li><a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a></li>';
		}
		echo '</ul></div>';
	}
	echo '</div>';
}

/**
 * Catalogue setup notes are instructions to the merchant, not customer copy.
 *
 * @param string $description Term description, possibly with markup.
 * @return string
 */
function gj_storefront_public_term_description( $description ) {
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $description;
	}

	if ( gj_storefront_is_catalogue_note( trim( wp_strip_all_tags( (string) $description ) ) ) ) {
		return '';
	}

	return $description;
}

/**
 * Hide the same catalogue instruction on a category archive.
 *
 * WooCommerce prints the term field directly, so the term_description filter
 * does not cover that page.
 *
 * @param string $description Raw term description.
 * @return string
 */
function gj_storefront_archive_description( $description ) {
	if ( gj_storefront_is_catalogue_note( trim( wp_strip_all_tags( (string) $description ) ) ) ) {
		return '';
	}

	return $description;
}

/**
 * Plain public description. Internal catalogue notes stay blank.
 *
 * @param string $description Term description.
 * @return string
 */
function gj_storefront_public_description( $description ) {
	$plain = trim( wp_strip_all_tags( (string) $description ) );
	if ( gj_storefront_is_catalogue_note( $plain ) ) {
		return '';
	}

	return $plain;
}

/**
 * Whether a sentence was seeded as a catalogue instruction.
 *
 * @param string $text Plain text.
 * @return bool
 */
function gj_storefront_is_catalogue_note( $text ) {
	$notes = array(
		'Clothing catalogue. Put each garment in the child category that matches it.',
		'Jewellery catalogue. Put each piece in the child category that matches it.',
	);

	return in_array( $text, $notes, true );
}

/**
 * One category panel.
 *
 * @param string[] $slugs Candidate slugs.
 * @param string   $title Visible title.
 */
function gj_storefront_category_panel( $slugs, $title ) {
	$term     = gj_storefront_category( $slugs );
	$url      = '';
	$text     = '';
	$image_id = 0;

	if ( $term instanceof WP_Term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$url = $link;
		}
		$text     = gj_storefront_public_description( term_description( $term ) );
		$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
		if ( '' !== $term->name ) {
			$title = $term->name;
		}
	}

	gj_storefront_term_panel( $title, $url, $text, $image_id, ! $term instanceof WP_Term );
}

/**
 * Category panel markup.
 *
 * @param string $title    Visible title.
 * @param string $url      Destination. Empty when the term is missing.
 * @param string $text     Term description.
 * @param int    $image_id Attachment id.
 * @param bool   $missing  Whether the catalogue term is absent.
 */
function gj_storefront_term_panel( $title, $url, $text, $image_id, $missing ) {
	$class = 'gj-storefront-cat' . ( $image_id ? ' gj-storefront-cat-image' : '' );
	if ( '' !== $url ) {
		echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">';
	} else {
		echo '<article class="' . esc_attr( $class ) . '">';
	}

	if ( $image_id && function_exists( 'wp_get_attachment_image' ) ) {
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
	} elseif ( $missing ) {
		echo '<p>' . esc_html__( 'This category is not in the catalogue yet.', 'garments-jewellery' ) . '</p>';
	}
	if ( '' !== $url ) {
		echo '<span class="gj-storefront-cat-action">' . esc_html__( 'View collection', 'garments-jewellery' ) . '</span>';
	}
	echo '</span>';
	echo '' !== $url ? '</a>' : '</article>';
}

/**
 * Seasonal categories the catalogue actually contains.
 *
 * @return WP_Term[]
 */
function gj_storefront_seasonal_terms() {
	if ( ! function_exists( 'taxonomy_exists' ) || ! taxonomy_exists( 'product_cat' ) || ! function_exists( 'get_terms' ) ) {
		return array();
	}

	$slugs = array( 'seasonal', 'season', 'eid', 'wedding', 'festive', 'summer', 'winter', 'bridal', 'formal' );
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'slug'       => $slugs,
			'hide_empty' => false,
			'number'     => 3,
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
 * Seasonal collections. Omitted until a matching category exists.
 */
function gj_storefront_render_seasonal() {
	$terms = gj_storefront_seasonal_terms();
	if ( array() === $terms ) {
		return;
	}

	echo '<section class="gj-storefront-section gj-storefront-band" id="gj-seasonal" aria-labelledby="gj-seasonal-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html__( 'Season', 'garments-jewellery' ) . '</p>';
	echo '<h2 id="gj-seasonal-title">' . esc_html__( 'Seasonal collections', 'garments-jewellery' ) . '</h2>';
	echo '<div class="gj-storefront-cats">';
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		$url  = is_wp_error( $link ) ? '' : $link;
		$text = gj_storefront_public_description( term_description( $term ) );
		$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
		gj_storefront_term_panel( $term->name, $url, $text, $image_id, false );
	}
	echo '</div></div></section>';
}

/**
 * Latest published products.
 */
function gj_storefront_render_arrivals() {
	$shop = gj_storefront_shop_url();
	echo '<section class="gj-storefront-section" id="gj-new-arrivals" aria-labelledby="gj-arrivals-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<div class="gj-storefront-head">';
	echo '<div><p class="gj-storefront-kicker">' . esc_html__( 'Latest', 'garments-jewellery' ) . '</p>';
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
 * A labelled product rail that is omitted when it has no products.
 *
 * @param string               $id         Section id.
 * @param string               $kicker     Small label.
 * @param string               $title      Heading.
 * @param string               $lede       Supporting sentence.
 * @param array<string, mixed> $query_args Product query.
 */
function gj_storefront_render_product_rail( $id, $kicker, $title, $lede, $query_args ) {
	gj_storefront_render_product_section( $id, $kicker, $title, $lede, gj_storefront_get_products( $query_args ) );
}

/**
 * A labelled product rail that is omitted when the list is empty.
 *
 * @param string             $id       Section id.
 * @param string             $kicker   Small label.
 * @param string             $title    Heading.
 * @param string             $lede     Supporting sentence.
 * @param array<int, object>|null $products Products. Null hides the section.
 */
function gj_storefront_render_product_section( $id, $kicker, $title, $lede, $products ) {
	if ( null === $products || array() === $products ) {
		return;
	}

	echo '<section class="gj-storefront-section gj-storefront-band" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<p class="gj-storefront-kicker">' . esc_html( $kicker ) . '</p>';
	echo '<h2 id="' . esc_attr( $id ) . '-title">' . esc_html( $title ) . '</h2>';
	if ( '' !== $lede ) {
		echo '<p class="gj-storefront-lede">' . esc_html( $lede ) . '</p>';
	}
	gj_storefront_render_product_list( $products );
	echo '</div></section>';
}

/**
 * Products flagged as featured in WooCommerce.
 */
function gj_storefront_render_featured() {
	$copy = gj_storefront_homepage_copy();
	gj_storefront_render_product_rail(
		'gj-featured',
		__( 'Selected', 'garments-jewellery' ),
		__( 'Featured', 'garments-jewellery' ),
		$copy['featured_intro'],
		array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'featured'   => true,
			'limit'      => 4,
			'orderby'    => 'date',
			'order'      => 'DESC',
		)
	);
}

/**
 * Products with recorded sales. An empty result is not filled with other products.
 */
function gj_storefront_render_bestsellers() {
	gj_storefront_render_product_section(
		'gj-bestsellers',
		__( 'Most ordered', 'garments-jewellery' ),
		__( 'Best sellers', 'garments-jewellery' ),
		'',
		gj_storefront_bestseller_products( 4 )
	);
}

/**
 * Products whose sale price is below the regular price.
 */
function gj_storefront_render_sale() {
	gj_storefront_render_product_section(
		'gj-sale',
		__( 'Reduced prices', 'garments-jewellery' ),
		__( 'Sale', 'garments-jewellery' ),
		__( 'Products with a sale price in the catalogue.', 'garments-jewellery' ),
		gj_storefront_sale_products( 4 )
	);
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

	echo '<section class="gj-storefront-section" id="gj-benefits" aria-labelledby="gj-benefits-title">';
	echo '<div class="gj-storefront-wrap">';
	echo '<h2 id="gj-benefits-title" class="screen-reader-text">' . esc_html__( 'Shopping notes', 'garments-jewellery' ) . '</h2>';
	echo '<ul class="gj-storefront-benefits">';
	foreach ( $visible as $item ) {
		echo '<li><h3>' . esc_html( $item[0] ) . '</h3><p>' . esc_html( $item[1] ) . '</p></li>';
	}
	echo '</ul></div></section>';
}
