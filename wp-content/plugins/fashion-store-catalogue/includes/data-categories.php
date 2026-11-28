<?php
/**
 * Catalogue category tree.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Garments and jewellery categories.
 *
 * @return array<int,array<string,mixed>>
 */
function fs_catalogue_category_tree() {
	return array(
		array(
			'name'        => 'Garments',
			'slug'        => 'garments',
			'description' => 'Clothing catalogue. Put each garment in the child category that matches it.',
			'children'    => array(
				array(
					'name'        => "Men's Clothing",
					'slug'        => 'mens-clothing',
					'description' => "Men's garments.",
				),
				array(
					'name'        => "Women's Clothing",
					'slug'        => 'womens-clothing',
					'description' => "Women's garments.",
				),
				array(
					'name'        => "Kids' Clothing",
					'slug'        => 'kids-clothing',
					'description' => "Children's garments.",
				),
				array(
					'name'        => 'Unstitched Clothing',
					'slug'        => 'unstitched-clothing',
					'description' => 'Fabric sold to be stitched, including suit lengths.',
				),
				array(
					'name'        => 'Ready-to-Wear',
					'slug'        => 'ready-to-wear',
					'description' => 'Finished garments that are ready to wear.',
				),
			),
		),
		array(
			'name'        => 'Jewellery',
			'slug'        => 'jewellery',
			'description' => 'Jewellery catalogue. Put each piece in the child category that matches it.',
			'children'    => array(
				array(
					'name'        => 'Earrings',
					'slug'        => 'earrings',
					'description' => 'Earrings.',
				),
				array(
					'name'        => 'Rings',
					'slug'        => 'rings',
					'description' => 'Rings.',
				),
				array(
					'name'        => 'Necklaces',
					'slug'        => 'necklaces',
					'description' => 'Necklaces.',
				),
				array(
					'name'        => 'Bracelets',
					'slug'        => 'bracelets',
					'description' => 'Bracelets.',
				),
				array(
					'name'        => 'Bangles',
					'slug'        => 'bangles',
					'description' => 'Bangles.',
				),
				array(
					'name'        => 'Jewellery Sets',
					'slug'        => 'jewellery-sets',
					'description' => 'Matching jewellery sold together as a set.',
				),
			),
		),
	);
}
