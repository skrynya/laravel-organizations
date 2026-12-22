<?php

namespace Skrynya\Laravel\Organizations;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Skrynya\Laravel\Organizations\Database\Schema\OrganizationColumns;
use Skrynya\Laravel\Organizations\Http\Middleware\RequireOrganization;
use Skrynya\Laravel\Organizations\Http\Middleware\RequireOrganizationPermission;

final class OrganizationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/organizations.php', 'organizations');
        $this->app->scoped(ActiveOrganization::class);
        OrganizationColumns::register();
    }

    public function boot(Router $router): void
    {
        if (config('organizations.load_migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        $this->publishes([__DIR__.'/../config/organizations.php' => config_path('organizations.php')], 'organizations-config');
        $this->publishes([__DIR__.'/../database/migrations' => database_path('migrations')], 'organizations-migrations');
        $router->aliasMiddleware('organization', RequireOrganization::class);
        $router->aliasMiddleware('organization.permission', RequireOrganizationPermission::class);
    }
}
