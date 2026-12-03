<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawKey = trim((string) $request->header('Idempotency-Key', ''));
        $user = $request->user();

        if ($rawKey === '' || $user === null || ! Schema::hasTable('idempotency_keys')) {
            return $next($request);
        }

        $key = Str::limit($rawKey, 128, '');
        $route = Str::limit($request->method().':'.$request->path(), 120, '');

        $existing = DB::table('idempotency_keys')
            ->where('user_id', $user->id)
            ->where('key', $key)
            ->where('route', $route)
            ->where('expires_at', '>', now())
            ->first();

        if ($existing !== null) {
            return response($existing->response_body, (int) $existing->status_code, [
                'Content-Type' => 'application/json',
                'X-Idempotent-Replay' => 'true',
            ]);
        }

        /** @var Response $response */
        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            DB::table('idempotency_keys')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'key' => $key,
                    'route' => $route,
                ],
                [
                    'status_code' => $response->getStatusCode(),
                    'response_body' => (string) $response->getContent(),
                    'expires_at' => now()->addHours(24),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        return $response;
    }
}
