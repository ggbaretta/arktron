<?php
/**
 * Plugin Name: Arktron integration helpers
 * Description: Adds a CPF field to the checkout and allows webhook delivery to the Arktron service inside the Docker network.
 */

defined('ABSPATH') || exit;

const ARKTRON_CPF_META = 'billing_cpf'; // no leading underscore: protected meta is hidden from the REST/webhook payload

/** CPF field on the classic checkout. */
add_filter('woocommerce_billing_fields', function (array $fields): array {
    $fields['billing_cpf'] = [
        'label' => 'CPF',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 25,
        'placeholder' => '000.000.000-00',
    ];

    return $fields;
});

add_action('woocommerce_after_checkout_validation', function (array $data, WP_Error $errors): void {
    $digits = preg_replace('/\D/', '', (string) ($data['billing_cpf'] ?? ''));
    if (! arktron_cpf_is_valid($digits)) {
        $errors->add('billing_cpf', 'Informe um CPF válido.');
    }
}, 10, 2);

add_action('woocommerce_checkout_create_order', function (WC_Order $order, array $data): void {
    if (! empty($data['billing_cpf'])) {
        $order->update_meta_data(ARKTRON_CPF_META, sanitize_text_field($data['billing_cpf']));
    }
}, 10, 2);

/** Show the CPF in the admin order screen. */
add_action('woocommerce_admin_order_data_after_billing_address', function (WC_Order $order): void {
    $cpf = $order->get_meta(ARKTRON_CPF_META);
    if ($cpf) {
        echo '<p><strong>CPF:</strong> '.esc_html($cpf).'</p>';
    }
});

/** WordPress refuses to send HTTP requests to private hosts; the service runs inside the Docker network. */
add_filter('http_request_host_is_external', function (bool $external, string $host): bool {
    $allowed = array_filter(array_map('trim', explode(',', (string) getenv('ARKTRON_WEBHOOK_HOSTS') ?: 'nginx')));

    return $external || in_array($host, $allowed, true);
}, 10, 2);

/** Deliver webhooks immediately instead of through WP-Cron/Action Scheduler (no real traffic in a dev store). */
add_filter('woocommerce_webhook_deliver_async', '__return_false');

/** Demo store has no mail server: skip e-mails instead of failing on sendmail. */
add_filter('pre_wp_mail', '__return_false');

function arktron_cpf_is_valid(string $digits): bool
{
    if (! preg_match('/^\d{11}$/', $digits) || preg_match('/^(\d)\1{10}$/', $digits)) {
        return false;
    }
    foreach ([9, 10] as $position) {
        $sum = 0;
        for ($i = 0; $i < $position; $i++) {
            $sum += (int) $digits[$i] * ($position + 1 - $i);
        }
        if ((($sum * 10) % 11) % 10 !== (int) $digits[$position]) {
            return false;
        }
    }

    return true;
}
