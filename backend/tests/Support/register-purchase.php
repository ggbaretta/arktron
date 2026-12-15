<?php

/*
 * Runs RegisterPurchaseHandler once in its own process (and database connection).
 * Reads the payload as JSON from stdin and prints the result name. Used by the concurrency tests.
 */

use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\PurchaseSource;
use App\Application\Purchase\RegisterPurchaseHandler;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$payload = json_decode((string) stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);

echo $app->make(RegisterPurchaseHandler::class)
    ->handle(PurchaseData::fromArray($payload, PurchaseSource::Api))
    ->name;
