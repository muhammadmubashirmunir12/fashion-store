# Operations settings contract

Owner of this plugin: operations. Path: `wp-content/plugins/fs-operations/`.

This file is the request to the architect. It does not change `AGENTS.md`, `inc/config.php`, or the storefront module.

## Option

`gj_operations_settings`

Written from **WooCommerce → Store operations** by a user with `manage_options`. Tracking and printable orders use `edit_shop_orders` and do not use this option for the order itself. Order meta keys are `_gj_operations_courier` and `_gj_operations_tracking`.

The option does not store the WhatsApp number, currency, payment gateway, delivery prices, coupon codes, or analytics totals.

## Theme configuration

`FS_Operations_Plugin::filter_config()` is attached to the existing `gj_config` filter. The callback does not call `gj_config()`.

Non-empty saved values replace:

- `brand.name`
- `brand.tagline`, from the homepage announcement
- `business.legal_name`, `business.email`, `business.phone`, `business.address`, `business.city`, `business.country`, `business.hours`
- `store.cod_description`
- `store.shipping_note`
- `promo.announcement`, `promo.hero_kicker`, `promo.hero_text`, `promo.primary_label`, `promo.primary_url`, `promo.secondary_label`, `promo.secondary_url`, `promo.featured_intro`

Empty saved values leave the theme file as it is. `store.currency`, `store.payment_gateway`, `whatsapp.number`, and `colors.*` are not written.

A non-empty `seo.description` replaces `features.seo_description`. No new config key is required. An empty description leaves the theme value unchanged, including an empty string. Operations prints one `<meta name="description">` when the resolved value is non-empty and no other SEO plugin is active. It does not copy product or page text into that tag. Storefront must not print a second description tag.

`inc/config.php` stays empty for unknown business facts. The contract test can keep asserting those file values.

## Storefront interface

```php
$promo = apply_filters(
	'gj_operations_homepage',
	array(
		'announcement'    => '',
		'hero_kicker'     => '',
		'hero_text'       => '',
		'primary_label'   => '',
		'primary_url'     => '',
		'secondary_label' => '',
		'secondary_url'   => '',
		'featured_intro'  => '',
	)
);
```

Empty strings mean the storefront keeps its own labels and links. Saved values are plain text or an `http`/`https` URL or a same-site path. Do not call `gj_config()` from this filter.

The announcement is also copied to `brand.tagline`, which the current homepage already prints. Hero kicker, hero text, button labels, button links, and the featured introduction are saved and are not on the page until `modules/storefront/includes/render.php` reads this filter.

## Merchandising interface

Operations does not store product IDs. Catalogue keeps `pa_occasion`, `pa_colour`, categories, upsells, and cross-sells. Storefront keeps page markup. The owner edits presentation under **WooCommerce → Store operations**. Empty sections stay hidden.

```php
$presentation = apply_filters(
	'gj_operations_merchandising',
	array(
		'seasonal'   => array(
			'enabled'    => 'no',
			'heading'    => '',
			'intro'      => '',
			'categories' => array(),
		),
		'occasions'  => array(
			'enabled' => 'no',
			'heading' => '',
			'intro'   => '',
			'terms'   => array(),
		),
		'colours'    => array(
			'enabled' => 'no',
			'heading' => '',
			'terms'   => array(),
		),
		'gifts'      => array(
			'enabled'    => 'no',
			'heading'    => '',
			'intro'      => '',
			'collection' => '',
			'bands'      => array(),
		),
		'lookbooks'  => array(
			'enabled' => 'no',
			'pages'   => array(),
		),
	)
);
```

The filter replaces these keys. A hardcoded slug list passed in by the caller is cleared when the owner has not enabled that section.

| Key | Storefront reads | Record that must already exist |
| --- | --- | --- |
| `seasonal.categories` | Product category slugs | `product_cat` terms the owner created |
| `occasions.terms` | Occasion term slugs | `pa_occasion` terms from the catalogue |
| `colours.terms` | Colour term slugs | `pa_colour` terms from the catalogue |
| `gifts.collection` and `gifts.bands` | Category slug and whole-rupee bounds | WooCommerce category or grouped products. A band with both prices empty is absent. A blank price is not zero |
| `lookbooks.pages` | Published page slugs | WordPress pages whose content links to products. These are not product IDs |

Hide a section when `enabled` is not `yes` or its slug list is empty. A gift section is visible when the collection slug is set or at least one band has a minimum or a maximum. Do not invent a slug, a price, or a delivery promise when the value is empty. Do not query orders from the homepage.

`modules/storefront/includes/home.php` still selects seasonal categories from a fixed slug list. That file belongs to the storefront owner. It should call `gj_operations_merchandising` and hide the section when `seasonal.categories` is empty.

## Architect follow-up

- Register `wp-content/plugins/fs-operations/` as the operations path.
- Add that plugin to the PHP lint list in `tools/check-theme.php` when the ownership table is updated.
- Ask the storefront owner to read `gj_operations_homepage` in the hero, buttons, and featured introduction.
- Ask the storefront owner to read `gj_operations_merchandising` and to stop using a fixed seasonal slug list.
- Ask the catalogue owner to keep `pa_occasion` and `pa_colour` as the only occasion and colour attributes.
- No new `gj_config()` key is required for the meta description or these collections.
