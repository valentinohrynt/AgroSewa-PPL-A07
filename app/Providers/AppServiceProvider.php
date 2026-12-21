<?php

namespace App\Providers;

use App\Models\EquipmentRequest;
use App\Models\Product;
use App\Models\RentTransaction;
use App\Policies\EquipmentRequestPolicy;
use App\Policies\ProductPolicy;
use App\Policies\RentTransactionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(RentTransaction::class, RentTransactionPolicy::class);
        Gate::policy(EquipmentRequest::class, EquipmentRequestPolicy::class);
    }
}
