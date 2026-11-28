# Garments & Jewellery

Astra child theme and agent contracts for a WooCommerce shop. WordPress, Astra, and WooCommerce stay on the host.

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
