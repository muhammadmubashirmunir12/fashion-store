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
	 * Adds parent and variation SKU matches beside the name search.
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

		$ids = self::parent_ids_for_terms( $groups['positive'], $groups['negative'] );
		if ( array() === $ids ) {
			return $search;
		}

		$table = 'wp_posts';
		if ( preg_match( '/\b([A-Za-z0-9_]+)\.post_title\b/', (string) $search, $match ) ) {
			$table = $match[1];
		}

		$sku_sql = $table . '.ID IN (' . implode( ',', $ids ) . ')';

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
	 * Published parent products whose SKU, or a variation SKU, matches every term.
	 *
	 * @param array<int,string> $positive Terms that must match.
	 * @param array<int,string> $negative Terms that must not match.
	 * @return array<int,int>
	 */
	private static function parent_ids_for_terms( $positive, $negative ) {
		if ( ! is_array( $positive ) || array() === $positive ) {
			return array();
		}

		$sets = array();
		foreach ( $positive as $term ) {
			$sets[] = self::parents_for_sku_term( $term );
		}

		$ids = array_shift( $sets );
		if ( ! is_array( $ids ) ) {
			return array();
		}
		foreach ( $sets as $set ) {
			$ids = array_values( array_intersect( $ids, $set ) );
		}
		if ( array() === $ids || ! is_array( $negative ) ) {
			return array_map( 'absint', $ids );
		}

		$blocked = array();
		foreach ( $negative as $term ) {
			$blocked = array_merge( $blocked, self::parents_for_sku_term( $term ) );
		}

		return array_values( array_diff( array_map( 'absint', $ids ), array_map( 'absint', $blocked ) ) );
	}

	/**
	 * Parent product IDs for one SKU fragment.
	 *
	 * WordPress prepares the comparison. Variation matches use the parent product.
	 *
	 * @param string $term SKU fragment.
	 * @return array<int,int>
	 */
	private static function parents_for_sku_term( $term ) {
		$term = trim( (string) $term );
		if ( '' === $term ) {
			return array();
		}

		$found = new WP_Query(
			array(
				'post_type'              => array( 'product', 'product_variation' ),
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'suppress_filters'       => true,
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_sku',
						'value'   => $term,
						'compare' => 'LIKE',
					),
				),
			)
		);

		$parents = array();
		foreach ( $found->posts as $post_id ) {
			$post_id = absint( $post_id );
			if ( $post_id < 1 ) {
				continue;
			}
			if ( 'product_variation' === get_post_type( $post_id ) ) {
				$parent = absint( wp_get_post_parent_id( $post_id ) );
				if ( $parent > 0 && 'publish' === get_post_status( $parent ) ) {
					$parents[] = $parent;
				}
				continue;
			}
			$parents[] = $post_id;
		}

		return array_values( array_unique( $parents ) );
	}
}
