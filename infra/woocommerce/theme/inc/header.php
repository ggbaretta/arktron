<?php

defined('ABSPATH') || exit;

// One-line header: logo, menu, search, account and cart.
add_action('init', function (): void {
    remove_action('storefront_header', 'storefront_secondary_navigation', 30);
    remove_action('storefront_header', 'storefront_product_search', 40);
    remove_action('storefront_header', 'storefront_header_container_close', 41);
    remove_action('storefront_header', 'storefront_primary_navigation_wrapper', 42);
    remove_action('storefront_header', 'storefront_primary_navigation_wrapper_close', 68);
    add_action('storefront_header', 'storefront_product_search', 55);
    add_action('storefront_header', 'arktron_account_link', 58);
    add_action('storefront_header', 'storefront_header_container_close', 69);
});

add_action('storefront_before_header', function (): void {
    ?>
    <div class="ak-notice">Pagamento na entrega: <strong>você só paga quando o pedido chegar</strong></div>
    <?php
});

function arktron_account_link(): void
{
    ?>
    <div class="ak-account">
        <a class="ak-account__link" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" aria-label="Minha conta">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
        </a>
    </div>
    <?php
}

function arktron_wordmark(): string
{
    return '<span class="ak-wordmark">arktron<em>loja</em></span>';
}

// The two functions below replace Storefront's own (the parent theme declares them only if missing).

function storefront_site_title_or_logo($echo = true)
{
    $html = sprintf(
        '<a class="ak-logo" href="%s" rel="home" aria-label="%s"><img src="%s" alt="" width="42" height="42">%s</a>',
        esc_url(home_url('/')),
        esc_attr(get_bloginfo('name')),
        esc_url(arktron_mark_url()),
        arktron_wordmark(),
    );

    if (! $echo) {
        return $html;
    }
    echo $html;
}

function storefront_cart_link()
{
    if (! WC()->cart) {
        return;
    }
    $count = WC()->cart->get_cart_contents_count();
    ?>
    <a class="cart-contents ak-cart" href="<?php echo esc_url(wc_get_cart_url()); ?>">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 8h14l-1.5 12h-11z"/><path d="M9 8a3 3 0 0 1 6 0"/></svg>
        <span class="ak-cart__count<?php echo $count ? '' : ' ak-cart__count--empty'; ?>" aria-hidden="true"><?php echo esc_html($count); ?></span>
        <span class="screen-reader-text"><?php echo esc_html(sprintf($count === 1 ? 'Carrinho, %d item' : 'Carrinho, %d itens', $count)); ?></span>
    </a>
    <?php
}
