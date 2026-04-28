<?php

declare(strict_types=1);

namespace Phantom\Middleware;

use Closure;
use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Container\Container;

class MiddlewarePipeline
{
    private array $middlewares = [];

    public function __construct(private Container $container) {}

    public function pipe(string $middlewareClass): static
    {
        $this->middlewares[] = $middlewareClass;
        return $this;
    }

    public function run(Request $request, Closure $destination): Response
    {
        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            fn(Closure $next, string $class) => function (Request $req) use ($class, $next): Response {
                /** @var MiddlewareInterface $middleware */
                $middleware = $this->container->make($class);
                return $middleware->handle($req, $next);
            },
            $destination,
        );

        return $pipeline($request);
    }
}
