<?php

namespace App\Providers;

use App\Auth\SanctumGuard;
use App\Contracts\EnvironmentCapabilities;
use App\Contracts\LoginCustomizer;
use App\Contracts\SdiProvider;
use App\Mail\ScalewayTemTransport;
use App\Services\DemoCapabilities;
use App\Services\DemoLoginCustomizer;
use App\Services\NullLoginCustomizer;
use App\Services\OpenApiLegacySubmissionDriver;
use App\Services\OpenApiSdiProvider;
use App\Services\OpenApiSdiService;
use App\Services\OpenApiV1SubmissionDriver;
use App\Services\PostHogTelemetryService;
use App\Services\SdiSubmissionDriverRegistry;
use App\Services\SdiSubmissionDriverSelector;
use App\Services\UnrestrictedCapabilities;
use App\Settings\BackupSettings;
use App\Settings\OpenApiSettings;
use Illuminate\Auth\RequestGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Livewire\Blaze\Blaze;
use PostHog\PostHog;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OpenApiSdiService::class);
        $this->app->singleton(PostHogTelemetryService::class);
        $this->app->singleton(SdiProvider::class, OpenApiSdiProvider::class);
        $this->app->singleton(OpenApiLegacySubmissionDriver::class);
        $this->app->singleton(OpenApiV1SubmissionDriver::class);
        $this->app->singleton(SdiSubmissionDriverRegistry::class, function ($app) {
            return new SdiSubmissionDriverRegistry([
                $app->make(OpenApiLegacySubmissionDriver::class),
                $app->make(OpenApiV1SubmissionDriver::class),
            ]);
        });
        $this->app->singleton(SdiSubmissionDriverSelector::class);

        $this->mergeConfigFrom(config_path('fe-openapi.php'), 'fe-openapi');
        $this->registerEnvironmentBindings();

        // In managed environments OpenAPI settings are sourced from env only.
        $this->app->afterResolving(OpenApiSettings::class, function (OpenApiSettings $settings) {
            if ((bool) config('fe-openapi.managed_by_env')) {
                $settings->api_token = (string) config('fe-openapi.api_token', '');
                $settings->sandbox = (bool) config('fe-openapi.sandbox', false);
                $settings->company_sdi_code = (string) config('fe-openapi.company_sdi_code', $settings->company_sdi_code);
                $settings->webhook_url = (string) config('fe-openapi.webhook_url', $settings->webhook_url);
            }
        });
    }

    public function boot(): void
    {
        Blaze::optimize()->in(resource_path('views/components/shell'));

        if (app()->isProduction()) {
            URL::forceHttps(true);
        }

        Blade::if('allowed', fn (string $action = '') => $action !== '' && app(EnvironmentCapabilities::class)->can($action));

        // Pin keys before tenant filesystem suffixing rewrites storage_path().
        Passport::loadKeysFrom(storage_path());
        Passport::authorizationView(fn (array $parameters) => view('mcp.authorize', $parameters));

        // Sanctum PAT on User alongside Passport: custom guard recognizes HasSanctumApiTokens.
        Auth::resolved(function ($auth): void {
            $auth->extend('sanctum', function ($app, string $name, array $config) use ($auth) {
                $guard = new RequestGuard(
                    new SanctumGuard(
                        $auth,
                        config('sanctum.expiration'),
                        $config['provider'],
                        config('sanctum.last_used_at', true)
                    ),
                    request(),
                    $auth->createUserProvider($config['provider'] ?? null)
                );

                app()->refresh('request', $guard, 'setRequest');

                return $guard;
            });
        });

        RateLimiter::for('mcp', function (Request $request) {
            $token = $request->user()?->currentAccessToken();
            $tokenId = $token?->oauth_access_token_id ?? $token?->id ?? null;

            return $tokenId
                ? Limit::perMinute(60)->by('mcp_token:'.$tokenId)
                : Limit::perMinute(10)->by($request->ip());
        });

        $this->applyBackupCredentials();
        $this->initializePostHog();
        $this->registerScalewayTemTransport();

        $this->loadViewsFrom(resource_path('views/vendor/fe-openapi'), 'fe-openapi');
        $this->loadTranslationsFrom(lang_path('vendor/fe-openapi'), 'fe-openapi');
        $this->loadMigrationsFrom(base_path('database/settings'));
    }

    private function registerEnvironmentBindings(): void
    {
        $this->app->bind(EnvironmentCapabilities::class, fn (): EnvironmentCapabilities => config('demo.enabled')
            ? new DemoCapabilities
            : new UnrestrictedCapabilities);

        $this->app->bind(LoginCustomizer::class, fn (): LoginCustomizer => config('demo.enabled')
            ? new DemoLoginCustomizer
            : new NullLoginCustomizer);
    }

    private function applyBackupCredentials(): void
    {
        if (config('backup.managed_by_env')) {
            return;
        }

        try {
            $backup = app(BackupSettings::class);

            if (! $backup->hasCredentials()) {
                return;
            }

            config([
                'filesystems.disks.s3.key' => $backup->aws_access_key_id,
                'filesystems.disks.s3.secret' => $backup->aws_secret_access_key,
                'filesystems.disks.s3.region' => $backup->aws_default_region,
                'filesystems.disks.s3.bucket' => $backup->aws_bucket,
                'filesystems.disks.s3.endpoint' => $backup->aws_endpoint,
                'filesystems.disks.s3.use_path_style_endpoint' => $backup->aws_use_path_style_endpoint,
                'filesystems.disks.documents.key' => $backup->aws_access_key_id,
                'filesystems.disks.documents.secret' => $backup->aws_secret_access_key,
                'filesystems.disks.documents.region' => $backup->aws_default_region,
                'filesystems.disks.documents.bucket' => $backup->aws_bucket,
                'filesystems.disks.documents.endpoint' => $backup->aws_endpoint,
                'filesystems.disks.documents.use_path_style_endpoint' => $backup->aws_use_path_style_endpoint,
            ]);
        } catch (\Throwable) {
            // Settings table not yet created (first migration run) - skip silently.
        }
    }

    private function initializePostHog(): void
    {
        $apiKey = (string) config('services.posthog.api_key', '');
        if ($apiKey === '' || ! class_exists(PostHog::class)) {
            return;
        }

        PostHog::init($apiKey, [
            'host' => (string) config('services.posthog.host', 'https://eu.i.posthog.com'),
        ]);
    }

    private function registerScalewayTemTransport(): void
    {
        Mail::extend('scaleway_tem', fn (array $config) => new ScalewayTemTransport(
            app(HttpFactory::class),
            (string) ($config['secret_key'] ?? ''),
            (string) ($config['project_id'] ?? ''),
            (string) ($config['region'] ?? 'fr-par'),
        ));
    }
}
