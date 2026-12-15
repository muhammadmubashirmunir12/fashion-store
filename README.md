# Garments & Jewellery

A fashion storefront built on WordPress, WooCommerce, and an Astra child theme, with custom catalogue, checkout, and store operations plugins.

## Store preview

Screenshots from the local QA build using demo products and delivery rates.

### 25-second demo

Browse the shop, add a demo product to the cart, and review Lahore delivery and Cash on Delivery at checkout. The recording stops before order submission.

[![Animated preview of the homepage, shop, cart, and checkout](docs/demo/store-demo.gif)](docs/demo/store-demo.mp4)

[Open the full demo (MP4)](docs/demo/store-demo.mp4)

### Storefront

![Garments & Jewellery homepage with navigation and collection links](docs/screenshots/storefront.png)

### Checkout

![Guest checkout with billing fields, a Lahore delivery charge, and Cash on Delivery](docs/screenshots/checkout.png)

## Project documentation

See the [release checklist](RELEASE_CHECKLIST.md) for browser, accessibility, and checkout verification.

Shared brand config, the module loader, the homepage, and content pages live in `wp-content/themes/astra-child/`. Catalogue work is in `wp-content/plugins/fashion-store-catalogue/`. Checkout and WhatsApp work are in `wp-content/plugins/fs-checkout/`. Ownership rules are in `AGENTS.md`. Do not start a second copy of those features.

| Document | Use it for |
| --- | --- |
| [PROJECT_MASTER.md](PROJECT_MASTER.md) | Architecture, configuration, and launch criteria |
| [AGENTS.md](AGENTS.md) | File ownership and coding rules |
| [AGENT_TASKS.md](AGENT_TASKS.md) | Work split for parallel agents |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Manual install on InfinityFree |

Check the theme without WordPress:

```bash
php tools/check-theme.php
```

Package a zip for the WordPress theme uploader:

```powershell
powershell -File tools/package-theme.ps1
```
