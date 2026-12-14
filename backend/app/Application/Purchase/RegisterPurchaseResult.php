<?php

declare(strict_types=1);

namespace App\Application\Purchase;

enum RegisterPurchaseResult
{
    case Created;
    case Duplicate;
}
