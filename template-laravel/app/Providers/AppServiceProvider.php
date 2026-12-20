<?php

namespace App\Providers;

use App\Models\Administrator;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('admin-dashboard', function (Authenticatable $user) {
            return $user instanceof Administrator;
        });
    }
}
