<?php

declare(strict_types=1);

namespace App\Domain\Purchase;

use DomainException;

/** A purchase that violates a business rule and must never be retried. */
final class InvalidPurchase extends DomainException {}
