<?php
/**
 * Global product attributes.
 *
 * @package Fashion_Store_Catalogue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Size, colour, material, and occasion terms.
 *
 * Term order is the shop filter order for a new catalogue. Existing terms keep
 * the order already saved in WooCommerce.
 *
 * @return array<string,array{name:string,terms:array<int,string>}>
 */
function fs_catalogue_attribute_definitions() {
	return array(
		'size'     => array(
			'name'  => 'Size',
			'terms' => array(
				'XS',
				'S',
				'M',
				'L',
				'XL',
				'XXL',
				'3XL',
				'Free Size',
				'1-2 Years',
				'3-4 Years',
				'5-6 Years',
				'7-8 Years',
				'9-10 Years',
				'11-12 Years',
				'13-14 Years',
				'2.5 Metre',
				'3 Metre',
				'Adjustable',
				'11',
				'12',
				'13',
				'14',
				'15',
				'16',
				'17',
				'18',
				'19',
				'20',
				'2.2',
				'2.4',
				'2.6',
				'2.8',
				'2.10',
			),
		),
		'colour'   => array(
			'name'  => 'Colour',
			'terms' => array(
				'Black',
				'White',
				'Ivory',
				'Beige',
				'Brown',
				'Maroon',
				'Red',
				'Pink',
				'Peach',
				'Orange',
				'Mustard',
				'Yellow',
				'Green',
				'Teal',
				'Blue',
				'Navy',
				'Purple',
				'Gold',
				'Silver',
				'Rose Gold',
				'Multicolour',
				'Grey',
				'Cream',
				'Burgundy',
				'Magenta',
				'Olive',
				'Turquoise',
				'Champagne',
				'Emerald',
				'Coral',
				'Lavender',
			),
		),
		'material' => array(
			'name'  => 'Material',
			'terms' => array(
				'Cotton',
				'Lawn',
				'Khaddar',
				'Linen',
				'Silk',
				'Chiffon',
				'Organza',
				'Velvet',
				'Denim',
				'Jersey',
				'Wool',
				'Polyester',
				'Viscose',
				'Net',
				'Gold Plated',
				'Silver Plated',
				'Sterling Silver',
				'Brass',
				'Copper',
				'Stainless Steel',
				'Alloy',
				'Kundan',
				'Polki',
				'Pearls',
				'Beads',
				'Resin',
			),
		),
		'occasion' => array(
			'name'  => 'Occasion',
			'terms' => array(
				'Mehndi',
				'Barat',
				'Walima',
				'Nikah',
				'Eid',
				'Office',
				'Party',
				'Everyday',
			),
		),
	);
}
