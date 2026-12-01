<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyIoTApiKey
{
    /**
     * Protect IoT ingestion endpoints with a shared X-API-Key header when IOT_API_KEY is configured.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedKey = config('services.iot.api_key');

        if (!empty($expectedKey)) {
            $providedKey = (string) $request->header('X-API-Key', '');

            if (!hash_equals((string) $expectedKey, $providedKey)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized IoT device.',
                ], 401);
            }
        }

        return $next($request);
    }
}
