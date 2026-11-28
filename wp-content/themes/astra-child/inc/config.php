<?php
/**
 * Store configuration.
 *
 * Single source for the brand, colours, WhatsApp number, and business facts.
 * Read it through gj_config(). Keep secrets out of this file. Currency, tax,
 * shipping zones, and Cash on Delivery stay in WooCommerce settings.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

return array(
	'brand'    => array(
		'name'    => 'Garments & Jewellery',
		'tagline' => 'Apparel and jewellery for everyday and occasion.',
	),
	'colors'   => array(
		'primary'          => '#1c1917',
		'accent'           => '#8c6a3d',
		'accent_contrast'  => '#ffffff',
		'background'       => '#f6f3ee',
		'surface'          => '#ffffff',
		'text'             => '#292524',
		'muted'            => '#78716c',
		'line'             => '#e7e0d6',
	),
	'whatsapp' => array(
		// Digits only, country code included, no plus sign. Empty hides WhatsApp links.
		'number'          => '',
		'default_message' => 'Hello, I would like to place an order.',
		'product_message' => 'Hello, I would like to order this item:',
	),
	'business' => array(
		'legal_name' => 'Garments & Jewellery',
		'email'      => 'hello@example.com',
		'phone'      => '',
		'address'    => '',
		'city'       => '',
		'country'    => '',
		'hours'      => 'Monday to Saturday, 11:00 to 20:00',
	),
	'store'    => array(
		'cod_description' => 'Pay in cash when your order arrives.',
		'shipping_note'   => 'Delivery time and delivery charges are confirmed at checkout.',
	),
);
