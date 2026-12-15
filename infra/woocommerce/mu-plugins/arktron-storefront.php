<?php
/**
 * Plugin Name: Arktron storefront look
 * Description: Presentation only: banner, layout and colors of the demo store, on top of the Storefront theme.
 */

defined('ABSPATH') || exit;

add_action('init', function (): void {
    if (get_template() !== 'storefront') {
        return;
    }

    remove_action('storefront_sidebar', 'storefront_get_sidebar', 10);
    remove_action('storefront_footer', 'storefront_credit', 20);
    remove_action('storefront_footer', 'storefront_handheld_footer_bar', 999);
    add_action('storefront_footer', 'arktron_store_footer', 20);
    add_action('storefront_before_content', 'arktron_store_hero', 5);

    // The result count and sorting appear above and below the grid; one set is enough for a small catalog.
    remove_action('woocommerce_after_shop_loop', 'woocommerce_catalog_ordering', 10);
    remove_action('woocommerce_after_shop_loop', 'woocommerce_result_count', 20);
}, 20);

add_filter('body_class', fn (array $classes): array => array_merge(
    array_diff($classes, ['right-sidebar', 'left-sidebar']),
    ['storefront-full-width-content'],
));

add_filter('loop_shop_columns', fn (): int => 3, 99);

function arktron_store_hero(): void
{
    if (! is_shop() || is_search()) {
        return;
    }
    ?>
    <section class="arktron-hero">
        <div class="col-full">
            <div>
                <h1>Feitos para acompanhar o seu dia</h1>
                <p>Roupas, acessórios e utilidades da Arktron. Pague só na entrega.</p>
                <a class="button" href="#produtos">Ver produtos</a>
            </div>
            <div class="arktron-hero-images" aria-hidden="true">
                <?php foreach (wc_get_products(['limit' => 3, 'orderby' => 'ID', 'order' => 'ASC', 'status' => 'publish']) as $product) {
                    echo $product->get_image('woocommerce_thumbnail', ['alt' => '']);
                } ?>
            </div>
        </div>
    </section>
    <span id="produtos"></span>
    <?php
}

function arktron_store_footer(): void
{
    echo '<p class="arktron-footer">Loja de demonstração. Os pedidos não são reais.</p>';
}

add_action('wp_enqueue_scripts', function (): void {
    if (get_template() !== 'storefront') {
        return;
    }

    wp_register_style('arktron-store', false, ['storefront-style', 'storefront-woocommerce-style']);
    wp_enqueue_style('arktron-store');
    wp_add_inline_style('arktron-store', <<<'CSS'
        body, button, input, select, textarea { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        body, .site-header, .site-footer { background: #fff; }
        a:focus-visible, .button:focus-visible { outline: 2px solid #257de0; outline-offset: 2px; }

        .site-header { margin-bottom: 0 !important; padding-top: 1.4em; border-bottom: 1px solid #e2e8f0; }
        .site-header .site-branding { margin-bottom: 1em; }
        .site-branding .site-title a { color: #0f172a; font-weight: 800; letter-spacing: -.02em; }
        .site-branding .site-description { display: none; }
        .woocommerce-active .site-header .main-navigation { margin-bottom: 0; }
        .main-navigation ul li a, .site-header-cart .cart-contents { color: #334155; font-weight: 500; }
        .main-navigation ul li a:hover, .main-navigation ul li.current-menu-item > a { color: #1d63b8; }
        .home .storefront-breadcrumb, .home .woocommerce-products-header { display: none; }
        .site-content { padding-top: 0; }
        .home .site-content { padding-top: 2em; }

        .arktron-hero { background: #0f172a; color: #cbd5e1; padding: 4em 0; }
        .arktron-hero .col-full { display: flex; align-items: center; justify-content: space-between; gap: 3em; }
        .arktron-hero .col-full::before, .arktron-hero .col-full::after { display: none; }
        .arktron-hero-images { display: flex; flex: none; }
        .arktron-hero-images img { width: 170px; border: 5px solid #0f172a; border-radius: 22px; }
        .arktron-hero-images img + img { margin-left: -46px; }
        .arktron-hero-images img:nth-child(2) { position: relative; top: 26px; }
        .arktron-hero h1 { max-width: 13em; margin: 0 0 .35em; color: #fff; font-size: clamp(1.9em, 4.5vw, 3em); font-weight: 800; line-height: 1.12; letter-spacing: -.02em; }
        .arktron-hero p { margin: 0 0 1.6em; font-size: 1.1em; }

        .button, button.button, .button.alt, #place_order { border-radius: 8px; background: #1d63b8 !important; color: #fff !important; font-weight: 600; }
        .button:hover, button.button:hover, #place_order:hover { background: #174f93 !important; }

        ul.products { display: grid; grid-template-columns: repeat(3, 1fr); gap: 28px; }
        ul.products::before, ul.products::after { display: none !important; }
        ul.products li.product.product { display: flex; flex-direction: column; float: none; width: auto !important; margin: 0 !important; padding: 0 0 1.3em; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 14px; text-align: left; transition: box-shadow .15s; }
        ul.products li.product:hover { box-shadow: 0 10px 28px rgb(15 23 42 / .1); }
        ul.products li.product.product img { width: 100%; margin: 0 0 1em; border-radius: 0; }
        ul.products li.product.product .woocommerce-loop-product__title { padding: 0 1.2rem; color: #0f172a; font-size: 1.05em; font-weight: 600; }
        ul.products li.product.product .price { padding: 0 1.2rem; color: #0f172a; font-size: 1.2em; font-weight: 700; }
        ul.products li.product.product > .button, ul.products li.product.product > .added_to_cart { margin: auto 1.2rem 0; text-align: center; }
        ul.products li.product.product > .added_to_cart { margin-top: .8em; }

        .single-product .site-content { padding-top: 0; }
        .single-product .woocommerce-product-gallery__image img { border-radius: 14px; }
        .single-product .product_title { font-size: 2em; font-weight: 700; color: #0f172a; }
        .single-product .summary .price { color: #0f172a; font-weight: 700; }
        .page .entry-header, .woocommerce-products-header { padding: 0 0 1.5em !important; text-align: left !important; }
        .page .entry-header h1, .woocommerce-products-header h1 { color: #0f172a; font-size: 2em; font-weight: 700; }
        .site-footer { padding: 2em 0; border-top: 1px solid #e2e8f0; }
        .arktron-footer { margin: 0; color: #64748b; font-size: .9em; }

        @media (max-width: 900px) { ul.products { grid-template-columns: repeat(2, 1fr); gap: 16px; } .arktron-hero { padding: 2.6em 0; } .arktron-hero-images { display: none; } }
        @media (max-width: 480px) { ul.products { grid-template-columns: 1fr; } }
    CSS);
}, 100);
