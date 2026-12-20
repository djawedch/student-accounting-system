<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $isNonProduction = ! $this->app->isProduction();

        Model::preventSilentlyDiscardingAttributes($isNonProduction);
        Model::preventAccessingMissingAttributes($isNonProduction);
    }
}