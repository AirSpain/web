<?php

namespace App\Providers;

use App\Models\User;
use App\Permissions;
use App\service\interface\IPermissionService;
use App\service\PermissionService;
use Illuminate\Support\ServiceProvider;

class PermissionsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(IPermissionService::class, PermissionService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
      //
    }
}
