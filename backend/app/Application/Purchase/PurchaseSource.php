<?php

declare(strict_types=1);

namespace App\Application\Purchase;

enum PurchaseSource: string
{
    case Api = 'api';
    case WooCommerce = 'woocommerce';
}
