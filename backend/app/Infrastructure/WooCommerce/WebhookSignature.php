<?php

declare(strict_types=1);

namespace App\Infrastructure\WooCommerce;

/** WooCommerce signs each delivery with base64(HMAC-SHA256(raw body, webhook secret)). */
final class WebhookSignature
{
    public static function isValid(string $rawBody, ?string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $rawBody, $secret, true));

        return hash_equals($expected, $signature);
    }
}
