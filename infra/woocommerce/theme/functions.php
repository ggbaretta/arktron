<?php

defined('ABSPATH') || exit;

require __DIR__.'/inc/header.php';
require __DIR__.'/inc/home.php';
require __DIR__.'/inc/products.php';
require __DIR__.'/inc/footer.php';

add_action('wp_enqueue_scripts', function (): void {
    wp_dequeue_style('storefront-fonts'); // Google Fonts; the theme serves its own.

    $style = wp_styles()->query('storefront-child-style');
    if ($style) {
        $style->ver = (string) filemtime(__DIR__.'/style.css');
    }
}, 31);

add_action('wp_head', function (): void {
    foreach (['figtree-latin-wght-normal', 'fraunces-latin-full-normal'] as $font) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>', esc_url(get_stylesheet_directory_uri()."/assets/fonts/$font.woff2"));
    }
    printf('<link rel="icon" href="%s" type="image/svg+xml">', esc_url(arktron_mark_url()));
}, 1);

// The store has no sidebar, whatever widgets WordPress adds to it by default.
add_action('init', function (): void {
    remove_action('storefront_sidebar', 'storefront_get_sidebar', 10);
});

add_filter('body_class', fn (array $classes): array => [
    ...array_diff($classes, ['right-sidebar', 'left-sidebar']),
    'storefront-full-width-content',
]);

function arktron_mark_url(): string
{
    return get_stylesheet_directory_uri().'/assets/mark.svg';
}

/** @return WP_Term[] */
function arktron_categories(): array
{
    $terms = get_terms([
        'taxonomy' => 'product_cat',
        'hide_empty' => true,
        'exclude' => [(int) get_option('default_product_cat')],
    ]);

    return is_wp_error($terms) ? [] : $terms;
}

function arktron_product(string $slug): ?WC_Product
{
    $post = get_page_by_path($slug, OBJECT, 'product');

    return $post ? (wc_get_product($post) ?: null) : null;
}
