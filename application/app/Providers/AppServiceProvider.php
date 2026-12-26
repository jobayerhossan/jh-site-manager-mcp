<?php

namespace App\Providers;

use App\Models\AiGrant;
use App\Models\Website;
use App\Services\AiAccess;
use App\Services\McpRuntime;
use App\Services\Monitoring\CurlTransport;
use App\Services\Monitoring\HttpTransport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HttpTransport::class, CurlTransport::class);
        Passport::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        AddWwwAuthenticateHeader::resolveResourceMetadataUrlUsing(fn () => McpRuntime::origin().'/.well-known/oauth-protected-resource/mcp');
        if ($this->app->environment('local', 'testing') || McpRuntime::remote()) {
            Passport::tokensExpireIn(now()->addHours(8));
            Passport::refreshTokensExpireIn(now()->addHours(8));
            Passport::authorizationView(function (array $data) {
                abort_unless(McpRuntime::enabled(), 404);
                $grant = AiGrant::query()->where('oauth_client_id', $data['client']->getKey())->where('user_id', $data['user']->getAuthIdentifier())->firstOrFail();
                app(AiAccess::class)->validate($grant);
                abort_unless(! McpRuntime::remote() || $grant->resource === McpRuntime::resource(), 403);
                $site = $grant->site_scope === 'single' ? Website::findOrFail($grant->website_id) : null;
                $selectedSites = $grant->site_scope === 'selected' ? app(AiAccess::class)->sites($grant)->orderBy('name')->pluck('name') : collect();

                return response()->view('oauth-consent', [...$data, 'site' => $site, 'selectedSites' => $selectedSites, 'grant' => $grant]);
            });
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
