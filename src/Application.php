<?php

declare(strict_types=1);

namespace Phantom;

use Throwable;
use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Routing\Router;
use Phantom\Container\Container;
use Phantom\Middleware\MiddlewarePipeline;
use Phantom\Routing\Exceptions\RouteNotFoundException;
use Phantom\Routing\Exceptions\MethodNotAllowedException;

class Application
{
    public readonly Container $container;
    public readonly Router    $router;

    private array  $globalMiddlewares = [];
    private bool   $debug = false;

    public function __construct(string $basePath = '')
    {
        if ($basePath) {
            define('APP_BASE_PATH', rtrim($basePath, '/'));
        }

        $this->container = Container::getInstance();
        $this->router    = new Router($this->container);

        // Self-register core services
        $this->container->instance(Container::class, $this->container);
        $this->container->instance(Router::class,    $this->router);
        $this->container->singleton(\Phantom\Validation\Validator::class, \Phantom\Validation\Validator::class);
        $this->container->singleton(\Phantom\View\View::class, \Phantom\View\View::class);
    }

    public function debug(bool $debug = true): static
    {
        $this->debug = $debug;
        return $this;
    }

    /**
     * Add a global middleware that wraps every request.
     */
    public function use(string $middlewareClass): static
    {
        $this->globalMiddlewares[] = $middlewareClass;
        return $this;
    }

    /**
     * Convenience to register controllers with attribute-based routes.
     */
    public function registerControllers(string ...$controllers): static
    {
        foreach ($controllers as $controller) {
            $this->router->registerController($controller);
        }
        return $this;
    }

    /**
     * Load a routes file that receives the router.
     */
    public function loadRoutes(string $path): static
    {
        $router = $this->router;
        require $path;
        return $this;
    }

    /**
     * Run the application.
     */
    public function run(): void
    {
        $request = Request::fromGlobals();
        $this->handle($request)->send();
    }

    public function handle(Request $request): Response
    {
        try {
            $pipeline = new MiddlewarePipeline($this->container);

            foreach ($this->globalMiddlewares as $mw) {
                $pipeline->pipe($mw);
            }

            return $pipeline->run(
                $request,
                fn(Request $req) => $this->router->dispatch($req),
            );
        } catch (RouteNotFoundException $e) {
            return Response::json(['error' => 'Not Found', 'message' => $e->getMessage()], 404);
        } catch (MethodNotAllowedException $e) {
            return Response::json(['error' => 'Method Not Allowed', 'message' => $e->getMessage()], 405);
        } catch (Throwable $e) {
            if ($this->debug) {
                return Response::json([
                    'error'   => get_class($e),
                    'message' => $e->getMessage(),
                    'file'    => $e->getFile(),
                    'line'    => $e->getLine(),
                    'trace'   => explode("\n", $e->getTraceAsString()),
                ], 500);
            }
            return Response::serverError();
        }
    }
}
