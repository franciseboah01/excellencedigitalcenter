<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.edc');
        Paginator::defaultSimpleView('vendor.pagination.edc');

        if ($this->app->isProduction()) {
            if (! $this->app->runningInConsole() && config('app.debug') === true) {
                throw new RuntimeException('APP_DEBUG=true est strictement interdit en production.');
            }

            URL::forceScheme('https');
        }

        RateLimiter::for('daily-payment-proofs', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perDay(10)->by($key)->response(fn () => response()->json([
                'message' => 'Vous avez atteint le quota journalier de soumissions de preuves de paiement (10 par jour).',
            ], 429));
        });

        RateLimiter::for('daily-service-requests', function (Request $request): Limit {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return Limit::perDay(10)->by($key)->response(fn () => response()->json([
                'message' => 'Vous avez atteint le quota journalier de demandes de services (10 par jour).',
            ], 429));
        });
    }
}
