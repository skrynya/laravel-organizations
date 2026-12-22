<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Skrynya\Laravel\JsonExtra\JsonExtraServiceProvider;
use Skrynya\Laravel\Organizations\OrganizationsServiceProvider;
use Skrynya\Laravel\Shortflake\ShortflakeServiceProvider;
use Skrynya\Laravel\Translations\TranslationsServiceProvider;
use Tests\Fixtures\User;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [JsonExtraServiceProvider::class, TranslationsServiceProvider::class, ShortflakeServiceProvider::class, OrganizationsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'organizations_test');
        $app['config']->set('database.connections.organizations_test', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]);
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    }
}
