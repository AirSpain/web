<?php

namespace App\Providers;

use App\enum\Permissions;
use App\service\impl\PermissionService;
use App\service\interface\IPermissionService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PermissionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IPermissionService::class, PermissionService::class);
    }

    public function boot(): void
    {
        foreach (Permissions::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (Authenticatable $user, array $scopes = ['*']) => $this->app
                    ->make(IPermissionService::class)
                    ->checkPermissionSomeScope($permission, $user, $scopes)
            );
        }
    }
}
