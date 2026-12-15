<?php

defined('ABSPATH') || exit;

add_action('init', function (): void {
    remove_action('storefront_footer', 'storefront_footer_widgets', 10);
    remove_action('storefront_footer', 'storefront_credit', 20);
    add_action('storefront_footer', 'arktron_footer', 20);
});

function arktron_footer(): void
{
    $categories = [];
    foreach (arktron_categories() as $term) {
        $categories[$term->name] = get_term_link($term);
    }

    $columns = [
        'Loja' => [
            'Todos os produtos' => wc_get_page_permalink('shop'),
            'Para cada momento' => home_url('/#colecoes'),
            'Como comprar' => home_url('/#como-comprar'),
        ],
        'Categorias' => $categories,
        'Sua compra' => [
            'Carrinho' => wc_get_cart_url(),
            'Minha conta' => wc_get_page_permalink('myaccount'),
        ],
    ];
    ?>
    <div class="ak-footer">
        <div class="ak-footer__brand">
            <a class="ak-footer__logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo arktron_wordmark(); ?></a>
            <p>Roupas, acessórios e utilidades para acompanhar o seu dia.</p>
        </div>
        <?php foreach ($columns as $title => $links) { ?>
            <nav aria-label="<?php echo esc_attr($title); ?>">
                <h2><?php echo esc_html($title); ?></h2>
                <ul>
                    <?php foreach ($links as $text => $url) { ?>
                        <li><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($text); ?></a></li>
                    <?php } ?>
                </ul>
            </nav>
        <?php } ?>
    </div>
    <div class="ak-footer__base">
        <span>© <?php echo esc_html(wp_date('Y')); ?> Arktron Loja</span>
        <span>Loja de demonstração. Os pedidos não são reais.</span>
    </div>
    <?php
}
