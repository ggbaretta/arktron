#!/usr/bin/env sh
# Provisions the WooCommerce demo store. Idempotent: safe to run more than once.
# Runs inside the wordpress:cli container (see `make woo-setup`).
set -eu

URL="${WORDPRESS_URL:-http://localhost:8081}"
ADMIN_USER="${WP_ADMIN_USER:-admin}"
ADMIN_PASSWORD="${WP_ADMIN_PASSWORD:-admin}"
DELIVERY_URL="${WOOCOMMERCE_DELIVERY_URL:-http://nginx/api/v1/integrations/woocommerce/webhook}"
SECRET="${WOOCOMMERCE_WEBHOOK_SECRET:?WOOCOMMERCE_WEBHOOK_SECRET is required}"
WP_BIN="$(command -v wp)"
wp() { php -d memory_limit=1G "$WP_BIN" "$@"; }
wc() { wp wc "$@" --user="$ADMIN_USER"; }

echo "==> Waiting for the database"
until wp db check >/dev/null 2>&1; do sleep 2; done

if ! wp core is-installed 2>/dev/null; then
  echo "==> Installing WordPress"
  wp core install --url="$URL" --title="Loja Demo Arktron" --admin_user="$ADMIN_USER" \
    --admin_password="$ADMIN_PASSWORD" --admin_email=admin@example.com --skip-email
  wp rewrite structure '/%postname%/' --hard >/dev/null
fi

if ! wp plugin is-active woocommerce 2>/dev/null; then
  echo "==> Installing WooCommerce"
  wp plugin install woocommerce --activate
fi

echo "==> Translating to pt_BR"
# Cosmetic only: a failed download (e.g. wordpress.org unavailable) must not stop the setup.
if wp language core install pt_BR >/dev/null; then
  wp site switch-language pt_BR >/dev/null || true
fi
wp language plugin install woocommerce pt_BR >/dev/null || true
wp language theme install --all pt_BR >/dev/null || true

# WooCommerce creates its pages in English. Only default titles are replaced; slugs stay the same.
# page_template: WooCommerce sets one on the shop page that the theme may not know, and WordPress then rejects the update.
rename_page() {
  id="$(wp option get "woocommerce_$1_page_id" 2>/dev/null || true)"
  if [ -n "$id" ] && [ "$(wp post get "$id" --field=post_title 2>/dev/null)" = "$2" ]; then
    wp post update "$id" --post_title="$3" --page_template=default >/dev/null
  fi
}
rename_page shop "Shop" "Loja"
rename_page cart "Cart" "Carrinho"
rename_page checkout "Checkout" "Finalizar compra"
rename_page myaccount "My account" "Minha conta"

# Hide the English sample content of a fresh WordPress install.
for slug in sample-page hello-world; do
  id="$(wp post list --post_type=page,post --post_status=publish --name="$slug" --field=ID)"
  [ -z "$id" ] || wp post update "$id" --post_status=draft >/dev/null
done

echo "==> Configuring the store"
wp option update woocommerce_currency BRL >/dev/null
wp option update woocommerce_default_country 'BR:SP' >/dev/null
wp option update woocommerce_price_decimal_sep ',' >/dev/null
wp option update woocommerce_price_thousand_sep '.' >/dev/null
wp option update woocommerce_coming_soon no >/dev/null
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json >/dev/null
wp option update woocommerce_cod_settings '{"enabled":"yes","title":"Pagamento na entrega","description":"Pague na entrega.","instructions":"","enable_for_methods":[],"enable_for_virtual":"yes"}' --format=json >/dev/null
# Classic shortcode checkout, so the CPF field from the mu-plugin is shown.
wp post update "$(wp option get woocommerce_checkout_page_id)" --post_content='[woocommerce_checkout]' >/dev/null
wp post update "$(wp option get woocommerce_cart_page_id)" --post_content='[woocommerce_cart]' >/dev/null

# Open the store on the product list instead of an empty blog.
wp option update show_on_front page >/dev/null
wp option update page_on_front "$(wp option get woocommerce_shop_page_id)" >/dev/null

echo "==> Products"
if [ "$(wc product list --format=count)" = "0" ]; then
  for p in "Camiseta Arktron|79.90" "Caneca Térmica|49.90" "Boné Bordado|59.90" "Mochila Executiva|249.00" "Garrafa Inox|89.50"; do
    wc product create --name="${p%%|*}" --regular_price="${p##*|}" --status=publish >/dev/null
  done
fi

echo "==> Webhooks"
for topic in order.created order.updated; do
  if ! wc webhook list --fields=topic --format=csv | grep -qx "$topic"; then
    wc webhook create --name="Arktron $topic" --topic="$topic" --delivery_url="$DELIVERY_URL" \
      --secret="$SECRET" --status=active >/dev/null
  fi
done

echo "==> Waiting for the Arktron API (webhooks are delivered synchronously)"
HEALTH_URL="${ARKTRON_HEALTH_URL:-http://nginx/api/health}"
tries=0
until php -r 'exit(@file_get_contents($argv[1]) === false ? 1 : 0);' "$HEALTH_URL"; do
  tries=$((tries + 1)); [ "$tries" -ge 60 ] && { echo "API not reachable at $HEALTH_URL"; exit 1; }
  sleep 2
done

echo "==> Demo orders"
if [ "$(wc shop_order list --format=count)" = "0" ]; then
  ids=$(wc product list --field=id --orderby=id --order=asc)
  set -- $ids
  wc shop_order create --status=processing --payment_method=cod --customer_note="Produto enviado para o cliente por SEDEX" \
    --billing='{"first_name":"Maria","last_name":"Silva","email":"maria@example.com","country":"BR"}' \
    --meta_data='[{"key":"billing_cpf","value":"529.982.247-25"}]' \
    --line_items="[{\"product_id\":$1,\"quantity\":2},{\"product_id\":$2,\"quantity\":1}]" >/dev/null
  wc shop_order create --status=completed --payment_method=cod \
    --billing='{"first_name":"João","last_name":"Souza","email":"joao@example.com","country":"BR"}' \
    --meta_data='[{"key":"billing_cpf","value":"111.444.777-35"}]' \
    --line_items="[{\"product_id\":$4,\"quantity\":1}]" >/dev/null
  wc shop_order create --status=pending --payment_method=cod \
    --billing='{"first_name":"Ana","last_name":"Lima","email":"ana@example.com","country":"BR"}' \
    --meta_data='[{"key":"billing_cpf","value":"390.533.447-05"}]' \
    --line_items="[{\"product_id\":$3,\"quantity\":3}]" >/dev/null
fi

echo "==> Done. Store: $URL  Admin: $URL/wp-admin ($ADMIN_USER / $ADMIN_PASSWORD)"
