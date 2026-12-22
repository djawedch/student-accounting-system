<?php

namespace App\Providers;

use App\Models\Department;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Scholarship;
use App\Models\ScholarshipAward;
use App\Models\University;
use App\Models\User;
use App\Observers\AuditObserver;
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

        Model::preventLazyLoading($isNonProduction);
        Model::preventSilentlyDiscardingAttributes($isNonProduction);
        Model::preventAccessingMissingAttributes($isNonProduction);

        foreach ([
            University::class,
            Department::class,
            User::class,
            Fee::class,
            Invoice::class,
            Payment::class,
            Scholarship::class,
            ScholarshipAward::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
