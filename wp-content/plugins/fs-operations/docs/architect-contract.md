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

## Architect follow-up

- Register `wp-content/plugins/fs-operations/` as the operations path.
- Add that plugin to the PHP lint list in `tools/check-theme.php` when the ownership table is updated.
- Ask the storefront owner to read `gj_operations_homepage` in the hero, buttons, and featured introduction.
