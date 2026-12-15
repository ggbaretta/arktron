<?php

defined('ABSPATH') || exit;

// Replaces the sections of Storefront's homepage template.
add_action('init', function (): void {
    remove_all_actions('homepage');

    foreach (['hero', 'perks', 'categories', 'latest', 'collections', 'steps', 'cta'] as $i => $section) {
        add_action('homepage', "arktron_home_$section", ($i + 1) * 10);
    }
});

function arktron_section_head(string $label, string $title, string $url = '', string $link = ''): void
{
    ?>
    <div class="ak-section__head">
        <div>
            <span class="ak-label"><?php echo esc_html($label); ?></span>
            <h2 class="ak-section__title"><?php echo esc_html($title); ?></h2>
        </div>
        <?php if ($url) { ?>
            <a class="ak-link" href="<?php echo esc_url($url); ?>"><?php echo esc_html($link); ?></a>
        <?php } ?>
    </div>
    <?php
}

function arktron_home_hero(): void
{
    ?>
    <section class="ak-hero">
        <div class="col-full ak-hero__grid">
            <div>
                <span class="ak-badge"><i aria-hidden="true"></i>Pague só na entrega</span>
                <h1>Feito para acompanhar o seu dia</h1>
                <p>Da mochila que vai ao trabalho à caneca do café no fim da tarde: peças simples, para usar todo dia.</p>
                <div class="ak-buttons">
                    <a class="ak-button" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Conhecer os produtos <span aria-hidden="true">→</span></a>
                    <a class="ak-button ak-button--light" href="#como-comprar">Como comprar</a>
                </div>
            </div>
            <div class="ak-mosaic" aria-hidden="true">
                <?php foreach (['mochila-executiva', 'caneca-termica', 'caderno-pautado'] as $slug) {
                    echo wp_get_attachment_image((int) arktron_product($slug)?->get_image_id(), 'woocommerce_single', false, ['alt' => '', 'loading' => 'eager']);
                } ?>
                <svg class="ak-mosaic__stamp" viewBox="0 0 120 120">
                    <circle cx="60" cy="60" r="60" fill="#E3A024"/>
                    <path id="ak-stamp" d="M60 60m-43 0a43 43 0 1 1 86 0a43 43 0 1 1-86 0" fill="none"/>
                    <text fill="#0E3A47" font-size="12.5" font-weight="700"><textPath href="#ak-stamp" textLength="264">PAGUE NA ENTREGA • PAGUE NA ENTREGA •</textPath></text>
                    <path d="M45 76 60 45l15 31M52.5 66h15" fill="none" stroke="#0E3A47" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>
    </section>
    <?php
}

function arktron_home_perks(): void
{
    $perks = [
        'Pagamento na entrega' => 'Sem cartão, sem boleto',
        'Compra sem cadastro' => 'Só os dados do pedido',
        'CPF conferido na hora' => 'Erro avisado antes do envio',
        'Pedido registrado' => 'Assim que você finaliza',
    ];
    $n = 0;
    ?>
    <div class="ak-perks">
        <ul class="col-full">
            <?php foreach ($perks as $title => $text) { ?>
                <li><span class="ak-perks__n" aria-hidden="true"><?php echo ++$n; ?></span><span><strong><?php echo esc_html($title); ?></strong><?php echo esc_html($text); ?></span></li>
            <?php } ?>
        </ul>
    </div>
    <?php
}

function arktron_home_categories(): void
{
    ?>
    <section class="ak-section">
        <div class="col-full">
            <?php arktron_section_head('Categorias', 'O que você procura', wc_get_page_permalink('shop'), 'Ver a loja'); ?>
            <ul class="ak-categories">
                <?php foreach (arktron_categories() as $term) {
                    $product = wc_get_products(['limit' => 1, 'status' => 'publish', 'category' => [$term->slug], 'orderby' => 'ID', 'order' => 'ASC'])[0] ?? null;
                    ?>
                    <li>
                        <a href="<?php echo esc_url(get_term_link($term)); ?>">
                            <span class="ak-categories__photo"><?php echo wp_get_attachment_image((int) $product?->get_image_id(), 'woocommerce_single', false, ['alt' => '']); ?></span>
                            <span class="ak-categories__name"><?php echo esc_html($term->name); ?></span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </section>
    <?php
}

function arktron_home_latest(): void
{
    ?>
    <section class="ak-section ak-section--tight">
        <div class="col-full">
            <?php arktron_section_head('Na loja', 'Novidades', wc_get_page_permalink('shop'), 'Ver todos'); ?>
            <?php echo do_shortcode('[products limit="8" columns="4" orderby="id" order="DESC"]'); ?>
        </div>
    </section>
    <?php
}

function arktron_home_collections(): void
{
    $collections = [
        ['relogio-de-pulso', 'Para o trabalho', 'Mochila e relógio', 'Espaço para o notebook nas costas e a hora certa no pulso.', 'acessorios'],
        ['garrafa-inox', 'Para a estrada', 'Garrafa e caneca', 'Café quente no caminho, sem depender da próxima parada.', 'copos-e-garrafas'],
        ['bone-bordado', 'Para o fim de semana', 'Boné e camiseta', 'Roupa leve para sair de casa sem pensar muito.', 'vestuario'],
    ];
    ?>
    <section class="ak-section ak-collections" id="colecoes">
        <div class="col-full">
            <?php arktron_section_head('Seleções', 'Para cada momento'); ?>
            <ul class="ak-collections__grid">
                <?php foreach ($collections as [$slug, $title, $sub, $text, $category]) {
                    $link = get_term_link($category, 'product_cat');
                    if (is_wp_error($link)) {
                        continue;
                    }
                    ?>
                    <li class="ak-collection">
                        <span class="ak-collection__cover"><?php echo wp_get_attachment_image((int) arktron_product($slug)?->get_image_id(), 'woocommerce_single', false, ['alt' => '']); ?></span>
                        <div class="ak-collection__body">
                            <h3><?php echo esc_html($title); ?></h3>
                            <span class="ak-collection__sub"><?php echo esc_html($sub); ?></span>
                            <p><?php echo esc_html($text); ?></p>
                            <a class="ak-link" href="<?php echo esc_url($link); ?>">Ver produtos<span class="screen-reader-text">: <?php echo esc_html($title); ?></span></a>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </section>
    <?php
}

function arktron_home_steps(): void
{
    $steps = [
        'Você escolhe' => 'Coloque os produtos no carrinho. Não é preciso criar conta.',
        'Informa seus dados' => 'Nome, endereço e CPF. Se o CPF estiver errado, avisamos na hora.',
        'Recebe e paga' => 'O pagamento é feito na entrega, quando o pedido chega até você.',
    ];
    ?>
    <section class="ak-section" id="como-comprar">
        <div class="col-full">
            <?php arktron_section_head('Como comprar', 'Do carrinho à sua porta'); ?>
            <ol class="ak-steps">
                <?php foreach ($steps as $title => $text) { ?>
                    <li><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($text); ?></p></li>
                <?php } ?>
            </ol>
        </div>
    </section>
    <?php
}

function arktron_home_cta(): void
{
    ?>
    <div class="col-full">
        <div class="ak-cta">
            <div>
                <h2>Pronto para escolher?</h2>
                <p>Veja todos os produtos da loja e finalize em poucos minutos.</p>
            </div>
            <a class="ak-button ak-button--amber" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Ir para a loja <span aria-hidden="true">→</span></a>
            <svg class="ak-cta__mark" viewBox="0 0 64 64" aria-hidden="true"><path d="M8 58 32 8l24 50M20 42h24" fill="none" stroke="#E3A024" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
    </div>
    <?php
}
