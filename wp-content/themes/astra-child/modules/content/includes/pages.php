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
			'status'  => 'gj_content_status_faqs',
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
 * FAQ page stays a draft until the owner supplies questions and answers.
 *
 * @return string
 */
function gj_content_status_faqs() {
	return array() === gj_content_faq_items() ? 'draft' : 'publish';
}

/**
 * FAQ rows from features.faqs. An empty list stays empty.
 *
 * @return array<int, array{0:string,1:string}>
 */
function gj_content_faq_items() {
	$faqs = function_exists( 'gj_config' ) ? gj_config( 'features.faqs', array() ) : array();
	return gj_content_normalize_faqs( $faqs );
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
	foreach ( $rows as $label => $value ) {
		if ( '' === $value ) {
			continue;
		}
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
		$html .= '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WhatsApp support', 'garments-jewellery' ) . '</a></p>';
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
	$html = '';
	foreach ( gj_content_faq_items() as $item ) {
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
	}

	$html .= gj_content_p( __( 'Any delivery charge is shown at checkout. This page does not promise a delivery date or a free-delivery amount.', 'garments-jewellery' ) );
	return $html;
}

/**
 * Returns page.
 *
 * @return string
 */
function gj_content_html_returns() {
	$html = gj_content_p( __( 'Contact the shop before sending an item back. Do not ship a return until the shop has agreed.', 'garments-jewellery' ) );
	$link = gj_content_published_anchor( 'contact', __( 'Contact page', 'garments-jewellery' ) );
	if ( '' !== $link ) {
		$html .= '<p>' . sprintf(
			/* translators: %s: contact page link. */
			__( 'The contact details are on the %s.', 'garments-jewellery' ),
			$link
		) . '</p>';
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
	}

	$html .= gj_content_p( __( 'Prices are listed in PKR. Payment on this website is cash on delivery. Card payment is not offered here.', 'garments-jewellery' ) );

	$cod = gj_content_fact( 'store', 'codDescription' );
	if ( '' !== $cod ) {
		$html .= gj_content_p( $cod );
	}

	$shipping = gj_content_fact( 'store', 'shippingNote' );
	if ( '' !== $shipping ) {
		$html .= gj_content_p( $shipping );
	}

	$returns = gj_content_published_anchor( 'returns', __( 'Returns and exchanges', 'garments-jewellery' ) );
	if ( '' !== $returns ) {
		$html .= '<p>' . sprintf(
			/* translators: %s: returns page link. */
			__( 'Read %s before sending an item back.', 'garments-jewellery' ),
			$returns
		) . '</p>';
	}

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

/**
 * Link to a published owned page, or an empty string.
 *
 * @param string $slug  Page slug.
 * @param string $label Link text.
 * @return string
 */
function gj_content_published_anchor( $slug, $label ) {
	$page = gj_content_find_page( $slug );
	if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status || ! function_exists( 'get_permalink' ) ) {
		return '';
	}

	$url = get_permalink( $page );
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}

	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

/**
 * Show current owned copy when a stored page still contains setup sentences.
 *
 * @param string $content Post content.
 * @return string
 */
function gj_content_present_page( $content ) {
	if ( ! is_string( $content ) ) {
		return '';
	}

	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return $content;
	}

	$on_page = function_exists( 'is_singular' ) && is_singular( 'page' ) && function_exists( 'in_the_loop' ) && in_the_loop() && is_main_query();
	if ( ! $on_page || ! function_exists( 'get_post' ) ) {
		return gj_content_strip_draft_policy_hrefs( $content );
	}

	$post = get_post();
	if ( ! $post instanceof WP_Post ) {
		return gj_content_strip_draft_policy_hrefs( $content );
	}

	$owned = function_exists( 'get_post_meta' ) && '1' === (string) get_post_meta( $post->ID, '_gj_content_owned', true );
	if ( $owned && 'faqs' === $post->post_name ) {
		return gj_content_html_faqs();
	}

	if ( $owned && gj_content_has_development_copy( $content ) ) {
		$definitions = gj_content_definitions();
		if ( isset( $definitions[ $post->post_name ] ) && function_exists( $definitions[ $post->post_name ]['builder'] ) ) {
			$content = (string) call_user_func( $definitions[ $post->post_name ]['builder'] );
		}
	}

	return gj_content_strip_draft_policy_hrefs( $content );
}

/**
 * Whether stored page text still describes unfinished setup.
 *
 * @param string $content Post content.
 * @return bool
 */
function gj_content_has_development_copy( $content ) {
	$plain = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $content ) : $content;
	foreach ( gj_content_development_phrases() as $phrase ) {
		if ( false !== strpos( $plain, $phrase ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Remove anchors that point at an owned page which is not published.
 *
 * @param string $html HTML.
 * @return string
 */
function gj_content_strip_draft_policy_hrefs( $html ) {
	if ( false === stripos( $html, 'href=' ) || ! function_exists( 'get_permalink' ) ) {
		return $html;
	}

	foreach ( array_keys( gj_content_definitions() ) as $slug ) {
		$page = gj_content_find_page( $slug );
		if ( ! $page instanceof WP_Post || 'publish' === $page->post_status ) {
			continue;
		}

		$url = get_permalink( $page );
		if ( ! is_string( $url ) || '' === $url ) {
			continue;
		}

		$pattern  = '#<a\b[^>]*href=(["\'])' . preg_quote( $url, '#' ) . '\1[^>]*>(.*?)</a>#is';
		$replaced = preg_replace( $pattern, '$2', $html );
		if ( is_string( $replaced ) ) {
			$html = $replaced;
		}
	}

	return $html;
}

/**
 * Effective terms page id. Drafts are not returned.
 *
 * @param mixed $value Stored option.
 * @return string
 */
function gj_content_filter_terms_option( $value ) {
	return (string) gj_content_resolved_terms_id( $value );
}

/**
 * Checkout terms page. Acceptance uses this id only when the page is published.
 *
 * @param mixed $page_id Page id.
 * @return int
 */
function gj_content_filter_terms_page_id( $page_id ) {
	return gj_content_resolved_terms_id( $page_id );
}

/**
 * Resolve the terms page without offering a draft.
 *
 * @param mixed $configured Configured page id.
 * @return int
 */
function gj_content_resolved_terms_id( $configured ) {
	$configured_id     = (int) $configured;
	$configured_status = '';
	if ( $configured_id > 0 && function_exists( 'get_post_status' ) ) {
		$configured_status = (string) get_post_status( $configured_id );
	}

	$owned        = gj_content_find_page( 'terms' );
	$owned_id     = $owned instanceof WP_Post ? (int) $owned->ID : 0;
	$owned_status = $owned instanceof WP_Post ? (string) $owned->post_status : '';

	return gj_content_terms_page_for_acceptance( $configured_id, $configured_status, $owned_id, $owned_status );
}

/**
 * Point WooCommerce at the published terms page, and clear a draft selection.
 */
function gj_content_sync_terms_option() {
	if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
		return;
	}

	$filtered = function_exists( 'has_filter' ) ? has_filter( 'option_woocommerce_terms_page_id', 'gj_content_filter_terms_option' ) : false;
	if ( false !== $filtered ) {
		remove_filter( 'option_woocommerce_terms_page_id', 'gj_content_filter_terms_option' );
	}

	$stored = get_option( 'woocommerce_terms_page_id' );

	if ( false !== $filtered ) {
		add_filter( 'option_woocommerce_terms_page_id', 'gj_content_filter_terms_option' );
	}

	$resolved = gj_content_resolved_terms_id( $stored );
	$current  = (int) $stored;
	if ( $resolved !== $current ) {
		update_option( 'woocommerce_terms_page_id', $resolved > 0 ? (string) $resolved : '' );
	}
}
