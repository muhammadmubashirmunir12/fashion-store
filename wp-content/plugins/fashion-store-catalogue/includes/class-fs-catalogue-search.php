<?php
/**
 * Storefront product search by name or SKU.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extends the public product search. Visibility, taxonomies, order, and paging stay on the query.
 */
class FS_Catalogue_Search {

	/**
	 * Registers the search clause.
	 */
	public static function init() {
		add_filter( 'posts_search', array( __CLASS__, 'include_sku' ), 20, 2 );
	}

	/**
	 * Adds parent and variation SKU matches to a public product search.
	 *
	 * @param string   $search Existing search SQL.
	 * @param WP_Query $query  Query.
	 * @return string
	 */
	public static function include_sku( $search, $query ) {
		if ( ! self::is_public_product_search( $query ) ) {
			return $search;
		}

		$terms = array();
		if ( isset( $query->query_vars['search_terms'] ) && is_array( $query->query_vars['search_terms'] ) ) {
			$terms = $query->query_vars['search_terms'];
		}
		$groups = fs_catalogue_search_terms_for_sku( $terms );
		if ( array() === $groups['positive'] ) {
			return $search;
		}

		$sku_sql = self::sku_match_sql( $groups['positive'], $groups['negative'] );
		if ( '' === $sku_sql ) {
			return $search;
		}

		return fs_catalogue_insert_sku_search_sql( $search, $sku_sql );
	}

	/**
	 * Whether this is the public catalogue search.
	 *
	 * @param WP_Query $query Query.
	 * @return bool
	 */
	private static function is_public_product_search( $query ) {
		if ( ! $query instanceof WP_Query || ! $query->is_main_query() || ! $query->is_search() ) {
			return false;
		}
		if ( is_admin() ) {
			return false;
		}

		$post_type = $query->get( 'post_type' );
		if ( 'product' === $post_type ) {
			return true;
		}

		return is_array( $post_type ) && array( 'product' ) === array_values( $post_type );
	}

	/**
	 * Prepared condition matching a published product SKU or its published variations.
	 *
	 * @param array<int,string> $positive Terms that must match.
	 * @param array<int,string> $negative Terms that must not match.
	 * @return string
	 */
	private static function sku_match_sql( $positive, $negative ) {
		global $wpdb;

		if ( ! is_array( $positive ) || array() === $positive ) {
			return '';
		}

		$conditions = array();
		$values     = array();
		foreach ( $positive as $term ) {
			$conditions[] = 'pm.meta_value LIKE %s';
			$values[]     = '%' . $wpdb->esc_like( (string) $term ) . '%';
		}
		foreach ( $negative as $term ) {
			$conditions[] = 'pm.meta_value NOT LIKE %s';
			$values[]     = '%' . $wpdb->esc_like( (string) $term ) . '%';
		}

		$where   = implode( ' AND ', $conditions );
		$product = $wpdb->prepare(
			"SELECT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} sku_product ON sku_product.ID = pm.post_id AND sku_product.post_type = 'product' AND sku_product.post_status = 'publish' WHERE pm.meta_key = '_sku' AND {$where}",
			$values
		);
		$variation = $wpdb->prepare(
			"SELECT sku_variation.post_parent FROM {$wpdb->posts} sku_variation INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = sku_variation.ID AND pm.meta_key = '_sku' WHERE sku_variation.post_type = 'product_variation' AND sku_variation.post_status = 'publish' AND sku_variation.post_parent > 0 AND {$where}",
			$values
		);

		if ( ! is_string( $product ) || ! is_string( $variation ) || '' === $product || '' === $variation ) {
			return '';
		}

		return "{$wpdb->posts}.ID IN ({$product}) OR {$wpdb->posts}.ID IN ({$variation})";
	}
}
