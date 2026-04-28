<?php

declare(strict_types=1);

namespace Phantom\Routing;

use ReflectionClass;
use ReflectionMethod;
use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Container\Container;
use Phantom\Middleware\MiddlewarePipeline;
use Phantom\Routing\Exceptions\RouteNotFoundException;
use Phantom\Routing\Exceptions\MethodNotAllowedException;

class Router
{
    /** @var array<string, array<RouteDefinition>> */
    private array $routes = [];

    public function __construct(private Container $container) {}

    // ── Fluent route registration ─────────────────────────────────────────

    public function get(string $path, array|callable $action): RouteDefinition
    {
        return $this->addRoute('GET', $path, $action);
    }

    public function post(string $path, array|callable $action): RouteDefinition
    {
        return $this->addRoute('POST', $path, $action);
    }

    public function put(string $path, array|callable $action): RouteDefinition
    {
        return $this->addRoute('PUT', $path, $action);
    }

    public function patch(string $path, array|callable $action): RouteDefinition
    {
        return $this->addRoute('PATCH', $path, $action);
    }

    public function delete(string $path, array|callable $action): RouteDefinition
    {
        return $this->addRoute('DELETE', $path, $action);
    }

    private function addRoute(string $method, string $path, array|callable $action): RouteDefinition
    {
        $definition = new RouteDefinition($method, $path, $action);
        $this->routes[$method][] = $definition;
        return $definition;
    }

    // ── Attribute-based registration ──────────────────────────────────────

    /**
     * Scan a controller class and register all #[Route] methods automatically.
     */
    public function registerController(string $controllerClass): void
    {
        $reflector = new ReflectionClass($controllerClass);

        // Class-level middleware
        $classMiddlewares = $this->extractMiddlewares($reflector->getAttributes(Middleware::class));

        foreach ($reflector->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $routeAttrs = $method->getAttributes(Route::class);

            if (empty($routeAttrs)) {
                continue;
            }

            foreach ($routeAttrs as $attr) {
                /** @var Route $route */
                $route = $attr->newInstance();

                $methodMiddlewares = $this->extractMiddlewares($method->getAttributes(Middleware::class));

                $definition = $this->addRoute(
                    $route->method,
                    $route->path,
                    [$controllerClass, $method->getName()],
                );

                if ($route->name !== '') {
                    $definition->name($route->name);
                }

                foreach ([...$classMiddlewares, ...$methodMiddlewares] as $mw) {
                    $definition->middleware($mw);
                }
            }
        }
    }

    private function extractMiddlewares(array $attributes): array
    {
        $middlewares = [];
        foreach ($attributes as $attr) {
            /** @var Middleware $mw */
            $mw = $attr->newInstance();
            $middlewares[] = $mw->class;
        }
        return $middlewares;
    }

    // ── Dispatching ───────────────────────────────────────────────────────

    public function dispatch(Request $request): Response
    {
        $method = strtoupper($request->method());
        $uri    = $request->path();

        $matchedMethods = false;

        foreach ($this->routes as $routeMethod => $definitions) {
            foreach ($definitions as $definition) {
                $params = $definition->match($uri);

                if ($params === null) {
                    continue;
                }

                $matchedMethods = true;

                if ($routeMethod !== $method) {
                    continue;
                }

                // Route matched — run through middleware pipeline
                $request = $request->withRouteParams($params);

                $pipeline = new MiddlewarePipeline($this->container);

                foreach ($definition->getMiddlewares() as $middleware) {
                    $pipeline->pipe($middleware);
                }

                return $pipeline->run($request, fn(Request $req) => $this->callAction($definition, $req, $params));
            }
        }

        if ($matchedMethods) {
            throw new MethodNotAllowedException("Method [{$method}] not allowed for [{$uri}].");
        }

        throw new RouteNotFoundException("No route found for [{$method}] [{$uri}].");
    }

    private function callAction(RouteDefinition $definition, Request $request, array $params): Response
    {
        $action = $definition->getAction();

        if (is_callable($action) && !is_array($action)) {
            return $this->container->call($action, ['request' => $request, ...$params]);
        }

        [$class, $method] = $action;

        $controller = $this->container->make($class);

        return $this->container->call(
            [$controller, $method],
            ['request' => $request, ...$params],
        );
    }
}
