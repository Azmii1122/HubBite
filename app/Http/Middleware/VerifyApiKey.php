<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    /**
     * Validate the x-api-key header on incoming API requests.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedKey = (string) config('services.hubbite.api_key', '');
        $providedKey = (string) $request->header('x-api-key', '');

        if ($expectedKey === '' || $providedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            return response()->json([
                'success' => false,
                'message' => 'API key tidak valid atau tidak ditemukan pada header x-api-key.',
            ], 401);
        }

        return $next($request);
    }
}
