<?php

namespace App\Providers;

use App\Mail\MailjetHttpTransport;
use App\Models\ClientMessage;
use App\Models\FormationEnrollment;
use App\Models\FormationPayment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;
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

        Mail::extend('mailjet', function (array $config = []): MailjetHttpTransport {
            return new MailjetHttpTransport(
                apiKey: (string) ($config['key'] ?? config('mail.mailers.mailjet.key', '')),
                secretKey: (string) ($config['secret'] ?? config('mail.mailers.mailjet.secret', '')),
            );
        });

        View::composer('admin.*', function (BladeView $view): void {
            static $cachedRequest = null;
            static $cachedBadges = null;

            $req = request();
            if ($cachedRequest !== $req) {
                $cachedRequest = $req;
                $user = Auth::user();

                if ($user === null || ! $user->isAdmin()) {
                    $cachedBadges = [
                        'payments' => 0,
                        'service_requests' => 0,
                        'formation_enrollments' => 0,
                        'messages' => 0,
                        'new_users' => 0,
                        'group_operations' => 0,
                        'group_comms' => 0,
                        'group_accounts' => 0,
                    ];
                } else {
                    $payments = $user->canAccessAdminSection('payments')
                        ? FormationPayment::query()->where('status', FormationPayment::STATUS_PENDING)->count()
                        : 0;
                    $serviceRequests = $user->canAccessAdminSection('service_requests')
                        ? ServiceRequest::query()->where('status', ServiceRequest::STATUS_PENDING)->count()
                        : 0;
                    $enrollments = $user->canAccessAdminSection('formation_enrollments')
                        ? FormationEnrollment::query()->where('status', FormationEnrollment::STATUS_PENDING)->count()
                        : 0;
                    $messages = $user->canAccessAdminSection('announcements')
                        ? ClientMessage::query()->where('is_from_admin', false)->whereNull('read_at')->count()
                        : 0;
                    $newUsers = $user->canAccessAdminSection('users')
                        ? User::query()->where('role', User::ROLE_CLIENT)->where('created_at', '>=', now()->subHours(24))->count()
                        : 0;

                    $cachedBadges = [
                        'payments' => $payments,
                        'service_requests' => $serviceRequests,
                        'formation_enrollments' => $enrollments,
                        'messages' => $messages,
                        'new_users' => $newUsers,
                        'group_operations' => $payments + $serviceRequests + $enrollments,
                        'group_comms' => $messages,
                        'group_accounts' => $newUsers,
                    ];
                }
            }

            $view->with('adminBadges', $cachedBadges);
        });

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
