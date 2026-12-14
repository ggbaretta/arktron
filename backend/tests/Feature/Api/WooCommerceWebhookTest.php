<?php

use App\Infrastructure\Persistence\Eloquent\Purchase;

function deliverWebhook(string $body, ?string $topic = 'order.created', ?string $secret = 'test-secret')
{
    $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
    if ($secret !== null) {
        $headers['HTTP_X_WC_WEBHOOK_SIGNATURE'] = base64_encode(hash_hmac('sha256', $body, $secret, true));
    }
    if ($topic !== null) {
        $headers['HTTP_X_WC_WEBHOOK_TOPIC'] = $topic;
    }

    return test()->call('POST', '/api/v1/integrations/woocommerce/webhook', [], [], [], $headers, $body);
}

function orderBody(array $overrides = []): string
{
    $order = json_decode(file_get_contents(__DIR__.'/../../Fixtures/woocommerce-order.json'), true);

    return json_encode(array_replace($order, $overrides));
}

it('rejects invalid signature', function () {
    deliverWebhook(orderBody(), secret: 'wrong-secret')->assertUnauthorized();
    deliverWebhook(orderBody(), secret: null)->assertUnauthorized();
    expect(Purchase::count())->toBe(0);
});

it('answers ping', function () {
    deliverWebhook('webhook_id=1', topic: null)->assertOk()->assertExactJson(['status' => 'pong']);
});

it('answers unsigned ping sent when the webhook is saved', function () {
    deliverWebhook('webhook_id=7', topic: null, secret: null)->assertOk()->assertExactJson(['status' => 'pong']);
});

it('does not treat unsigned order payloads as ping', function () {
    deliverWebhook(orderBody(), topic: null, secret: null)->assertUnauthorized();
});

it('queues paid order', function () {
    deliverWebhook(orderBody())->assertAccepted()->assertExactJson(['status' => 'queued', 'reference' => 'WC-123']);

    expect(Purchase::sole()->source)->toBe('woocommerce');
});

it('ignores unpaid order', function () {
    deliverWebhook(orderBody(['status' => 'pending']))->assertOk()->assertExactJson(['status' => 'ignored']);
    expect(Purchase::count())->toBe(0);
});

it('rejects order without cpf', function () {
    deliverWebhook(orderBody(['meta_data' => []]))->assertOk()->assertExactJson(['status' => 'rejected']);
    expect(Purchase::count())->toBe(0);
});

it('ignores topics other than orders', function () {
    deliverWebhook(orderBody(), topic: 'product.created')->assertOk()->assertExactJson(['status' => 'ignored']);
    expect(Purchase::count())->toBe(0);
});

it('does not duplicate on order.updated', function () {
    deliverWebhook(orderBody(['status' => 'processing']), topic: 'order.created')->assertAccepted();
    deliverWebhook(orderBody(['status' => 'completed']), topic: 'order.updated')->assertAccepted();

    expect(Purchase::count())->toBe(1);
});

it('rejects malformed json with valid signature', function () {
    deliverWebhook('{not json')->assertStatus(400);
});
