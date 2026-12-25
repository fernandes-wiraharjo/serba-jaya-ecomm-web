<?php

namespace App\Providers;

use App\Docs\ApiErrorExamples;
use App\Docs\ApiIntroduction;
use App\Docs\RouteDocumentOrder;
use App\Models\User;
use App\Support\GoogleIdentityProvider;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Apple\Provider as AppleProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (($this->app->environment('local') || $this->app->environment('development')) && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->environment('local')) {
            URL::forceScheme('https');
        }

        config([
            'sweetalert.confirm.title' => 'Yakin?',
            'sweetalert.confirm.confirm_button_text' => 'Ya',
            'sweetalert.confirm.cancel_button_text' => 'Batal',
            'sweetalert.confirm_delete.title' => 'Yakin?',
            'sweetalert.confirm_delete.text' => 'Tindakan ini tidak bisa dibatalkan.',
            'sweetalert.confirm_delete.confirm_button_text' => 'Ya, hapus',
            'sweetalert.confirm_delete.cancel_button_text' => 'Batal',
        ]);

        Password::defaults(function () {
            $rule = Password::min(8)
                ->mixedCase()
                ->numbers();

            return $rule;
        });

        Gate::define('viewApiDocs', function (?User $user): bool {
            return $this->app->environment(['local', 'development']);
        });

        Scramble::configure()->withDocumentTransformers(function (OpenApi $openApi): void {
            $openApi->info->setDescription(ApiIntroduction::markdown());
            RouteDocumentOrder::apply($openApi);
            ApiErrorExamples::apply($openApi);
        });

        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('apple', AppleProvider::class);
        });

        Socialite::extend('google', function ($app) {
            return Socialite::buildProvider(
                GoogleIdentityProvider::class,
                $app['config']['services.google'],
            );
        });
    }
}
