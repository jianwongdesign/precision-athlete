# Precision Athlete

[Review the storefront](https://jianwongdesign.github.io/precision-athlete/)

A custom WordPress theme and WooCommerce catalogue built from the supplied Precision Athlete identity and concept artwork. GitHub Pages serves the catalogue and a browser-only cart, checkout and order confirmation for client review. The local WordPress installation is the editable source.

## Run WordPress

With Docker and Docker Compose installed, run `./scripts/local-up.sh` from this directory. Open [the storefront](http://localhost:8293/) or [WordPress admin](http://localhost:8293/wp-admin/). The local username is `precision_editor`. The generated password is stored under `WP_ADMIN_PASSWORD` in the ignored local `.env` file.

The installer sets up an isolated database, installs WooCommerce, activates the standalone theme, and creates the review catalogue. Docker volumes retain edits across restarts. Run the same script to resume.

## Edit the storefront

- **Pages → Home** controls the main headline, introduction (Excerpt), and optional content below the lineup.
- **Products** controls names, images, pricing, descriptions, visibility, categories and display order. The homepage lists the first three visible products by menu order.
- **Pages** contains Our approach, the Field notes introduction and Customer care. **Posts** in the Field notes category populate the journal and its reading links.
- **Appearance → Customize → Footer** controls the brand introduction and the Precision Experience heading, introduction and three service summaries shown directly in the footer. Customer care contains the draft delivery, returns and support information linked from the footer.
- **Appearance → Menus** can assign a custom header menu.

The store uses SGD. The sample catalogue demonstrates in-stock, low-stock and sold-out products. Edit quantity, the low-stock threshold and backorders under **Products → Inventory**. Edit **Series stage**, **Product headline** and **Benefits** under **Product data → General**. Clear a line to hide it. The same text appears in the lineup, shop, category and product detail views. Edit product type and training routine under **Attributes**.

## Checkout review

[Open the checkout preview](https://jianwongdesign.github.io/precision-athlete/checkout/). Add a product or use the sample shopper button on the empty checkout. The public preview keeps the cart in the browser tab and uses fictional delivery details. Prices, quantities and the S$5 delivery fee are review examples.

Local WordPress uses native WooCommerce cart and checkout pages. A guest can submit a test order using the offline gateway labelled **Test payment**. WooCommerce records it on hold and updates inventory. The local container has no configured mail transport. Before accepting live orders, confirm the real catalogue and shipping rates, configure the merchant’s payment service and transactional email, and replace the review settings on the production host.

## Member portal

[Open the member portal](https://jianwongdesign.github.io/precision-athlete/my-account/). Join with the prefilled sample email to see your points, store credit and order history. Each order opens to show products, delivery and rewards used. Demo membership and orders stay in this browser tab. The WordPress header opens the native WooCommerce account with login, orders, saved addresses and account details.

## Athlete Club demo

[Try the sign-up reward](https://jianwongdesign.github.io/precision-athlete/store-credit/). Join with the sample email to receive 50 welcome points. Choose **Use 50 points for S$5 off** at checkout on a basket of S$30 or more in products. The public preview simulates the membership in the browser tab. In local WooCommerce, registering a customer unlocks a single-use S$5 reward in **My account**. It can be redeemed while signed in to that account.

## Store credit demo

[Try store credit](https://jianwongdesign.github.io/precision-athlete/store-credit/). A test order with at least S$30 of merchandise earns S$10 for a later qualifying order. Delivery is excluded. Redeem one reward per order. Orders using credit do not earn another reward.

On GitHub Pages the balance starts at zero and stays in the current browser tab. The thank-you page offers a second sample order. Apply the credit at checkout to see the revised total. In local WooCommerce the confirmation provides a single-use coupon linked to the test billing email. Use that email again when redeeming. Local issuance is limited to the SGD review store and its offline test gateway.

## Refresh the review

Run `python3 -m pip install beautifulsoup4` in a Python environment, then `python3 scripts/export-review.py` while the local site is running. The exporter follows public catalogue links, copies product images, and writes relative URLs to `docs/`. Publish that directory using GitHub Pages from the main branch. The editor, database and credentials stay local.
