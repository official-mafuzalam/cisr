<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use App\Models\RequestActivity;
use App\Observers\RequestActivityObserver;
use App\Policies\AdminMasterDataPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RequestActivity::observe(RequestActivityObserver::class);

        Gate::policy(Department::class, AdminMasterDataPolicy::class);
        Gate::policy(Category::class, AdminMasterDataPolicy::class);
        Gate::policy(Location::class, AdminMasterDataPolicy::class);
    }
}
