<?php

namespace Modules\Finanzas\Providers;

use App\Policies\DuenoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\FixedExpense;
use Modules\Finanzas\Entities\IncomeSource;
use Modules\Finanzas\Entities\Security;
use Modules\Finanzas\Entities\StockTrade;
use Modules\Finanzas\Entities\TermDeposit;
use Modules\Finanzas\Entities\Transaction;

class FinanzasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Finanzas', 'resources/views'), 'finanzas');

        foreach ([Account::class, Transaction::class, Category::class, TermDeposit::class, Security::class, StockTrade::class, IncomeSource::class, FixedExpense::class] as $modelo) {
            Gate::policy($modelo, DuenoPolicy::class);
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
