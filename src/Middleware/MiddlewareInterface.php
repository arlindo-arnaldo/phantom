<?php

declare(strict_types=1);

namespace Phantom\Middleware;

use Closure;
use Phantom\Http\Request;
use Phantom\Http\Response;

interface MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response;
}
