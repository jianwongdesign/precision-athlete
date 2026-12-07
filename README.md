# Precision Athlete

[Review the storefront](https://jianwongdesign.github.io/precision-athlete/)

A custom WordPress theme and WooCommerce catalogue built from the supplied Precision Athlete identity and concept artwork. GitHub Pages serves a static copy of the catalogue. The local WordPress installation is the editable source.

## Run WordPress

With Docker and Docker Compose installed, run `./scripts/local-up.sh` from this directory. Open [the storefront](http://localhost:8293/) or [WordPress admin](http://localhost:8293/wp-admin/). The local username is `precision_editor`. The generated password is stored under `WP_ADMIN_PASSWORD` in the ignored local `.env` file.

The installer sets up an isolated database, installs WooCommerce, activates the standalone theme, and creates the review catalogue. Docker volumes retain edits across restarts. Run the same script to resume.

## Edit the storefront

- **Pages → Home** controls the main headline, introduction (Excerpt), and optional content below the lineup.
- **Products** controls names, images, pricing, descriptions, visibility, categories and display order. The homepage lists the first three visible products by menu order.
- **Pages** contains Our approach and the Field notes introduction. **Posts** in the Field notes category populate the journal.
- **Appearance → Menus** can assign a custom header menu.

The three product names and pack visuals come from the supplied concept. Prices, specifications, shipping terms and payment methods await client confirmation. The demo products have no price and cannot be ordered. Before a sales launch, configure WooCommerce for the store's market and replace the concept visuals with approved pack shots.

## Refresh the review

Run `python3 -m pip install beautifulsoup4` in a Python environment, then `python3 scripts/export-review.py` while the local site is running. The exporter follows public catalogue links, copies product images, and writes relative URLs to `docs/`. Publish that directory using GitHub Pages from the main branch. The editor, database and credentials stay local.
