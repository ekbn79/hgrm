<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use App\Models\ApiRequestLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Interoperability API authentication: `Authorization: Bearer hgrm_xxxxxxxx.secret` + scope check + usage log. */
class AuthenticateApiClient
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $started = microtime(true);
        $client = ApiClient::findByKey((string) $request->bearerToken());
        if (! $client) {
            ApiRequestLog::query()->create(['method' => $request->method(), 'path' => substr($request->path(), 0, 255), 'status' => 401, 'duration_ms' => 0, 'ip_address' => $request->ip()]);

            return response()->json(['message' => 'Invalid or missing API key'], 401);
        }
        if (! $client->can($scope)) {
            return response()->json(['message' => "This key lacks the {$scope} scope"], 403);
        }
        $request->attributes->set('api_client', $client);
        $response = $next($request);

        $client->forceFill(['last_used_at' => now()])->saveQuietly();
        ApiRequestLog::query()->create([
            'api_client_id' => $client->id, 'method' => $request->method(), 'path' => substr($request->path(), 0, 255),
            'status' => $response->getStatusCode(), 'duration_ms' => (int) ((microtime(true) - $started) * 1000), 'ip_address' => $request->ip(),
        ]);

        return $response;
    }
}
