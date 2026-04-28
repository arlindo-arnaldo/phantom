<?php

declare(strict_types=1);

namespace Phantom\Middleware;

use Closure;
use Phantom\Http\Request;
use Phantom\Http\Response;

class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $allowOrigin  = '*',
        private string $allowMethods = 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
        private string $allowHeaders = 'Content-Type, Authorization, X-Requested-With',
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (strtoupper($request->method()) === 'OPTIONS') {
            return (new Response('', 204))
                ->withHeader('Access-Control-Allow-Origin', $this->allowOrigin)
                ->withHeader('Access-Control-Allow-Methods', $this->allowMethods)
                ->withHeader('Access-Control-Allow-Headers', $this->allowHeaders);
        }

        return $next($request)
            ->withHeader('Access-Control-Allow-Origin', $this->allowOrigin)
            ->withHeader('Access-Control-Allow-Methods', $this->allowMethods)
            ->withHeader('Access-Control-Allow-Headers', $this->allowHeaders);
    }
}
