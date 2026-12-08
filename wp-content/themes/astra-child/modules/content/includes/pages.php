<?php
/**
 * Editable WordPress pages. Existing pages are left unchanged.
 *
 * Contact, shipping, returns, and terms stay drafts until the business
 * facts they depend on are present. Copy does not invent those facts.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page definitions. The builder and status callbacks are named functions.
 *
 * @return array<string, array<string, string>>
 */
function gj_content_definitions() {
	return array(
		'about'           => array(
			'title'   => __( 'About Us', 'garments-jewellery' ),
			'builder' => 'gj_content_html_about',
			'status'  => 'gj_content_status_publish',
		),
		'contact'         => array(
			'title'   => __( 'Contact Us', 'garments-jewellery' ),
			'builder' => 'gj_content_html_contact',
			'status'  => 'gj_content_status_contact',
		),
		'faqs'            => array(
			'title'   => __( 'FAQs', 'garments-jewellery' ),
			'builder' => 'gj_content_html_faqs',
			'status'  => 'gj_content_status_publish',
		),
		'shipping'        => array(
			'title'   => __( 'Shipping and Delivery', 'garments-jewellery' ),
			'builder' => 'gj_content_html_shipping',
			'status'  => 'gj_content_status_shipping',
		),
		'returns'         => array(
			'title'   => __( 'Returns and Exchanges', 'garments-jewellery' ),
			'builder' => 'gj_content_html_returns',
			'status'  => 'gj_content_status_returns',
		),
		'privacy'         => array(
			'title'   => __( 'Privacy Policy', 'garments-jewellery' ),
			'builder' => 'gj_content_html_privacy',
			'status'  => 'gj_content_status_publish',
		),
		'terms'           => array(
			'title'   => __( 'Terms and Conditions', 'garments-jewellery' ),
			'builder' => 'gj_content_html_terms',
			'status'  => 'gj_content_status_terms',
		),
		'size-guide'      => array(
			'title'   => __( 'Size Guide', 'garments-jewellery' ),
			'builder' => 'gj_content_html_size',
			'status'  => 'gj_content_status_publish',
		),
		'product-care'    => array(
			'title'   => __( 'Product Care Guide', 'garments-jewellery' ),
			'builder' => 'gj_content_html_care',
			'status'  => 'gj_content_status_publish',
		),
		'payment-methods' => array(
			'title'   => __( 'Payment Methods', 'garments-jewellery' ),
			'builder' => 'gj_content_html_payment',
			'status'  => 'gj_content_status_publish',
		),
	);
}

/**
 * Public config, or an empty array outside WordPress helpers.
 *
 * @return array<string, mixed>
 */
function gj_content_public() {
	if ( function_exists( 'gj_public_config' ) ) {
		$public = gj_public_config();
		if ( is_array( $public ) ) {
			return $public;
		}
	}

	return array();
}

/**
 * One public fact.
 *
 * @param string $group Group key.
 * @param string $key   Value key.
 * @return string
 */
function gj_content_fact( $group, $key ) {
	$public = gj_content_public();
	if ( ! isset( $public[ $group ] ) || ! is_array( $public[ $group ] ) || ! isset( $public[ $group ][ $key ] ) ) {
		return '';
	}

	return trim( (string) $public[ $group ][ $key ] );
}

/**
 * Brand name from config.
 *
 * @return string
 */
function gj_content_brand() {
	$public = gj_content_public();
	$name   = isset( $public['brandName'] ) ? trim( (string) $public['brandName'] ) : '';
	if ( '' !== $name ) {
		return $name;
	}

	return 'Garments & Jewellery';
}

/**
 * Whether a customer can be given a real contact method.
 *
 * @return bool
 */
function gj_content_has_contact() {
	if ( '' !== gj_content_fact( 'business', 'email' ) || '' !== gj_content_fact( 'business', 'phone' ) || '' !== gj_content_fact( 'business', 'address' ) ) {
		return true;
	}

	$public = gj_content_public();
	return isset( $public['whatsappUrl'] ) && '' !== trim( (string) $public['whatsappUrl'] );
}

/**
 * Always publish.
 *
 * @return string
 */
function gj_content_status_publish() {
	return 'publish';
}

/**
 * Contact stays a draft until a real contact method exists.
 *
 * @return string
 */
function gj_content_status_contact() {
	return gj_content_has_contact() ? 'publish' : 'draft';
}

/**
 * Shipping stays a draft until the business supplies a shipping note.
 *
 * @return string
 */
function gj_content_status_shipping() {
	return '' !== gj_content_fact( 'store', 'shippingNote' ) ? 'publish' : 'draft';
}

/**
 * Returns stay a draft until there is a way to contact the shop.
 *
 * @return string
 */
function gj_content_status_returns() {
	return gj_content_has_contact() ? 'publish' : 'draft';
}

/**
 * Terms stay a draft until a legal name is on record.
 *
 * @return string
 */
function gj_content_status_terms() {
	return '' !== gj_content_fact( 'business', 'legalName' ) ? 'publish' : 'draft';
}

/**
 * Paragraph.
 *
 * @param string $text Plain text.
 * @return string
 */
function gj_content_p( $text ) {
	return '<p>' . esc_html( $text ) . '</p>';
}

/**
 * Heading.
 *
 * @param string $text Plain text.
 * @return string
 */
function gj_content_h2( $text ) {
	return '<h2>' . esc_html( $text ) . '</h2>';
}

/**
 * About page.
 *
 * @return string
 */
function gj_content_html_about() {
	$name    = gj_content_brand();
	$tagline = '';
	$public  = gj_content_public();
	if ( isset( $public['tagline'] ) ) {
		$tagline = trim( (string) $public['tagline'] );
	}

	$html  = gj_content_p(
		sprintf(
			/* translators: %s: brand name. */
			__( '%s is a garments and jewellery shop. Products, prices, and photographs are shown on each product in the catalogue.', 'garments-jewellery' ),
			$name
		)
	);
	if ( '' !== $tagline ) {
		$html .= gj_content_p( $tagline );
	}

	$cod = gj_content_fact( 'store', 'codDescription' );
	if ( '' !== $cod ) {
		$html .= gj_content_p( $cod );
	}

	$legal = gj_content_fact( 'business', 'legalName' );
	if ( '' !== $legal ) {
		$html .= gj_content_p(
			sprintf(
				/* translators: %s: legal name. */
				__( 'Legal name: %s.', 'garments-jewellery' ),
				$legal
			)
		);
	}

	return $html;
}

/**
 * Contact page. Only configured facts are printed.
 *
 * @return string
 */
function gj_content_html_contact() {
	$rows = array(
		__( 'Email', 'garments-jewellery' ) => gj_content_fact( 'business', 'email' ),
		__( 'Phone', 'garments-jewellery' ) => gj_content_fact( 'business', 'phone' ),
		__( 'Address', 'garments-jewellery' ) => gj_content_address(),
		__( 'Hours', 'garments-jewellery' ) => gj_content_fact( 'business', 'hours' ),
	);

	$html = '';
	$any  = false;
	foreach ( $rows as $label => $value ) {
		if ( '' === $value ) {
			continue;
		}
		$any   = true;
		$html .= '<p><strong>' . esc_html( $label ) . '</strong><br />';
		if ( __( 'Email', 'garments-jewellery' ) === $label ) {
			$html .= '<a href="' . esc_url( 'mailto:' . $value ) . '">' . esc_html( $value ) . '</a>';
		} elseif ( __( 'Phone', 'garments-jewellery' ) === $label ) {
			$dial  = preg_replace( '/[^0-9+]/', '', $value );
			$html .= '<a href="' . esc_url( 'tel:' . $dial ) . '">' . esc_html( $value ) . '</a>';
		} else {
			$html .= esc_html( $value );
		}
		$html .= '</p>';
	}

	$public = gj_content_public();
	$url    = isset( $public['whatsappUrl'] ) ? trim( (string) $public['whatsappUrl'] ) : '';
	if ( '' !== $url ) {
		$any   = true;
		$html .= '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WhatsApp support', 'garments-jewellery' ) . '</a></p>';
	}

	if ( ! $any ) {
		$html .= gj_content_p( __( 'This shop has not published an email address, phone number, street address, opening hours, or WhatsApp number.', 'garments-jewellery' ) );
	}

	return $html;
}

/**
 * Address line from the parts that exist.
 *
 * @return string
 */
function gj_content_address() {
	$parts = array();
	foreach ( array( 'address', 'city', 'country' ) as $key ) {
		$value = gj_content_fact( 'business', $key );
		if ( '' !== $value ) {
			$parts[] = $value;
		}
	}

	return implode( ', ', $parts );
}

/**
 * FAQs. Answers use only recorded shop facts.
 *
 * @return string
 */
function gj_content_html_faqs() {
	$cod      = gj_content_fact( 'store', 'codDescription' );
	$shipping = gj_content_fact( 'store', 'shippingNote' );
	$payment  = '' !== $cod ? $cod : __( 'This shop records cash on delivery as its payment method. Card payment is not offered on this website.', 'garments-jewellery' );
	$delivery = '' !== $shipping ? $shipping : __( 'A delivery charge and a delivery time have not been published. Checkout shows a shipping method only after the shop configures one.', 'garments-jewellery' );

	$items = array(
		array(
			__( 'How do I pay?', 'garments-jewellery' ),
			$payment . ' ' . __( 'Prices are listed in PKR.', 'garments-jewellery' ),
		),
		array(
			__( 'How is an order delivered?', 'garments-jewellery' ),
			$delivery,
		),
		array(
			__( 'How do I contact the shop?', 'garments-jewellery' ),
			gj_content_has_contact()
				? __( 'Use the details on the Contact page.', 'garments-jewellery' )
				: __( 'Contact details have not been published yet.', 'garments-jewellery' ),
		),
		array(
			__( 'Can I return an item?', 'garments-jewellery' ),
			__( 'The shop has not published a return window or a fee. Contact the shop before sending an item back, once contact details are available.', 'garments-jewellery' ),
		),
		array(
			__( 'How do I choose a size?', 'garments-jewellery' ),
			__( 'The size guide explains how to measure. It is not a size chart for a specific garment. Use the measurements on a product when the shop has added them.', 'garments-jewellery' ),
		),
		array(
			__( 'Is there a WhatsApp link?', 'garments-jewellery' ),
			gj_content_has_whatsapp()
				? __( 'A WhatsApp support link is shown in the place selected for this shop.', 'garments-jewellery' )
				: __( 'A WhatsApp link is shown after the shop publishes a WhatsApp number.', 'garments-jewellery' ),
		),
	);

	$html = '';
	foreach ( $items as $item ) {
		$html .= '<details class="gj-content-faq"><summary>' . esc_html( $item[0] ) . '</summary>';
		$html .= gj_content_p( $item[1] );
		$html .= '</details>';
	}

	return $html;
}

/**
 * Whether a WhatsApp URL is available.
 *
 * @return bool
 */
function gj_content_has_whatsapp() {
	$public = gj_content_public();
	return isset( $public['whatsappUrl'] ) && '' !== trim( (string) $public['whatsappUrl'] );
}

/**
 * Shipping page.
 *
 * @return string
 */
function gj_content_html_shipping() {
	$note = gj_content_fact( 'store', 'shippingNote' );
	$html = '';
	if ( '' !== $note ) {
		$html .= gj_content_p( $note );
	} else {
		$html .= gj_content_p( __( 'A delivery charge and a delivery time have not been published.', 'garments-jewellery' ) );
	}

	$html .= gj_content_p( __( 'Shipping zones and prices are set in the shop. This page does not promise a delivery date or a free-delivery amount.', 'garments-jewellery' ) );
	return $html;
}

/**
 * Returns page.
 *
 * @return string
 */
function gj_content_html_returns() {
	$html  = gj_content_p( __( 'The shop has not published a return window, an exchange rule, or a fee.', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'Contact the shop before sending an item back. Do not ship a return until the shop has agreed.', 'garments-jewellery' ) );
	if ( gj_content_has_contact() ) {
		$html .= gj_content_p( __( 'The contact details are on the Contact page.', 'garments-jewellery' ) );
	}
	return $html;
}

/**
 * Short original privacy note for cash on delivery checkout.
 *
 * @return string
 */
function gj_content_html_privacy() {
	$name  = gj_content_brand();
	$html  = gj_content_p(
		sprintf(
			/* translators: %s: brand name. */
			__( 'This note describes how %s handles a cash on delivery order placed on this website.', 'garments-jewellery' ),
			$name
		)
	);
	$html .= gj_content_p( __( 'Checkout collects the name, phone number, and delivery address you enter, together with the items in the order. The shop uses those details to deliver the order and to contact you about that order.', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'This website does not ask for a card number. Do not send card numbers or passwords through the site.', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'If you open a WhatsApp link, that conversation continues on WhatsApp rather than on this website.', 'garments-jewellery' ) );

	$email = gj_content_fact( 'business', 'email' );
	if ( '' !== $email ) {
		$html .= gj_content_p(
			sprintf(
				/* translators: %s: email address. */
				__( 'To ask about the details held for an order, email %s.', 'garments-jewellery' ),
				$email
			)
		);
	}

	return $html;
}

/**
 * Terms page. It does not name a governing law that was not supplied.
 *
 * @return string
 */
function gj_content_html_terms() {
	$name  = gj_content_brand();
	$legal = gj_content_fact( 'business', 'legalName' );
	$html  = gj_content_p(
		sprintf(
			/* translators: %s: brand name. */
			__( 'These terms apply to orders placed with %s on this website.', 'garments-jewellery' ),
			$name
		)
	);

	if ( '' !== $legal ) {
		$html .= gj_content_p(
			sprintf(
				/* translators: %s: legal name. */
				__( 'The legal name on record is %s.', 'garments-jewellery' ),
				$legal
			)
		);
	} else {
		$html .= gj_content_p( __( 'A legal name has not been published.', 'garments-jewellery' ) );
	}

	$html .= gj_content_p( __( 'Prices are listed in PKR. Payment on this website is cash on delivery. Card payment is not offered here.', 'garments-jewellery' ) );

	$cod = gj_content_fact( 'store', 'codDescription' );
	if ( '' !== $cod ) {
		$html .= gj_content_p( $cod );
	}

	$shipping = gj_content_fact( 'store', 'shippingNote' );
	$html    .= gj_content_p( '' !== $shipping ? $shipping : __( 'Delivery charges have not been published on this page. Any charge that the shop has configured is shown at checkout.', 'garments-jewellery' ) );
	$html    .= gj_content_p( __( 'A return window has not been published. See Returns and exchanges.', 'garments-jewellery' ) );

	$country = gj_content_fact( 'business', 'country' );
	if ( '' !== $country ) {
		$html .= gj_content_p(
			sprintf(
				/* translators: %s: country. */
				__( 'The country on record is %s. This page does not state a court or a governing law.', 'garments-jewellery' ),
				$country
			)
		);
	}

	return $html;
}

/**
 * Measuring method. It is not a size chart for the catalogue.
 *
 * @return string
 */
function gj_content_html_size() {
	$html  = gj_content_p( __( 'This is a way to measure. It is not a size chart for a particular garment, and it does not say which size will fit.', 'garments-jewellery' ) );
	$html .= gj_content_h2( __( 'Garments', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'Use a soft tape on the body, over the clothes you would wear underneath. Keep the tape level and close, without pulling it tight.', 'garments-jewellery' ) );
	$html .= '<ul>';
	$html .= '<li>' . esc_html__( 'Bust or chest: around the fullest part.', 'garments-jewellery' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Waist: around the natural waist.', 'garments-jewellery' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Hip: around the fullest part of the hip.', 'garments-jewellery' ) . '</li>';
	$html .= '<li>' . esc_html__( 'Length: from the point named on the product, such as shoulder to hem, when that point is given.', 'garments-jewellery' ) . '</li>';
	$html .= '</ul>';
	$html .= gj_content_p( __( 'If a product lists measurements, use those. This page does not add measurements the product does not show.', 'garments-jewellery' ) );
	$html .= gj_content_h2( __( 'Jewellery', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'Rings, bangles, and bracelets need the measurement named on that product. This page does not give a standard ring size or a bangle diameter.', 'garments-jewellery' ) );
	return $html;
}

/**
 * General care notes. They do not claim a metal, finish, or fabric.
 *
 * @return string
 */
function gj_content_html_care() {
	$html  = gj_content_p( __( 'Care depends on the material named on the product. These notes are general. They are not a claim about purity, plating, fabric, or a hallmark.', 'garments-jewellery' ) );
	$html .= gj_content_h2( __( 'Garments', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'Follow the care label on the garment. If a product has no care label in its description, ask the shop before washing, ironing, or dry-cleaning it.', 'garments-jewellery' ) );
	$html .= gj_content_h2( __( 'Jewellery', 'garments-jewellery' ) );
	$html .= gj_content_p( __( 'Keep pieces separate so they do not scratch each other. Take jewellery off before washing, swimming, or exercise unless the product says it can stay on. This page does not say that any piece is waterproof.', 'garments-jewellery' ) );
	return $html;
}

/**
 * Payment page. Cash on delivery is the recorded method.
 *
 * @return string
 */
function gj_content_html_payment() {
	$cod  = gj_content_fact( 'store', 'codDescription' );
	$html = gj_content_p( __( 'This shop records cash on delivery as its payment method. Prices are listed in PKR.', 'garments-jewellery' ) );
	if ( '' !== $cod ) {
		$html .= gj_content_p( $cod );
	}
	$html .= gj_content_p( __( 'Card payment, bank transfer, and wallets are not offered on this website.', 'garments-jewellery' ) );
	return $html;
}

/**
 * Create each missing page. An existing slug is not overwritten.
 */
function gj_content_ensure_pages() {
	if ( ! function_exists( 'get_posts' ) || ! function_exists( 'wp_insert_post' ) ) {
		return;
	}

	foreach ( gj_content_definitions() as $slug => $page ) {
		if ( gj_content_find_page( $slug ) instanceof WP_Post ) {
			continue;
		}

		$status = 'draft';
		if ( function_exists( $page['status'] ) ) {
			$status = (string) call_user_func( $page['status'] );
		}
		if ( 'publish' !== $status ) {
			$status = 'draft';
		}

		$html = '';
		if ( function_exists( $page['builder'] ) ) {
			$html = (string) call_user_func( $page['builder'] );
		}
		if ( function_exists( 'wp_slash' ) ) {
			$html = wp_slash( $html );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => $status,
				'post_title'     => $page['title'],
				'post_name'      => $slug,
				'post_content'   => $html,
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! is_int( $post_id ) || $post_id < 1 ) {
			continue;
		}

		update_post_meta( $post_id, '_gj_content_owned', '1' );
	}

	if ( function_exists( 'get_option' ) && function_exists( 'update_option' ) && ! get_option( 'gj_content_seeded' ) ) {
		update_option( 'gj_content_seeded', '1', false );
	}
}

/**
 * Find a page by slug in any visible status.
 *
 * @param string $slug Page slug.
 * @return WP_Post|null
 */
function gj_content_find_page( $slug ) {
	$posts = get_posts(
		array(
			'name'             => $slug,
			'post_type'        => 'page',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'   => 1,
			'suppress_filters' => true,
		)
	);

	if ( ! empty( $posts ) && $posts[0] instanceof WP_Post ) {
		return $posts[0];
	}

	return null;
}

/**
 * Tell an administrator which owned pages are still drafts.
 */
function gj_content_draft_notice() {
	if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'edit_pages' ) || ! function_exists( 'get_posts' ) ) {
		return;
	}

	$posts = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'draft',
			'posts_per_page' => 20,
			'meta_key'       => '_gj_content_owned',
			'meta_value'     => '1',
		)
	);

	if ( empty( $posts ) ) {
		return;
	}

	$titles = array();
	foreach ( $posts as $post ) {
		if ( $post instanceof WP_Post ) {
			$titles[] = $post->post_title;
		}
	}

	if ( array() === $titles ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>';
	echo esc_html(
		sprintf(
			/* translators: %s: comma-separated page titles. */
			__( 'Garments & Jewellery left these pages as drafts because the business facts they need are still empty: %s. Add only facts supplied by the business, then review and publish the pages. Existing page text is not overwritten.', 'garments-jewellery' ),
			implode( ', ', $titles )
		)
	);
	echo '</p></div>';
}
