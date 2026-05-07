<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RejectLargeBody
{
    private const LIMIT_BYTES = 1048576;

    public function handle(Request $request, Closure $next): Response
    {
        $length = (int) $request->server('CONTENT_LENGTH', 0);

        if ($length > self::LIMIT_BYTES) {
            return response()->json([
                'error' => 'payload_too_large',
            ], 413);
        }

        return $next($request);
    }
}
