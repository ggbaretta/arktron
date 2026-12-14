<?php

namespace App\Providers;

use App\Application\Purchase\Contracts\CustomerRepository;
use App\Application\Purchase\Contracts\ProductRepository;
use App\Application\Purchase\Contracts\PurchaseRepository;
use App\Infrastructure\Persistence\EloquentCustomerRepository;
use App\Infrastructure\Persistence\EloquentProductRepository;
use App\Infrastructure\Persistence\EloquentPurchaseRepository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CustomerRepository::class => EloquentCustomerRepository::class,
        ProductRepository::class => EloquentProductRepository::class,
        PurchaseRepository::class => EloquentPurchaseRepository::class,
    ];

    public function register(): void
    {
        $this->app->bind(ConnectionInterface::class, fn ($app) => $app['db']->connection());
    }

    public function boot(): void
    {
        //
    }
}
