<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Purchase\InvalidPurchase;
use App\Infrastructure\Queue\ProcessPurchaseJob;
use App\Infrastructure\WooCommerce\WebhookSignature;
use App\Infrastructure\WooCommerce\WooCommerceOrderMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives WooCommerce order webhooks. Business rejections answer 200 on purpose: WooCommerce disables
 * a webhook after repeated non-2xx responses, and retrying would not fix an order without CPF.
 */
final class WooCommerceWebhookController
{
    private const ORDER_TOPICS = ['order.created', 'order.updated'];

    public function __invoke(Request $request, WooCommerceOrderMapper $mapper): JsonResponse
    {
        $body = $request->getContent();
        $topic = $request->header('X-WC-Webhook-Topic');

        // WooCommerce sends an unsigned, form-encoded "webhook_id=N" ping when the webhook is saved.
        // It carries no data, so answering it without a signature is safe.
        if ($topic === null && preg_match('/^webhook_id=\d+$/', $body) === 1) {
            return response()->json(['status' => 'pong']);
        }

        if (! WebhookSignature::isValid($body, $request->header('X-WC-Webhook-Signature'), (string) config('services.woocommerce.webhook_secret'))) {
            return response()->json(['message' => 'Invalid signature.'], Response::HTTP_UNAUTHORIZED);
        }

        if (! in_array($topic, self::ORDER_TOPICS, true)) {
            // Signed deliveries of other topics (or without topic) carry nothing we use.
            return response()->json(['status' => 'ignored']);
        }

        $order = json_decode($body, true);
        if (! is_array($order)) {
            return response()->json(['message' => 'Malformed JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        $context = ['order_id' => $order['id'] ?? null, 'topic' => $topic, 'status' => $order['status'] ?? null];

        try {
            $purchase = $mapper->map($order);
        } catch (InvalidPurchase $e) {
            Log::warning('woocommerce order rejected', $context + ['reason' => $e->getMessage()]);

            return response()->json(['status' => 'rejected']);
        }

        if ($purchase === null) {
            return response()->json(['status' => 'ignored']);
        }

        ProcessPurchaseJob::dispatch($purchase);
        Log::info('woocommerce order queued', $context + ['reference' => $purchase->reference]);

        return response()->json(['status' => 'queued', 'reference' => $purchase->reference], Response::HTTP_ACCEPTED);
    }
}
