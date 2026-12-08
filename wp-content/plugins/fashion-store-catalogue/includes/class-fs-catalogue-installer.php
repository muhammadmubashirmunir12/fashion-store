<?php
/**
 * Creates catalogue terms and applies native store settings.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Idempotent catalogue setup. Does not create products.
 */
class FS_Catalogue_Installer {

	/**
	 * Prevents a second setup pass in the same request.
	 *
	 * @var bool
	 */
	private static $ran = false;

	/**
	 * Activation entry point.
	 */
	public static function activate() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			set_transient( 'fs_catalogue_needs_woocommerce', '1', MINUTE_IN_SECONDS );
			return;
		}

		self::install();
	}

	/**
	 * Installs once when an administrator opens wp-admin after the plugin is copied in.
	 */
	public static function maybe_install() {
		if ( get_option( 'fs_catalogue_version' ) === FS_CATALOGUE_VERSION ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		self::install();
	}

	/**
	 * Flushes permalinks after WooCommerce has registered attribute archives.
	 */
	public static function maybe_flush_rewrites() {
		if ( 'yes' !== get_option( 'fs_catalogue_flush_rewrite' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		delete_option( 'fs_catalogue_flush_rewrite' );
	}

	/**
	 * Creates categories, attributes, and first-run store settings.
	 *
	 * @return array<int,string>
	 */
	public static function install() {
		if ( self::$ran ) {
			$log = get_option( 'fs_catalogue_install_log', array() );
			return is_array( $log ) ? $log : array();
		}

		self::$ran = true;

		if ( ! function_exists( 'wc_create_attribute' ) ) {
			return array( 'WooCommerce is required before catalogue setup can run.' );
		}

		require_once FS_CATALOGUE_DIR . 'includes/data-categories.php';
		require_once FS_CATALOGUE_DIR . 'includes/data-attributes.php';

		$log   = array();
		$log[] = self::install_attributes();
		$log   = array_merge( $log, self::install_categories( fs_catalogue_category_tree(), 0 ) );
		$log[] = self::apply_store_settings();

		update_option( 'fs_catalogue_flush_rewrite', 'yes' );
		update_option( 'fs_catalogue_version', FS_CATALOGUE_VERSION );
		update_option( 'fs_catalogue_install_log', $log );

		return $log;
	}

	/**
	 * Restores the WooCommerce options captured before the first catalogue setup.
	 *
	 * @return bool
	 */
	public static function restore_store_settings() {
		$snapshot = get_option( 'fs_catalogue_previous_store_settings', null );
		if ( ! is_array( $snapshot ) ) {
			return false;
		}

		foreach ( $snapshot as $key => $value ) {
			if ( ! is_string( $key ) ) {
				continue;
			}
			if ( null === $value ) {
				delete_option( $key );
				continue;
			}
			update_option( $key, $value );
		}

		delete_option( 'fs_catalogue_settings_applied' );
		return true;
	}

	/**
	 * Store options this catalogue owns on the first setup only.
	 *
	 * Later setup runs repair terms and leave currency and stock choices alone.
	 *
	 * @return array<string,string>
	 */
	public static function store_setting_definitions() {
		return array(
			'woocommerce_currency'                  => 'PKR',
			'woocommerce_currency_pos'              => 'left_space',
			'woocommerce_price_thousand_sep'        => ',',
			'woocommerce_price_decimal_sep'         => '.',
			'woocommerce_price_num_decimals'        => '2',
			'woocommerce_manage_stock'              => 'yes',
			'woocommerce_hide_out_of_stock_items'   => 'no',
			'woocommerce_stock_format'              => 'low_amount',
			'woocommerce_notify_low_stock'          => 'yes',
			'woocommerce_notify_no_stock'           => 'yes',
			'woocommerce_notify_low_stock_amount'   => '2',
			'woocommerce_weight_unit'               => 'kg',
			'woocommerce_dimension_unit'            => 'cm',
			'woocommerce_enable_reviews'            => 'yes',
			'woocommerce_enable_review_rating'      => 'yes',
			'woocommerce_default_catalog_orderby'   => 'menu_order',
		);
	}

	/**
	 * Creates global attributes and their terms.
	 *
	 * @return string
	 */
	private static function install_attributes() {
		$created = 0;
		$kept    = 0;

		foreach ( fs_catalogue_attribute_definitions() as $slug => $definition ) {
			$attribute_id = self::ensure_attribute( $slug, $definition['name'] );
			if ( ! $attribute_id ) {
				continue;
			}

			$taxonomy = self::ensure_attribute_taxonomy( $slug, $definition['name'] );
			$position = 0;

			foreach ( $definition['terms'] as $term_name ) {
				$result = self::ensure_term( $term_name, $taxonomy, $position );
				if ( 'created' === $result ) {
					++$created;
				} elseif ( 'kept' === $result ) {
					++$kept;
				}
				++$position;
			}
		}

		return sprintf(
			'Attributes ready. New terms: %1$d. Existing terms left in place: %2$d.',
			$created,
			$kept
		);
	}

	/**
	 * Creates or updates one global attribute.
	 *
	 * @param string $slug Attribute slug without the pa_ prefix.
	 * @param string $name Attribute label.
	 * @return int
	 */
	private static function ensure_attribute( $slug, $name ) {
		self::clear_attribute_cache();

		$attribute_id = wc_attribute_taxonomy_id_by_name( $slug );
		$args         = array(
			'name'         => $name,
			'slug'         => $slug,
			'type'         => 'select',
			'order_by'     => 'menu_order',
			'has_archives' => true,
		);

		if ( $attribute_id ) {
			if ( function_exists( 'wc_update_attribute' ) ) {
				wc_update_attribute( $attribute_id, $args );
			}
			self::clear_attribute_cache();
			return (int) $attribute_id;
		}

		$result = wc_create_attribute( $args );
		self::clear_attribute_cache();

		if ( is_wp_error( $result ) ) {
			return (int) wc_attribute_taxonomy_id_by_name( $slug );
		}

		return (int) $result;
	}

	/**
	 * Registers an attribute taxonomy in the current request so terms can be inserted.
	 *
	 * WooCommerce registers the public rewrite on the following request.
	 *
	 * @param string $slug  Attribute slug.
	 * @param string $label Attribute label.
	 * @return string
	 */
	private static function ensure_attribute_taxonomy( $slug, $label ) {
		$taxonomy = wc_attribute_taxonomy_name( $slug );
		if ( taxonomy_exists( $taxonomy ) ) {
			return $taxonomy;
		}

		register_taxonomy(
			$taxonomy,
			array( 'product' ),
			array(
				'hierarchical' => false,
				'show_ui'      => false,
				'query_var'    => true,
				'rewrite'      => false,
				'labels'       => array(
					'name' => $label,
				),
			)
		);

		return $taxonomy;
	}

	/**
	 * Inserts a category and its children.
	 *
	 * @param array<int,array<string,mixed>> $categories Categories.
	 * @param int                            $parent_id  Parent term id.
	 * @return array<int,string>
	 */
	private static function install_categories( $categories, $parent_id ) {
		$log = array();

		foreach ( $categories as $category ) {
			$term_id = self::ensure_category( $category, $parent_id );
			if ( ! $term_id ) {
				$log[] = sprintf( 'Category could not be saved: %s.', $category['name'] );
				continue;
			}

			$log[] = sprintf( 'Category ready: %s.', $category['name'] );

			if ( ! empty( $category['children'] ) && is_array( $category['children'] ) ) {
				$log = array_merge( $log, self::install_categories( $category['children'], $term_id ) );
			}
		}

		return $log;
	}

	/**
	 * Creates a product category or moves it under the catalogue parent.
	 *
	 * @param array<string,mixed> $category  Category data.
	 * @param int                 $parent_id Parent term id.
	 * @return int
	 */
	private static function ensure_category( $category, $parent_id ) {
		$existing = get_term_by( 'slug', $category['slug'], 'product_cat' );

		if ( $existing instanceof WP_Term ) {
			if ( (int) $existing->parent !== (int) $parent_id ) {
				wp_update_term(
					(int) $existing->term_id,
					'product_cat',
					array(
						'parent' => $parent_id,
					)
				);
			}
			return (int) $existing->term_id;
		}

		$inserted = wp_insert_term(
			$category['name'],
			'product_cat',
			array(
				'slug'        => $category['slug'],
				'parent'      => $parent_id,
				'description' => $category['description'],
			)
		);

		if ( is_wp_error( $inserted ) ) {
			return 0;
		}

		return (int) $inserted['term_id'];
	}

	/**
	 * Creates an attribute term once.
	 *
	 * @param string $name     Term name.
	 * @param string $taxonomy Taxonomy name.
	 * @param int    $position Menu order for a newly created term.
	 * @return string created|kept|failed
	 */
	private static function ensure_term( $name, $taxonomy, $position ) {
		$existing = get_term_by( 'name', $name, $taxonomy );
		if ( $existing instanceof WP_Term ) {
			return 'kept';
		}

		$inserted = wp_insert_term(
			$name,
			$taxonomy,
			array(
				'slug' => sanitize_title( $name ),
			)
		);

		if ( is_wp_error( $inserted ) ) {
			if ( 'term_exists' === $inserted->get_error_code() ) {
				return 'kept';
			}
			return 'failed';
		}

		update_term_meta( (int) $inserted['term_id'], 'order', $position );
		return 'created';
	}

	/**
	 * Applies Pakistani rupee and stock settings the first time only.
	 *
	 * @return string
	 */
	private static function apply_store_settings() {
		if ( 'yes' === get_option( 'fs_catalogue_settings_applied' ) ) {
			return 'Currency and stock settings were already applied, so this run left them as they are.';
		}

		$snapshot = array();
		foreach ( self::store_setting_definitions() as $key => $value ) {
			$snapshot[ $key ] = get_option( $key, null );
			update_option( $key, $value );
		}

		update_option( 'fs_catalogue_previous_store_settings', $snapshot, false );
		update_option( 'fs_catalogue_settings_applied', 'yes' );

		return 'Currency set to PKR. Stock management is on. Weights use kg and dimensions use cm.';
	}

	/**
	 * Clears WooCommerce's attribute cache after a taxonomy change.
	 */
	private static function clear_attribute_cache() {
		delete_transient( 'wc_attribute_taxonomies' );
		if ( class_exists( 'WC_Cache_Helper' ) ) {
			WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
		}
	}
}
