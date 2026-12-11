<?php

namespace App\Providers;

use App\Observers\UserActionsObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::defaultView('pagination.bootstrap3');
        foreach ([\App\User::class, \App\Role::class, \App\Project::class, \App\WorkType::class, \App\TimeEntry::class] as $model) {
            $model::observe(UserActionsObserver::class);
        }
    }
}
