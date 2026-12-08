<?php
/**
 * Store configuration.
 *
 * Single source for the brand, colours, and public business facts.
 * The WhatsApp number is stored by Fashion Store Checkout
 * (option fs_checkout_settings, key whatsapp_number). Leave whatsapp.number
 * empty here so the shop does not keep two numbers.
 * Read it through gj_config(). Keep secrets out of this file.
 * Leave unknown business facts empty. Do not invent them.
 * store.currency and store.payment_gateway record the project requirements:
 * PKR and Cash on Delivery. The catalogue installer and fs-checkout apply
 * those in WooCommerce. Do not add another writer in this theme.
 * Tax, shipping zones, and delivery prices stay empty until the business
 * supplies them.
 *
 * @package Garments_Jewellery
 */

defined( 'ABSPATH' ) || exit;

return array(
	'brand'    => array(
		'name'    => 'Garments & Jewellery',
		'tagline' => '',
	),
	'colors'   => array(
		'primary'          => '#1c1917',
		'accent'           => '#8c6a3d',
		'accent_contrast'  => '#ffffff',
		'background'       => '#f6f3ee',
		'surface'          => '#ffffff',
		'text'             => '#292524',
		'muted'            => '#6e6863',
		'line'             => '#e7e0d6',
	),
	'whatsapp' => array(
		// Not the live number. Fashion Store Checkout stores that. Keep this empty.
		'number'          => '',
		'default_message' => 'Hello, I would like to place an order.',
		'product_message' => 'Hello, I would like to order this item:',
	),
	'business' => array(
		'legal_name' => '',
		'email'      => '',
		'phone'      => '',
		'address'    => '',
		'city'       => '',
		'country'    => '',
		'hours'      => '',
	),
	'store'    => array(
		'currency'        => 'PKR',
		'payment_gateway' => 'cod',
		'cod_description' => 'Pay in cash when your order arrives.',
		'shipping_note'   => '',
	),
	'features' => array(
		// Phase 5 switches. "no" or an empty value keeps the control hidden.
		// Agents read these keys. Only the integrator adds new ones.
		'swatches'         => 'yes',
		'wishlist'         => 'yes',
		'recently_viewed'  => 'yes',
		'quick_preview'    => 'yes',
		'size_guide'       => '',
		'faqs'             => array(),
		'analytics_id'     => '',
		'seo_description'  => '',
	),
);
