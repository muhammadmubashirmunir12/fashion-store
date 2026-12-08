<?php
/**
 * Store operations settings.
 *
 * Reports, coupons, and product import stay on the WooCommerce screens.
 *
 * @package FashionStoreOperations
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FS_Operations_Admin {

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_save' ) );
	}

	/**
	 * @return void
	 */
	public static function menu() {
		$capability = gj_operations_required_capability( 'business' );
		if ( class_exists( 'WooCommerce' ) ) {
			add_submenu_page(
				'woocommerce',
				__( 'Store operations', 'fs-operations' ),
				__( 'Store operations', 'fs-operations' ),
				$capability,
				'gj-operations',
				array( __CLASS__, 'render' )
			);
			return;
		}

		add_options_page(
			__( 'Store operations', 'fs-operations' ),
			__( 'Store operations', 'fs-operations' ),
			$capability,
			'gj-operations',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * @return void
	 */
	public static function maybe_save() {
		if ( ! isset( $_POST['gj_operations_nonce'] ) ) {
			return;
		}
		if ( ! current_user_can( gj_operations_required_capability( 'business' ) ) ) {
			return;
		}

		check_admin_referer( 'gj_operations_save', 'gj_operations_nonce' );
		$result   = gj_operations_sanitize_settings( self::input_from_post() );
		$settings = $result['settings'];
		$rejected = $result['rejected'];

		$image_id = isset( $settings['seo']['share_image_id'] ) ? (int) $settings['seo']['share_image_id'] : 0;
		if ( $image_id > 0 && function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $image_id ) ) {
			$settings['seo']['share_image_id'] = 0;
			if ( ! in_array( 'seo.share_image_id', $rejected, true ) ) {
				$rejected[] = 'seo.share_image_id';
			}
		}

		update_option( FS_Operations_Plugin::OPTION, $settings );

		$args = array( 'page' => 'gj-operations', 'gj-notice' => 'saved' );
		$choice_raw = isset( $_POST['permalink_choice'] ) ? wp_unslash( $_POST['permalink_choice'] ) : '';
		$choice     = is_string( $choice_raw ) ? sanitize_key( $choice_raw ) : '';
		$structure = gj_operations_permalink_structure( $choice );
		if ( '' !== $structure && get_option( 'permalink_structure' ) !== $structure ) {
			update_option( 'permalink_structure', $structure );
			flush_rewrite_rules();
			$args['gj-permalink'] = '1';
		}

		$blog_raw = isset( $_POST['blog_action'] ) ? wp_unslash( $_POST['blog_action'] ) : '';
		$blog     = is_string( $blog_raw ) ? sanitize_key( $blog_raw ) : '';
		if ( 'create-journal' === $blog ) {
			$args['gj-journal'] = self::create_journal();
		}

		$coupons_raw = isset( $_POST['enable_coupons'] ) ? wp_unslash( $_POST['enable_coupons'] ) : '';
		$coupons     = is_string( $coupons_raw ) ? sanitize_key( $coupons_raw ) : '';
		if ( 'yes' === $coupons && class_exists( 'WooCommerce' ) && 'yes' !== get_option( 'woocommerce_enable_coupons' ) ) {
			update_option( 'woocommerce_enable_coupons', 'yes' );
			$args['gj-coupons'] = '1';
		}

		if ( array() !== $rejected ) {
			set_transient( 'gj_operations_rejected_' . get_current_user_id(), $rejected, 60 );
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function input_from_post() {
		$keys = array(
			'brand_name',
			'legal_name',
			'email',
			'phone',
			'address',
			'city',
			'country',
			'hours',
			'cod_description',
			'shipping_note',
			'announcement',
			'hero_kicker',
			'hero_text',
			'primary_label',
			'primary_url',
			'secondary_label',
			'secondary_url',
			'featured_intro',
			'seo_description',
			'gsc_token',
			'share_image_id',
			'ga_id',
			'pixel_id',
			'consent_text',
		);
		$input = array();
		foreach ( $keys as $key ) {
			$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
			$input[ $key ] = is_string( $raw ) ? $raw : '';
		}

		foreach ( array( 'marketing_approved', 'ga_enabled', 'pixel_enabled' ) as $flag ) {
			$raw = isset( $_POST[ $flag ] ) ? wp_unslash( $_POST[ $flag ] ) : '';
			$input[ $flag ] = ( is_string( $raw ) && 'yes' === $raw ) ? 'yes' : 'no';
		}

		$names     = isset( $_POST['courier_name'] ) ? wp_unslash( $_POST['courier_name'] ) : array();
		$templates = isset( $_POST['courier_template'] ) ? wp_unslash( $_POST['courier_template'] ) : array();
		if ( ! is_array( $names ) ) {
			$names = array();
		}
		if ( ! is_array( $templates ) ) {
			$templates = array();
		}
		$merchandising = isset( $_POST['merchandising'] ) ? wp_unslash( $_POST['merchandising'] ) : array();
		$input['merchandising'] = is_array( $merchandising ) ? $merchandising : array();

		$input['couriers'] = array();
		$count = min( 8, max( count( $names ), count( $templates ) ) );
		for ( $i = 0; $i < $count; $i++ ) {
			$input['couriers'][] = array(
				'name'     => ( isset( $names[ $i ] ) && is_string( $names[ $i ] ) ) ? $names[ $i ] : '',
				'template' => ( isset( $templates[ $i ] ) && is_string( $templates[ $i ] ) ) ? $templates[ $i ] : '',
			);
		}

		return $input;
	}

	/**
	 * Create the Journal page when that slug is missing. Do not overwrite an existing page.
	 *
	 * @return string
	 */
	private static function create_journal() {
		$existing = get_posts(
			array(
				'name'             => 'journal',
				'post_type'        => 'page',
				'post_status'      => array( 'publish', 'draft', 'private', 'pending' ),
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);
		$page   = ( ! empty( $existing ) && $existing[0] instanceof WP_Post ) ? $existing[0] : null;
		$was_new = false;
		if ( ! $page instanceof WP_Post ) {
			$created = wp_insert_post(
				array(
					'post_title'   => 'Journal',
					'post_name'    => 'journal',
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '',
				),
				true
			);
			if ( is_wp_error( $created ) || ! is_numeric( $created ) ) {
				return 'failed';
			}
			$page = get_post( (int) $created );
			if ( ! $page instanceof WP_Post ) {
				return 'failed';
			}
			$was_new = true;
		} elseif ( 'publish' !== $page->post_status ) {
			return 'draft';
		}

		$static_home = ( 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) > 0 );
		if ( $static_home && (int) get_option( 'page_for_posts' ) < 1 ) {
			update_option( 'page_for_posts', (int) $page->ID );
			return 'assigned';
		}

		return $was_new ? 'created' : 'exists';
	}

	/**
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( gj_operations_required_capability( 'business' ) ) ) {
			return;
		}

		$settings = FS_Operations_Plugin::settings();
		$notice   = isset( $_GET['gj-notice'] ) ? sanitize_key( wp_unslash( $_GET['gj-notice'] ) ) : '';
		$rejected = get_transient( 'gj_operations_rejected_' . get_current_user_id() );
		if ( is_array( $rejected ) ) {
			delete_transient( 'gj_operations_rejected_' . get_current_user_id() );
		} else {
			$rejected = array();
		}

		$screens   = gj_operations_native_screens();
		$permalink = (string) get_option( 'permalink_structure' );
		$sitemap   = gj_operations_sitemap_readiness( '1' === (string) get_option( 'blog_public' ), function_exists( 'wp_sitemaps_get_server' ) );
		$couriers  = isset( $settings['couriers'] ) && is_array( $settings['couriers'] ) ? $settings['couriers'] : array();
		while ( count( $couriers ) < 8 ) {
			$couriers[] = array( 'name' => '', 'template' => '' );
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Store operations', 'fs-operations' ) . '</h1>';
		self::notices( $notice, $rejected );
		echo '<p>' . esc_html__( 'Business text, the homepage announcement, and optional marketing tags are saved in WordPress. Currency stays PKR. Cash on Delivery stays the WooCommerce gateway. The WhatsApp number stays in Checkout and WhatsApp. Sales, stock, coupons, and product files stay on the WooCommerce screens linked below.', 'fs-operations' ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin.php?page=gj-operations' ) ) . '">';
		wp_nonce_field( 'gj_operations_save', 'gj_operations_nonce' );

		echo '<h2>' . esc_html__( 'Business', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'Leave a field blank to keep the value in the theme configuration file. Blank file values stay blank until you save a fact supplied by the business. Do not enter a WhatsApp number here.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::text_row( 'brand_name', __( 'Brand name', 'fs-operations' ), $settings['brand']['name'], __( 'Shown when this is not blank. The theme file remains the fallback.', 'fs-operations' ) );
		self::text_row( 'legal_name', __( 'Legal name', 'fs-operations' ), $settings['business']['legal_name'], '' );
		self::text_row( 'email', __( 'Email', 'fs-operations' ), $settings['business']['email'], __( 'Placeholder example.com addresses are rejected.', 'fs-operations' ) );
		self::text_row( 'phone', __( 'Phone', 'fs-operations' ), $settings['business']['phone'], '' );
		self::text_row( 'address', __( 'Address', 'fs-operations' ), $settings['business']['address'], '' );
		self::text_row( 'city', __( 'City', 'fs-operations' ), $settings['business']['city'], '' );
		self::text_row( 'country', __( 'Country', 'fs-operations' ), $settings['business']['country'], '' );
		self::text_row( 'hours', __( 'Hours', 'fs-operations' ), $settings['business']['hours'], '' );
		self::text_row( 'shipping_note', __( 'Delivery note', 'fs-operations' ), $settings['store']['shipping_note'], __( 'Shown in the homepage shopping notes when it is not blank.', 'fs-operations' ) );
		self::text_row( 'cod_description', __( 'Cash on delivery note', 'fs-operations' ), $settings['store']['cod_description'], __( 'Leave blank to keep the theme sentence.', 'fs-operations' ) );
		echo '<tr><th scope="row">' . esc_html__( 'Currency and payment', 'fs-operations' ) . '</th><td><p>' . esc_html__( 'PKR and WooCommerce Cash on Delivery. Change delivery prices under WooCommerce → Checkout and WhatsApp.', 'fs-operations' ) . '</p>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=fs-checkout' ) ) . '">' . esc_html__( 'Edit the WhatsApp number and delivery charges', 'fs-operations' ) . '</a></p></td></tr>';
		echo '</table>';

		echo '<h2>' . esc_html__( 'Homepage promotion', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'The announcement is the brand tagline. The current homepage prints it in the announcement bar, the hero, and the footer. The other promotion fields are saved for the storefront module through the gj_operations_homepage filter. They stay off the page until that module reads the filter.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::text_row( 'announcement', __( 'Announcement', 'fs-operations' ), $settings['promo']['announcement'], '' );
		self::text_row( 'hero_kicker', __( 'Hero kicker', 'fs-operations' ), $settings['promo']['hero_kicker'], '' );
		self::text_row( 'hero_text', __( 'Hero text', 'fs-operations' ), $settings['promo']['hero_text'], '' );
		self::text_row( 'primary_label', __( 'Primary button label', 'fs-operations' ), $settings['promo']['primary_label'], '' );
		self::text_row( 'primary_url', __( 'Primary button link', 'fs-operations' ), $settings['promo']['primary_url'], __( 'Use a full https link or a path such as /shop/.', 'fs-operations' ) );
		self::text_row( 'secondary_label', __( 'Secondary button label', 'fs-operations' ), $settings['promo']['secondary_label'], '' );
		self::text_row( 'secondary_url', __( 'Secondary button link', 'fs-operations' ), $settings['promo']['secondary_url'], '' );
		self::text_row( 'featured_intro', __( 'Featured introduction', 'fs-operations' ), $settings['promo']['featured_intro'], '' );
		echo '</table>';

		self::render_merchandising( $settings, $screens );

		echo '<h2>' . esc_html__( 'Sales, stock, coupons, and products', 'fs-operations' ) . '</h2>';
		echo '<ul>';
		self::screen_link( $screens['sales'], __( 'WooCommerce sales overview', 'fs-operations' ) );
		self::screen_link( $screens['revenue'], __( 'WooCommerce revenue report', 'fs-operations' ) );
		self::screen_link( $screens['inventory'], __( 'WooCommerce stock report', 'fs-operations' ) );
		self::screen_link( $screens['coupons'], __( 'Coupon campaigns', 'fs-operations' ) );
		self::screen_link( $screens['import'], __( 'Import products from CSV', 'fs-operations' ) );
		self::screen_link( $screens['export'], __( 'Export products to CSV', 'fs-operations' ) );
		echo '</ul>';
		if ( class_exists( 'WooCommerce' ) && 'yes' !== get_option( 'woocommerce_enable_coupons' ) ) {
			echo '<p><label><input type="checkbox" name="enable_coupons" value="yes" /> ' . esc_html__( 'Enable WooCommerce coupons', 'fs-operations' ) . '</label></p>';
		} elseif ( class_exists( 'WooCommerce' ) ) {
			echo '<p>' . esc_html__( 'WooCommerce coupons are enabled. Create a campaign from the coupon screen. This page does not store coupon codes.', 'fs-operations' ) . '</p>';
		}

		echo '<h2>' . esc_html__( 'Permalinks and sitemap', 'fs-operations' ) . '</h2>';
		if ( '/%postname%/' === $permalink ) {
			echo '<p>' . esc_html__( 'Post name permalinks are on.', 'fs-operations' ) . '</p>';
		} else {
			echo '<p><label><input type="checkbox" name="permalink_choice" value="post-name" /> ' . esc_html__( 'Use post name permalinks', 'fs-operations' ) . '</label></p>';
			echo '<p class="description">' . esc_html__( 'This sets the structure to /%postname%/. Other structures typed into the form are ignored.', 'fs-operations' ) . '</p>';
		}
		echo '<p><a href="' . esc_url( admin_url( $screens['permalinks'] ) ) . '">' . esc_html__( 'Open the WordPress permalink screen', 'fs-operations' ) . '</a></p>';
		if ( ! empty( $sitemap['ready'] ) ) {
			echo '<p>' . esc_html__( 'The WordPress sitemap is available.', 'fs-operations' ) . ' <a href="' . esc_url( home_url( $sitemap['path'] ) ) . '">' . esc_html( $sitemap['path'] ) . '</a></p>';
		} else {
			echo '<p>' . esc_html__( 'The WordPress sitemap is not ready.', 'fs-operations' ) . '</p><ul>';
			if ( in_array( 'discouraged', $sitemap['reasons'], true ) ) {
				echo '<li>' . esc_html__( 'Settings → Reading is set to discourage search engines.', 'fs-operations' ) . '</li>';
			}
			if ( in_array( 'core-sitemap-missing', $sitemap['reasons'], true ) ) {
				echo '<li>' . esc_html__( 'This WordPress site does not provide the core sitemap.', 'fs-operations' ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p>' . esc_html__( 'WooCommerce adds products to the core sitemap. This plugin does not write a second sitemap file.', 'fs-operations' ) . '</p>';

		echo '<h2>' . esc_html__( 'Search description', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'Leave the description blank and the shop does not add a description tag. A saved sentence is printed once, and only when no other SEO plugin is active. Product text is not copied into that tag.', 'fs-operations' ) . '</p>';
		self::table_open();
		$seo_description = isset( $settings['seo']['description'] ) ? (string) $settings['seo']['description'] : '';
		self::text_row( 'seo_description', __( 'Meta description', 'fs-operations' ), $seo_description, __( 'One sentence. Web addresses are rejected. WordPress still supplies the document title.', 'fs-operations' ) );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Search Console', 'fs-operations' ) . '</h2>';
		self::table_open();
		self::text_row( 'gsc_token', __( 'Verification token', 'fs-operations' ), $settings['seo']['gsc_token'], __( 'Paste the token only. The meta tag is added when the token is valid and no other SEO plugin is active.', 'fs-operations' ) );
		$share_image = isset( $settings['seo']['share_image_id'] ) ? (int) $settings['seo']['share_image_id'] : 0;
		self::text_row( 'share_image_id', __( 'Sharing image ID', 'fs-operations' ), $share_image > 0 ? (string) $share_image : '', __( 'Media Library ID of an image. Used when a page has no featured image. Product schema still comes from WooCommerce.', 'fs-operations' ) );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Marketing tags', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'Google Analytics and the Meta pixel stay off until you approve them here. After approval, they load only when a visitor allows marketing tags. There is no way to load them before that choice.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::check_row( 'marketing_approved', __( 'Approved', 'fs-operations' ), $settings['marketing']['approved'], __( 'The business has approved these tags', 'fs-operations' ) );
		self::check_row( 'ga_enabled', __( 'Google Analytics', 'fs-operations' ), $settings['marketing']['ga_enabled'], __( 'Load the measurement ID after consent', 'fs-operations' ) );
		self::text_row( 'ga_id', __( 'Measurement ID', 'fs-operations' ), $settings['marketing']['ga_id'], __( 'Use a G- or GT- ID. Universal Analytics IDs are rejected.', 'fs-operations' ) );
		self::check_row( 'pixel_enabled', __( 'Meta pixel', 'fs-operations' ), $settings['marketing']['pixel_enabled'], __( 'Load the pixel after consent', 'fs-operations' ) );
		self::text_row( 'pixel_id', __( 'Pixel ID', 'fs-operations' ), $settings['marketing']['pixel_id'], __( 'Digits only.', 'fs-operations' ) );
		self::text_row( 'consent_text', __( 'Consent text', 'fs-operations' ), $settings['marketing']['consent_text'], '' );
		echo '</table>';

		echo '<h2>' . esc_html__( 'Couriers', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'Each tracking link must be https and must contain {tracking} once. The tracking number from the order replaces that placeholder. http, javascript, and links without the placeholder are rejected.', 'fs-operations' ) . '</p>';
		echo '<table class="widefat"><thead><tr><th>' . esc_html__( 'Courier name', 'fs-operations' ) . '</th><th>' . esc_html__( 'Tracking link template', 'fs-operations' ) . '</th></tr></thead><tbody>';
		foreach ( $couriers as $courier ) {
			echo '<tr><td><input type="text" name="courier_name[]" value="' . esc_attr( $courier['name'] ) . '" maxlength="60" /></td>';
			echo '<td><input type="url" class="large-text" name="courier_template[]" value="' . esc_attr( $courier['template'] ) . '" placeholder="https://track.example/parcel/{tracking}" maxlength="300" /></td></tr>';
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Journal', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'The posts page is a WordPress page named Journal. This button creates it only when that slug is missing. It does not change the homepage. It assigns the posts page only when a static homepage is already selected under Settings → Reading.', 'fs-operations' ) . '</p>';
		echo '<p><label><input type="checkbox" name="blog_action" value="create-journal" /> ' . esc_html__( 'Create the Journal page if it does not exist', 'fs-operations' ) . '</label></p>';
		echo '<p><a href="' . esc_url( admin_url( $screens['reading'] ) ) . '">' . esc_html__( 'Reading settings', 'fs-operations' ) . '</a> · <a href="' . esc_url( admin_url( $screens['discussion'] ) ) . '">' . esc_html__( 'Discussion settings', 'fs-operations' ) . '</a></p>';

		submit_button( __( 'Save operations settings', 'fs-operations' ) );
		echo '</form></div>';
	}

	/**
	 * @param string   $notice   Notice key.
	 * @param string[] $rejected Rejected field keys.
	 * @return void
	 */
	private static function notices( $notice, $rejected ) {
		if ( 'saved' === $notice ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Operations settings saved.', 'fs-operations' ) . '</p></div>';
		}
		if ( isset( $_GET['gj-permalink'] ) && '1' === $_GET['gj-permalink'] ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Permalinks now use the post name.', 'fs-operations' ) . '</p></div>';
		}
		if ( isset( $_GET['gj-coupons'] ) && '1' === $_GET['gj-coupons'] ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'WooCommerce coupons are enabled.', 'fs-operations' ) . '</p></div>';
		}
		$journal = isset( $_GET['gj-journal'] ) ? sanitize_key( wp_unslash( $_GET['gj-journal'] ) ) : '';
		if ( 'assigned' === $journal ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Journal is the posts page.', 'fs-operations' ) . '</p></div>';
		} elseif ( 'created' === $journal ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'The Journal page was created. The homepage and the posts page setting were left unchanged.', 'fs-operations' ) . '</p></div>';
		} elseif ( 'exists' === $journal ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'The Journal page is already there. The homepage was left as it is. Assign the posts page under Settings → Reading when a static homepage is selected.', 'fs-operations' ) . '</p></div>';
		} elseif ( 'draft' === $journal ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'A Journal page exists but is not published. It was not replaced.', 'fs-operations' ) . '</p></div>';
		} elseif ( 'failed' === $journal ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The Journal page could not be created.', 'fs-operations' ) . '</p></div>';
		}
		if ( array() !== $rejected ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'These values were not saved because they were not valid:', 'fs-operations' ) . ' ' . esc_html( implode( ', ', $rejected ) ) . '</p></div>';
		}
	}

	/**
	 * Merchandising presentation. Product records stay on the WooCommerce screens.
	 *
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @param array<string, string> $screens Native admin paths.
	 * @return void
	 */
	private static function render_merchandising( $settings, $screens ) {
		$merchandising = ( isset( $settings['merchandising'] ) && is_array( $settings['merchandising'] ) ) ? $settings['merchandising'] : gj_operations_merchandising_defaults();
		$seasonal      = ( isset( $merchandising['seasonal'] ) && is_array( $merchandising['seasonal'] ) ) ? $merchandising['seasonal'] : array();
		$occasions     = ( isset( $merchandising['occasions'] ) && is_array( $merchandising['occasions'] ) ) ? $merchandising['occasions'] : array();
		$colours       = ( isset( $merchandising['colours'] ) && is_array( $merchandising['colours'] ) ) ? $merchandising['colours'] : array();
		$gifts         = ( isset( $merchandising['gifts'] ) && is_array( $merchandising['gifts'] ) ) ? $merchandising['gifts'] : array();
		$lookbooks     = ( isset( $merchandising['lookbooks'] ) && is_array( $merchandising['lookbooks'] ) ) ? $merchandising['lookbooks'] : array();
		$bands         = ( isset( $gifts['bands'] ) && is_array( $gifts['bands'] ) ) ? $gifts['bands'] : array();
		while ( count( $bands ) < 4 ) {
			$bands[] = array(
				'label'      => '',
				'min'        => '',
				'max'        => '',
				'collection' => '',
			);
		}

		echo '<h2>' . esc_html__( 'Merchandising', 'fs-operations' ) . '</h2>';
		echo '<p>' . esc_html__( 'Create the products, categories, attributes, pages, and photographs in WordPress and WooCommerce. This screen stores the slugs and labels the homepage may show. It does not keep a second product list, and it does not fill in a price or a delivery promise.', 'fs-operations' ) . '</p>';
		echo '<ul>';
		self::screen_link( $screens['products'], __( 'Products, including linked products and grouped products', 'fs-operations' ) );
		self::screen_link( $screens['categories'], __( 'Product categories', 'fs-operations' ) );
		self::screen_link( $screens['attributes'], __( 'Product attributes', 'fs-operations' ) );
		self::screen_link( $screens['pages'], __( 'Pages, including lookbooks', 'fs-operations' ) );
		self::screen_link( $screens['media'], __( 'Media Library photographs', 'fs-operations' ) );
		self::screen_link( $screens['coupons'], __( 'Seasonal coupon dates', 'fs-operations' ) );
		echo '</ul>';

		echo '<h3>' . esc_html__( 'Seasonal campaigns', 'fs-operations' ) . '</h3>';
		echo '<p>' . esc_html__( 'Create a product category for the campaign, then enter its slug. Leave the section off, or leave the slug list empty, and the campaign stays off the homepage. A dated discount is a WooCommerce coupon.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::check_row( 'merchandising[seasonal][enabled]', __( 'Show seasonal campaigns', 'fs-operations' ), isset( $seasonal['enabled'] ) ? (string) $seasonal['enabled'] : 'no', __( 'Use the category slugs below', 'fs-operations' ) );
		self::text_row( 'merchandising[seasonal][heading]', __( 'Seasonal heading', 'fs-operations' ), isset( $seasonal['heading'] ) ? (string) $seasonal['heading'] : '', '' );
		self::text_row( 'merchandising[seasonal][intro]', __( 'Seasonal introduction', 'fs-operations' ), isset( $seasonal['intro'] ) ? (string) $seasonal['intro'] : '', '' );
		self::lines_row( 'merchandising[seasonal][categories]', __( 'Category slugs', 'fs-operations' ), self::slug_text( isset( $seasonal['categories'] ) ? $seasonal['categories'] : array() ), __( 'One product category slug per line, up to six. Use the slug from Products → Categories.', 'fs-operations' ) );
		echo '</table>';

		echo '<h3>' . esc_html__( 'Occasion collections', 'fs-operations' ) . '</h3>';
		echo '<p>' . esc_html__( 'Add terms under Products → Attributes on the Occasion attribute. Enter those term slugs here. This screen does not create occasion names.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::check_row( 'merchandising[occasions][enabled]', __( 'Show occasion collections', 'fs-operations' ), isset( $occasions['enabled'] ) ? (string) $occasions['enabled'] : 'no', __( 'Use the Occasion term slugs below', 'fs-operations' ) );
		self::text_row( 'merchandising[occasions][heading]', __( 'Occasion heading', 'fs-operations' ), isset( $occasions['heading'] ) ? (string) $occasions['heading'] : '', '' );
		self::text_row( 'merchandising[occasions][intro]', __( 'Occasion introduction', 'fs-operations' ), isset( $occasions['intro'] ) ? (string) $occasions['intro'] : '', '' );
		self::lines_row( 'merchandising[occasions][terms]', __( 'Occasion term slugs', 'fs-operations' ), self::slug_text( isset( $occasions['terms'] ) ? $occasions['terms'] : array() ), __( 'One pa_occasion term slug per line. A slug with no matching term stays hidden.', 'fs-operations' ) );
		echo '</table>';

		echo '<h3>' . esc_html__( 'Colour collections', 'fs-operations' ) . '</h3>';
		echo '<p>' . esc_html__( 'Colour terms stay on the Colour attribute. Enter the slugs to feature. Leave this off and the shop filter still belongs to the catalogue.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::check_row( 'merchandising[colours][enabled]', __( 'Show colour collections', 'fs-operations' ), isset( $colours['enabled'] ) ? (string) $colours['enabled'] : 'no', __( 'Use the Colour term slugs below', 'fs-operations' ) );
		self::text_row( 'merchandising[colours][heading]', __( 'Colour heading', 'fs-operations' ), isset( $colours['heading'] ) ? (string) $colours['heading'] : '', '' );
		self::lines_row( 'merchandising[colours][terms]', __( 'Colour term slugs', 'fs-operations' ), self::slug_text( isset( $colours['terms'] ) ? $colours['terms'] : array() ), __( 'One pa_colour term slug per line.', 'fs-operations' ) );
		echo '</table>';

		echo '<h3>' . esc_html__( 'Gift collections and price bands', 'fs-operations' ) . '</h3>';
		echo '<p>' . esc_html__( 'Create the gift products in WooCommerce, then enter the category slug. A price band needs a minimum, a maximum, or both, in whole rupees. A row with both prices blank is not saved. Delivery prices stay under Checkout and WhatsApp.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::check_row( 'merchandising[gifts][enabled]', __( 'Show gift collections', 'fs-operations' ), isset( $gifts['enabled'] ) ? (string) $gifts['enabled'] : 'no', __( 'Use the collection and price bands below', 'fs-operations' ) );
		self::text_row( 'merchandising[gifts][heading]', __( 'Gift heading', 'fs-operations' ), isset( $gifts['heading'] ) ? (string) $gifts['heading'] : '', '' );
		self::text_row( 'merchandising[gifts][intro]', __( 'Gift introduction', 'fs-operations' ), isset( $gifts['intro'] ) ? (string) $gifts['intro'] : '', '' );
		self::text_row( 'merchandising[gifts][collection]', __( 'Gift category slug', 'fs-operations' ), isset( $gifts['collection'] ) ? (string) $gifts['collection'] : '', __( 'Product category slug. Grouped products in that category stay in WooCommerce.', 'fs-operations' ) );
		echo '</table>';
		echo '<table class="widefat"><thead><tr><th>' . esc_html__( 'Band label', 'fs-operations' ) . '</th><th>' . esc_html__( 'Minimum rupees', 'fs-operations' ) . '</th><th>' . esc_html__( 'Maximum rupees', 'fs-operations' ) . '</th><th>' . esc_html__( 'Category slug', 'fs-operations' ) . '</th></tr></thead><tbody>';
		$index = 0;
		foreach ( $bands as $band ) {
			if ( $index > 3 ) {
				break;
			}
			$label = isset( $band['label'] ) ? (string) $band['label'] : '';
			$min   = isset( $band['min'] ) ? (string) $band['min'] : '';
			$max   = isset( $band['max'] ) ? (string) $band['max'] : '';
			$slug  = isset( $band['collection'] ) ? (string) $band['collection'] : '';
			echo '<tr><td><input type="text" name="merchandising[gifts][bands][' . esc_attr( (string) $index ) . '][label]" value="' . esc_attr( $label ) . '" maxlength="40" /></td>';
			echo '<td><input type="text" name="merchandising[gifts][bands][' . esc_attr( (string) $index ) . '][min]" value="' . esc_attr( $min ) . '" inputmode="numeric" maxlength="9" /></td>';
			echo '<td><input type="text" name="merchandising[gifts][bands][' . esc_attr( (string) $index ) . '][max]" value="' . esc_attr( $max ) . '" inputmode="numeric" maxlength="9" /></td>';
			echo '<td><input type="text" name="merchandising[gifts][bands][' . esc_attr( (string) $index ) . '][collection]" value="' . esc_attr( $slug ) . '" maxlength="80" /></td></tr>';
			$index++;
		}
		echo '</tbody></table>';

		echo '<h3>' . esc_html__( 'Lookbooks', 'fs-operations' ) . '</h3>';
		echo '<p>' . esc_html__( 'Write each lookbook as a WordPress page and link that page to published products. Enter the page slug here. A product ID is not accepted. An empty list features no lookbook.', 'fs-operations' ) . '</p>';
		echo '<table class="form-table" role="presentation">';
		self::check_row( 'merchandising[lookbooks][enabled]', __( 'Show lookbooks', 'fs-operations' ), isset( $lookbooks['enabled'] ) ? (string) $lookbooks['enabled'] : 'no', __( 'Use the page slugs below', 'fs-operations' ) );
		self::lines_row( 'merchandising[lookbooks][pages]', __( 'Lookbook page slugs', 'fs-operations' ), self::slug_text( isset( $lookbooks['pages'] ) ? $lookbooks['pages'] : array() ), __( 'One published page slug per line, up to six.', 'fs-operations' ) );
		echo '</table>';
	}

	/**
	 * @param string[] $slugs Stored slugs.
	 * @return string
	 */
	private static function slug_text( $slugs ) {
		if ( ! is_array( $slugs ) ) {
			return '';
		}
		$lines = array();
		foreach ( $slugs as $slug ) {
			if ( is_string( $slug ) && '' !== $slug ) {
				$lines[] = $slug;
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * @param string $name        Field name.
	 * @param string $label       Label.
	 * @param string $value       Current value.
	 * @param string $description Help text.
	 * @return void
	 */
	private static function lines_row( $name, $label, $value, $description ) {
		$id = 'gj-operations-' . sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) );
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		if ( '' !== $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * @param string $name        Field name.
	 * @param string $label       Label.
	 * @param string $value       Current value.
	 * @param string $description Help text.
	 * @return void
	 */
	private static function text_row( $name, $label, $value, $description ) {
		$id = 'gj-operations-' . sanitize_html_class( str_replace( array( '[', ']' ), '-', $name ) );
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<input type="text" class="regular-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		if ( '' !== $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</td></tr>';
	}

	/**
	 * @param string $name        Field name.
	 * @param string $label       Label.
	 * @param string $value       yes or no.
	 * @param string $description Help text.
	 * @return void
	 */
	private static function check_row( $name, $label, $value, $description ) {
		echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="yes" ' . checked( 'yes', $value, false ) . ' /> ' . esc_html( $description ) . '</label></td></tr>';
	}

	/**
	 * @param string $path  Admin path.
	 * @param string $label Link text.
	 * @return void
	 */
	private static function screen_link( $path, $label ) {
		echo '<li><a href="' . esc_url( admin_url( $path ) ) . '">' . esc_html( $label ) . '</a></li>';
	}

	/**
	 * @return void
	 */
	private static function table_open() {
		echo '<table class="form-table" role="presentation">';
	}
}
