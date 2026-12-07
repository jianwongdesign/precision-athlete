#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if command -v docker-compose >/dev/null; then compose=(docker-compose); else compose=(docker compose); fi
if [[ ! -e .env ]]; then
  (
    umask 077
    {
      echo "DB_PASSWORD=$(openssl rand -hex 24)"
      echo "WP_ADMIN_PASSWORD=$(openssl rand -hex 24)"
    } > .env
  )
fi
source .env
mkdir -p .local
"${compose[@]}" up -d wordpress
wp() { "${compose[@]}" run --rm -T cli wp "$@"; }
url="http://localhost:${WP_PORT:-8293}"
for attempt in {1..60}; do
  if "${compose[@]}" exec -T wordpress test -f /var/www/html/wp-config.php; then break; fi
  sleep 1
done
if ! wp core is-installed; then
  wp core install --url="$url" --title="Precision Athlete" --admin_user=precision_editor --admin_password="$WP_ADMIN_PASSWORD" --admin_email=editor@example.invalid --skip-email
fi
if ! wp plugin is-installed woocommerce; then
  if [[ -f .local/woocommerce.zip ]]; then wp plugin install /local/woocommerce.zip; else wp plugin install woocommerce; fi
fi
wp plugin activate woocommerce
wp theme activate precision-athlete
wp rewrite structure '/%postname%/' --hard
wp eval-file /work/seed.php
wp eval-file /work/checkout-review.php
echo "Local storefront: $url"
