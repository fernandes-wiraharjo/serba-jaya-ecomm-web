<?php

namespace Tests\Feature;

use App\Providers\TelescopeServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider as PackageTelescopeServiceProvider;
use Tests\TestCase;

class TelescopeAccessTest extends TestCase
{
    public function test_telescope_dashboard_is_available_when_the_environment_is_development(): void
    {
        $this->enableTelescopeForEnvironment('development');

        $this->get('/telescope')->assertOk();
    }

    public function test_telescope_dashboard_is_forbidden_when_the_environment_is_production(): void
    {
        $this->enableTelescopeForEnvironment('production');

        $this->get('/telescope')->assertForbidden();
    }

    private function enableTelescopeForEnvironment(string $environment): void
    {
        $this->app['env'] = $environment;
        config(['telescope.enabled' => true]);

        $this->app->register(PackageTelescopeServiceProvider::class);
        $this->app->register(TelescopeServiceProvider::class);
    }
}
