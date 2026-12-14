<?php
/**
 * Catalogue status screen for the store owner.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce submenu and demonstration-data warnings.
 */
class FS_Catalogue_Admin {

	/**
	 * Registers admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'add_product_column' ) );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_product_column' ), 10, 2 );
	}

	/**
	 * Adds the Catalogue item under WooCommerce.
	 */
	public static function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Catalogue', 'fashion-store-catalogue' ),
			__( 'Catalogue', 'fashion-store-catalogue' ),
			'manage_woocommerce',
			'fs-catalogue',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Handles setup and settings forms.
	 */
	public static function handle_post() {
		if ( ! is_admin() || ! isset( $_POST['fs_catalogue_action'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		check_admin_referer( 'fs_catalogue_action' );

		$action = sanitize_key( wp_unslash( $_POST['fs_catalogue_action'] ) );

		if ( 'setup' === $action ) {
			FS_Catalogue_Installer::install();
			set_transient( 'fs_catalogue_admin_notice', 'setup', MINUTE_IN_SECONDS );
		}

		if ( 'save' === $action ) {
			update_option( 'fs_catalogue_show_filters', isset( $_POST['fs_catalogue_show_filters'] ) ? 'yes' : 'no' );
			update_option( 'fs_catalogue_track_recently_viewed', isset( $_POST['fs_catalogue_track_recently_viewed'] ) ? 'yes' : 'no' );
			foreach ( array_values( FS_Catalogue_Facts::guide_fields() ) as $option_key ) {
				$raw = isset( $_POST[ $option_key ] ) ? wp_kses_post( wp_unslash( $_POST[ $option_key ] ) ) : '';
				if ( '' === fs_catalogue_plain_text( $raw ) ) {
					delete_option( $option_key );
					continue;
				}
				update_option( $option_key, $raw, false );
			}
			set_transient( 'fs_catalogue_admin_notice', 'saved', MINUTE_IN_SECONDS );
		}

		if ( 'enable-reviews' === $action ) {
			FS_Catalogue_Merchandising::enable_reviews();
			set_transient( 'fs_catalogue_admin_notice', 'reviews', MINUTE_IN_SECONDS );
		}

		if ( 'restore-settings' === $action ) {
			$restored = FS_Catalogue_Installer::restore_store_settings();
			set_transient( 'fs_catalogue_admin_notice', $restored ? 'restored' : 'restore-missing', MINUTE_IN_SECONDS );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=fs-catalogue' ) );
		exit;
	}

	/**
	 * Admin notices for setup state and published demonstration products.
	 */
	public static function notices() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$flag = get_transient( 'fs_catalogue_admin_notice' );
		if ( is_string( $flag ) && '' !== $flag ) {
			delete_transient( 'fs_catalogue_admin_notice' );
			echo '<div class="notice notice-success"><p>' . esc_html( self::notice_text( $flag ) ) . '</p></div>';
		}

		$count = self::published_demonstration_count();
		if ( $count < 1 ) {
			return;
		}

		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Demonstration products are published.', 'fashion-store-catalogue' ) . '</strong> ';
		echo esc_html(
			sprintf(
				/* translators: %d: number of published demonstration products */
				_n(
					'%d published product is still marked as demonstration data. Move it back to draft, or trash it, before the shop is treated as a live catalogue.',
					'%d published products are still marked as demonstration data. Move them back to draft, or trash them, before the shop is treated as a live catalogue.',
					$count,
					'fashion-store-catalogue'
				),
				$count
			)
		);
		echo '</p></div>';
	}

	/**
	 * Adds a product-list column that flags demonstration rows.
	 *
	 * @param array<string,string> $columns Product columns.
	 * @return array<string,string>
	 */
	public static function add_product_column( $columns ) {
		$columns['fs_catalogue'] = __( 'Data', 'fashion-store-catalogue' );
		return $columns;
	}

	/**
	 * Prints the demonstration flag for one product row.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product id.
	 */
	public static function render_product_column( $column, $post_id ) {
		if ( 'fs_catalogue' !== $column ) {
			return;
		}

		if ( self::is_demonstration_product( $post_id ) ) {
			echo '<strong style="color:#8a4b08;">' . esc_html__( 'Demonstration', 'fashion-store-catalogue' ) . '</strong>';
		}
	}

	/**
	 * Renders the catalogue screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$currency = get_option( 'woocommerce_currency' );
		$stock    = get_option( 'woocommerce_manage_stock' );
		$filters  = get_option( 'fs_catalogue_show_filters', 'yes' );
		$log      = get_option( 'fs_catalogue_install_log', array() );
		$guide    = FS_CATALOGUE_DIR . 'docs/product-management.md';
		$template = FS_CATALOGUE_DIR . 'import/woocommerce-product-import-template.csv';
		$sample   = FS_CATALOGUE_DIR . 'import/sample-products-DEMONSTRATION.csv';

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Catalogue', 'fashion-store-catalogue' ) . '</h1>';
		echo '<p>' . esc_html__( 'This screen prepares categories, attributes, currency, and stock. It does not create products. The sample CSV is demonstration data and stays unpublished until you import it yourself as drafts.', 'fashion-store-catalogue' ) . '</p>';

		echo '<h2>' . esc_html__( 'Store settings', 'fashion-store-catalogue' ) . '</h2>';
		echo '<table class="widefat striped" style="max-width:46rem;"><tbody>';
		self::settings_row( __( 'Currency', 'fashion-store-catalogue' ), (string) $currency );
		self::settings_row( __( 'Stock management', 'fashion-store-catalogue' ), 'yes' === $stock ? __( 'On', 'fashion-store-catalogue' ) : __( 'Off', 'fashion-store-catalogue' ) );
		self::settings_row( __( 'Shop filters', 'fashion-store-catalogue' ), 'yes' === $filters ? __( 'Shown on the shop', 'fashion-store-catalogue' ) : __( 'Hidden', 'fashion-store-catalogue' ) );
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Categories', 'fashion-store-catalogue' ) . '</h2>';
		self::render_categories();

		echo '<h2>' . esc_html__( 'Attributes', 'fashion-store-catalogue' ) . '</h2>';
		self::render_attributes();

		echo '<h2>' . esc_html__( 'Actions', 'fashion-store-catalogue' ) . '</h2>';
		echo '<form method="post" style="margin-bottom:1rem;">';
		wp_nonce_field( 'fs_catalogue_action' );
		echo '<input type="hidden" name="fs_catalogue_action" value="setup" />';
		submit_button( __( 'Repair catalogue structure', 'fashion-store-catalogue' ), 'primary', 'submit', false );
		echo '</form>';

		$recent   = get_option( 'fs_catalogue_track_recently_viewed', 'yes' );
		$reviews  = get_option( 'woocommerce_enable_reviews' );
		$ratings  = get_option( 'woocommerce_enable_review_rating' );

		echo '<form method="post" style="margin-bottom:1rem;max-width:46rem;">';
		wp_nonce_field( 'fs_catalogue_action' );
		echo '<input type="hidden" name="fs_catalogue_action" value="save" />';
		echo '<p><label><input type="checkbox" name="fs_catalogue_show_filters" value="yes" ' . checked( $filters, 'yes', false ) . ' /> ';
		echo esc_html__( 'Show native search and attribute filters on the shop and category pages.', 'fashion-store-catalogue' );
		echo '</label></p>';
		echo '<p><label><input type="checkbox" name="fs_catalogue_track_recently_viewed" value="yes" ' . checked( $recent, 'yes', false ) . ' /> ';
		echo esc_html__( 'Remember recently viewed products in WooCommerce’s first-party cookie of product numbers.', 'fashion-store-catalogue' );
		echo '</label></p>';

		echo '<h2>' . esc_html__( 'Size guides', 'fashion-store-catalogue' ) . '</h2>';
		echo '<p>' . esc_html__( 'These notes are yours to write. Leave a box empty and that guide stays hidden. A note on the product itself replaces the matching shop default.', 'fashion-store-catalogue' ) . '</p>';
		self::guide_field( 'fs_catalogue_default_garment_guide', __( 'Garment size guide', 'fashion-store-catalogue' ), __( 'Used for products in Garments when that product has no garment guide of its own.', 'fashion-store-catalogue' ) );
		self::guide_field( 'fs_catalogue_default_ring_guide', __( 'Ring size guide', 'fashion-store-catalogue' ), __( 'Used for products in Rings when that product has no ring guide of its own.', 'fashion-store-catalogue' ) );
		self::guide_field( 'fs_catalogue_default_bangle_guide', __( 'Bangle size guide', 'fashion-store-catalogue' ), __( 'Used for products in Bangles when that product has no bangle guide of its own.', 'fashion-store-catalogue' ) );
		submit_button( __( 'Save catalogue choices', 'fashion-store-catalogue' ), 'secondary', 'submit', false );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Reviews', 'fashion-store-catalogue' ) . '</h2>';
		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: reviews state, 2: star rating state */
				__( 'WooCommerce reviews are %1$s. Star ratings are %2$s. Customers write reviews from the product page. This catalogue does not add sample reviews.', 'fashion-store-catalogue' ),
				'yes' === $reviews ? __( 'on', 'fashion-store-catalogue' ) : __( 'off', 'fashion-store-catalogue' ),
				'yes' === $ratings ? __( 'on', 'fashion-store-catalogue' ) : __( 'off', 'fashion-store-catalogue' )
			)
		) . '</p>';
		echo '<form method="post" style="margin-bottom:1rem;">';
		wp_nonce_field( 'fs_catalogue_action' );
		echo '<input type="hidden" name="fs_catalogue_action" value="enable-reviews" />';
		submit_button( __( 'Enable native reviews and star ratings', 'fashion-store-catalogue' ), 'secondary', 'submit', false );
		echo '</form>';

		if ( is_array( get_option( 'fs_catalogue_previous_store_settings', null ) ) ) {
			echo '<form method="post">';
			wp_nonce_field( 'fs_catalogue_action' );
			echo '<input type="hidden" name="fs_catalogue_action" value="restore-settings" />';
			submit_button( __( 'Restore currency and stock settings from before catalogue setup', 'fashion-store-catalogue' ), 'secondary', 'submit', false );
			echo '</form>';
		}

		echo '<h2>' . esc_html__( 'Import files', 'fashion-store-catalogue' ) . '</h2>';
		echo '<ul>';
		echo '<li>' . esc_html__( 'Empty import template:', 'fashion-store-catalogue' ) . ' <code>' . esc_html( $template ) . '</code></li>';
		echo '<li>' . esc_html__( 'Demonstration sample, drafts only:', 'fashion-store-catalogue' ) . ' <code>' . esc_html( $sample ) . '</code></li>';
		echo '<li>' . esc_html__( 'Product management guide:', 'fashion-store-catalogue' ) . ' <code>' . esc_html( $guide ) . '</code></li>';
		echo '</ul>';
		echo '<p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=product&page=product_importer' ) ) . '">' . esc_html__( 'Open the WooCommerce product importer', 'fashion-store-catalogue' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Open bulk product editing', 'fashion-store-catalogue' ) . '</a></p>';
		echo '<p>' . esc_html__( 'Bulk edit can set garment and jewellery specifications on the selected products. Leave a box blank to keep the current text. Price, stock, categories, and Linked Products stay on WooCommerce’s own screens. Wishlist pages use the shortcode [fs_catalogue_wishlist]. Colour chips are optional hex values on Products → Attributes → Colour. Existing colour names are left in place when the catalogue adds a missing colour.', 'fashion-store-catalogue' ) . '</p>';

		if ( is_array( $log ) && $log ) {
			echo '<h2>' . esc_html__( 'Latest setup log', 'fashion-store-catalogue' ) . '</h2><ul>';
			foreach ( $log as $line ) {
				echo '<li>' . esc_html( (string) $line ) . '</li>';
			}
			echo '</ul>';
		}

		echo '</div>';
	}

	/**
	 * Prints one shop-default size guide field.
	 *
	 * @param string $key   Option key.
	 * @param string $label Field label.
	 * @param string $help  Help text.
	 */
	private static function guide_field( $key, $label, $help ) {
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $label ) . '</strong></label><br />';
		echo '<textarea class="large-text" rows="5" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( (string) get_option( $key, '' ) ) . '</textarea><br />';
		echo '<span class="description">' . esc_html( $help ) . '</span></p>';
	}

	/**
	 * Prints one settings row.
	 *
	 * @param string $label Row label.
	 * @param string $value Row value.
	 */
	private static function settings_row( $label, $value ) {
		echo '<tr><th style="width:14rem;">' . esc_html( $label ) . '</th><td>' . esc_html( $value ) . '</td></tr>';
	}

	/**
	 * Lists catalogue categories and whether each slug exists.
	 */
	private static function render_categories() {
		require_once FS_CATALOGUE_DIR . 'includes/data-categories.php';

		echo '<table class="widefat striped" style="max-width:46rem;"><thead><tr><th>' . esc_html__( 'Category', 'fashion-store-catalogue' ) . '</th><th>' . esc_html__( 'State', 'fashion-store-catalogue' ) . '</th></tr></thead><tbody>';
		foreach ( fs_catalogue_category_tree() as $parent ) {
			self::category_row( $parent['name'], $parent['slug'] );
			foreach ( $parent['children'] as $child ) {
				self::category_row( $parent['name'] . ' / ' . $child['name'], $child['slug'] );
			}
		}
		echo '</tbody></table>';
	}

	/**
	 * Prints one category status row.
	 *
	 * @param string $name Category label.
	 * @param string $slug Category slug.
	 */
	private static function category_row( $name, $slug ) {
		$term  = get_term_by( 'slug', $slug, 'product_cat' );
		$state = $term instanceof WP_Term ? __( 'Ready', 'fashion-store-catalogue' ) : __( 'Missing', 'fashion-store-catalogue' );
		echo '<tr><td>' . esc_html( $name ) . '</td><td>' . esc_html( $state ) . '</td></tr>';
	}

	/**
	 * Lists global attributes and term counts.
	 */
	private static function render_attributes() {
		require_once FS_CATALOGUE_DIR . 'includes/data-attributes.php';

		echo '<table class="widefat striped" style="max-width:46rem;"><thead><tr><th>' . esc_html__( 'Attribute', 'fashion-store-catalogue' ) . '</th><th>' . esc_html__( 'Terms', 'fashion-store-catalogue' ) . '</th></tr></thead><tbody>';
		foreach ( fs_catalogue_attribute_definitions() as $slug => $definition ) {
			$count = __( 'Missing', 'fashion-store-catalogue' );
			if ( function_exists( 'wc_attribute_taxonomy_name' ) ) {
				$taxonomy = wc_attribute_taxonomy_name( $slug );
				if ( taxonomy_exists( $taxonomy ) ) {
					$counted = wp_count_terms(
						array(
							'taxonomy'   => $taxonomy,
							'hide_empty' => false,
						)
					);
					$count   = is_wp_error( $counted ) ? __( 'Unavailable', 'fashion-store-catalogue' ) : (string) (int) $counted;
				}
			}
			echo '<tr><td>' . esc_html( $definition['name'] ) . '</td><td>' . esc_html( $count ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Counts published products that still carry demonstration markers.
	 *
	 * @return int
	 */
	private static function published_demonstration_count() {
		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => self::demonstration_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);

		return (int) $query->found_posts;
	}

	/**
	 * Whether a product row is demonstration data.
	 *
	 * @param int $post_id Product id.
	 * @return bool
	 */
	private static function is_demonstration_product( $post_id ) {
		$flag = (string) get_post_meta( $post_id, 'fs_catalogue_data', true );
		$sku  = (string) get_post_meta( $post_id, '_sku', true );
		return 'demonstration' === $flag || 0 === strpos( $sku, 'DEMO-' );
	}

	/**
	 * Meta query shared by demonstration warnings.
	 *
	 * @return array<string,mixed>
	 */
	private static function demonstration_meta_query() {
		return array(
			'relation' => 'OR',
			array(
				'key'   => 'fs_catalogue_data',
				'value' => 'demonstration',
			),
			array(
				'key'     => '_sku',
				'value'   => 'DEMO-',
				'compare' => 'LIKE',
			),
		);
	}

	/**
	 * Maps a transient flag to notice text.
	 *
	 * @param string $flag Notice flag.
	 * @return string
	 */
	private static function notice_text( $flag ) {
		if ( 'setup' === $flag ) {
			return __( 'Catalogue structure checked. Categories and attributes are ready. No products were created.', 'fashion-store-catalogue' );
		}
		if ( 'saved' === $flag ) {
			return __( 'Catalogue choices saved. Empty size guides stay hidden.', 'fashion-store-catalogue' );
		}
		if ( 'reviews' === $flag ) {
			return __( 'WooCommerce reviews and star ratings are on. No reviews were created.', 'fashion-store-catalogue' );
		}
		if ( 'restored' === $flag ) {
			return __( 'Currency and stock settings were restored to the values saved before the first catalogue setup.', 'fashion-store-catalogue' );
		}
		return __( 'There was no saved settings snapshot to restore.', 'fashion-store-catalogue' );
	}
}
