<?php

declare(strict_types=1);

namespace App\Middleware;

use Closure;
use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Middleware\MiddlewareInterface;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('Authorization');

        if (!$token || !str_starts_with($token, 'Bearer ')) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }

        $rawToken = substr($token, 7);

        // Replace with real JWT/token validation
        if ($rawToken !== 'valid-token') {
            return Response::json(['error' => 'Invalid token'], 401);
        }

        return $next($request);
    }
}
