<?php

defined('ABSPATH') || exit;

add_filter('loop_shop_columns', fn (): int => 4, 99);

add_filter('storefront_related_products_args', fn (array $args): array => ['posts_per_page' => 4, 'columns' => 4] + $args);

// The result count and sorting appear above and below the grid; one set is enough for a small catalog.
add_action('init', function (): void {
    remove_action('woocommerce_after_shop_loop', 'woocommerce_catalog_ordering', 10);
    remove_action('woocommerce_after_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_after_single_product_summary', 'storefront_single_product_pagination', 30);
}, 20);

add_action('woocommerce_shop_loop_item_title', function (): void {
    $terms = get_the_terms(get_the_ID(), 'product_cat');
    if ($terms && ! is_wp_error($terms)) {
        printf('<span class="ak-category"><span>%s</span></span>', esc_html($terms[0]->name));
    }
}, 5);
