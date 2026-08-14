<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define('manage-users', fn (User $user): bool =>
            $user->hasPermission('users.manage-limited')
            || $user->hasPermission('users.manage-all')
        );

        Gate::define('view-system-logs', fn (User $user): bool =>
            $user->hasPermission('logs.view-operational')
            || $user->hasPermission('logs.view-all')
        );

        Gate::define('manage-operational-resources', fn (User $user): bool =>
            $user->isBfpAdministrator()
        );

        Gate::define('manage-system-settings', fn (User $user): bool =>
            $user->isSystemAdministrator()
        );
    }
}
