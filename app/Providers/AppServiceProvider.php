<?php

namespace App\Providers;

use App\Services\Ops\OpsHeartbeat;
use App\Services\Payments\MidtransClient;
use App\Services\Payments\MidtransClientInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MidtransClientInterface::class, MidtransClient::class);
        
        // Register custom PostgreSQL connection for Railway compatibility
        $this->app->make('db')->resolveExtensionsUsing(function ($db) {
            $db->getConnection('pgsql')->setPdo(null);
            return $db;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Support\PostgresCompat::init();
        
        Queue::looping(fn () => app(OpsHeartbeat::class)->workerPing());

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
        RateLimiter::for('midtrans-webhook', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id') ?: $request->ip()));
        RateLimiter::for('admin-mutations', fn (Request $request) => Limit::perMinute(60)->by('admin:'.($request->user()?->getKey() ?: $request->ip())));

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
            config([
                'session.secure' => true,
                'session.http_only' => true,
                'session.same_site' => 'lax',
            ]);
        }
    }
}
