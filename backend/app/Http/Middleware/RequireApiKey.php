<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.ingestion.api_key');
        $given = (string) $request->header('X-Api-Key', '');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Invalid or missing API key.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
