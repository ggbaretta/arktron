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
  # The setup wizard redirect would end the next admin command silently, with exit code 0.
  wp transient delete _wc_activation_redirect >/dev/null 2>&1 || true
fi

echo "==> Theme"
# arktron-store (infra/woocommerce/theme, mounted by Docker Compose) is a child theme of Storefront.
wp theme is-installed storefront 2>/dev/null || wp theme install storefront
wp theme is-active arktron-store 2>/dev/null || wp theme activate arktron-store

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
wp option update woocommerce_enable_reviews no >/dev/null
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json >/dev/null
wp option update woocommerce_cod_settings '{"enabled":"yes","title":"Pagamento na entrega","description":"Pague na entrega.","instructions":"","enable_for_methods":[],"enable_for_virtual":"yes"}' --format=json >/dev/null
wp option update woocommerce_checkout_privacy_policy_text 'Seus dados são usados apenas para processar este pedido.' >/dev/null
# Classic shortcode checkout, so the CPF field from the mu-plugin is shown.
wp post update "$(wp option get woocommerce_checkout_page_id)" --post_content='[woocommerce_checkout]' >/dev/null
wp post update "$(wp option get woocommerce_cart_page_id)" --post_content='[woocommerce_cart]' >/dev/null

# Home page: Storefront's homepage template, filled in by the arktron-store theme.
home_id="$(wp post list --post_type=page --name=inicio --field=ID)"
if [ -z "$home_id" ]; then
  home_id="$(wp post create --post_type=page --post_title="Início" --post_name=inicio --post_status=publish --porcelain)"
fi
wp post meta update "$home_id" _wp_page_template template-homepage.php >/dev/null
wp option update show_on_front page >/dev/null
wp option update page_on_front "$home_id" >/dev/null

echo "==> Products"
category() { # slug, name
  wp term list product_cat --slug="$1" --field=term_id | grep -q . || wp term create product_cat "$2" --slug="$1" >/dev/null
}
category vestuario "Vestuário"
category acessorios "Acessórios"
category copos-e-garrafas "Copos e garrafas"
category papelaria "Papelaria"

# Creates what is missing, so it also completes a store provisioned by an older version of this script.
product() { # slug (also the image name), category, price, name, description
  id="$(wp post list --post_type=product --name="$1" --field=ID)"
  if [ -z "$id" ]; then
    id="$(wc product create --name="$4" --slug="$1" --regular_price="$3" --status=publish --porcelain)"
  fi
  photo="$(wp post meta get "$id" _thumbnail_id 2>/dev/null || true)"
  if [ -z "$photo" ] || ! wp post meta get "$photo" _wp_attached_file 2>/dev/null | grep -q "$1.*\.jpg$"; then
    wc product update "$id" --short_description="$5" >/dev/null
    wp post term set "$id" product_cat "$2" --by=slug >/dev/null
    wp media import "/arktron-images/$1.jpg" --post_id="$id" --title="$4" --alt="$4" --featured_image >/dev/null
  fi
}
product camiseta-arktron vestuario 79.90 "Camiseta Arktron" "Camiseta básica de algodão, gola redonda, em várias cores."
product caneca-termica copos-e-garrafas 49.90 "Caneca Térmica" "Caneca preta de metal, para o café em casa ou no acampamento."
product bone-bordado vestuario 59.90 "Boné Bordado" "Boné preto de aba curva com ajuste atrás."
product mochila-executiva acessorios 249.00 "Mochila Executiva" "Mochila de lona com fechos em couro, espaço para notebook e bolso frontal."
product garrafa-inox copos-e-garrafas 89.50 "Garrafa Inox" "Garrafa de aço inox que mantém a bebida quente."
product caderno-pautado papelaria 39.90 "Caderno Pautado" "Caderno de capa dura com elástico e marcador de página."
product oculos-de-sol acessorios 129.00 "Óculos de Sol" "Óculos de armação preta e lentes escuras."
product relogio-de-pulso acessorios 199.00 "Relógio de Pulso" "Relógio de ponteiros com mostrador escuro e pulseira de couro."

# The menu of older versions of this script.
! wp menu list --fields=slug --format=csv | grep -qx loja || wp menu delete loja >/dev/null
if ! wp menu list --fields=slug --format=csv | grep -qx principal; then
  wp menu create Principal >/dev/null
  wp menu item add-post principal "$home_id" --title="Início" >/dev/null
  shop_item="$(wp menu item add-post principal "$(wp option get woocommerce_shop_page_id)" --title="Loja" --porcelain)"
  for slug in vestuario acessorios copos-e-garrafas papelaria; do
    wp menu item add-term principal product_cat "$(wp term list product_cat --slug="$slug" --field=term_id)" --parent-id="$shop_item" >/dev/null
  done
  wp menu item add-custom principal "Para cada momento" "$URL/#colecoes" >/dev/null
  wp menu item add-custom principal "Como comprar" "$URL/#como-comprar" >/dev/null
fi
wp menu location assign principal primary >/dev/null
wp menu location assign principal handheld >/dev/null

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
