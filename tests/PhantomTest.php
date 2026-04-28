<?php

declare(strict_types=1);

namespace Phantom\Tests;

use PHPUnit\Framework\TestCase;
use Phantom\Container\Container;
use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Routing\Router;
use Phantom\Validation\Validator;
use Phantom\Middleware\MiddlewarePipeline;
use Phantom\Middleware\MiddlewareInterface;
use Closure;

// ── Fixtures ──────────────────────────────────────────────────────────────

class SimpleService
{
    public function greet(): string { return 'hello from service'; }
}

class SimpleController
{
    public function __construct(public SimpleService $service) {}
    public function index(Request $req): Response
    {
        return Response::json(['msg' => $this->service->greet()]);
    }
}

class AddHeaderMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request)->withHeader('X-Test', 'phantom');
    }
}

class BlockMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        return Response::json(['error' => 'blocked'], 403);
    }
}

// ── Tests ─────────────────────────────────────────────────────────────────

class PhantomTest extends TestCase
{
    private function freshContainer(): Container
    {
        // Reset singleton for each test
        $ref = new \ReflectionProperty(Container::class, 'instance');
        $ref->setAccessible(true);
        $ref->setValue(null, null);
        return Container::getInstance();
    }

    // ── Container ─────────────────────────────────────────────────────────

    public function test_container_auto_wires_class(): void
    {
        $c = $this->freshContainer();
        $svc = $c->make(SimpleService::class);
        $this->assertInstanceOf(SimpleService::class, $svc);
        $this->assertSame('hello from service', $svc->greet());
    }

    public function test_container_resolves_nested_dependency(): void
    {
        $c  = $this->freshContainer();
        $ctrl = $c->make(SimpleController::class);
        $this->assertInstanceOf(SimpleController::class, $ctrl);
        $this->assertInstanceOf(SimpleService::class, $ctrl->service);
    }

    public function test_container_singleton_returns_same_instance(): void
    {
        $c = $this->freshContainer();
        $c->singleton(SimpleService::class, SimpleService::class);
        $a = $c->make(SimpleService::class);
        $b = $c->make(SimpleService::class);
        $this->assertSame($a, $b);
    }

    public function test_container_bind_uses_closure(): void
    {
        $c = $this->freshContainer();
        $c->bind(SimpleService::class, fn() => new SimpleService());
        $a = $c->make(SimpleService::class);
        $b = $c->make(SimpleService::class);
        // bind = new instance each time
        $this->assertNotSame($a, $b);
    }

    public function test_container_interface_binding(): void
    {
        $c = $this->freshContainer();
        $c->bind('greeting', fn() => new SimpleService());
        $svc = $c->make('greeting');
        $this->assertSame('hello from service', $svc->greet());
    }

    // ── Router ────────────────────────────────────────────────────────────

    private function makeRequest(string $method, string $uri, array $body = []): Request
    {
        return new Request($method, $uri, [], $body, [], []);
    }

    public function test_router_dispatches_get_route(): void
    {
        $c = $this->freshContainer();
        $router = new Router($c);
        $router->get('/ping', fn(Request $r) => Response::json(['pong' => true]));

        $res = $router->dispatch($this->makeRequest('GET', '/ping'));
        $this->assertSame(200, $res->getStatus());
        $this->assertStringContainsString('pong', $res->getBody());
    }

    public function test_router_extracts_route_params(): void
    {
        $c = $this->freshContainer();
        $router = new Router($c);
        $router->get('/users/{id}', fn(Request $r, string $id) => Response::json(['id' => $id]));

        $res = $router->dispatch($this->makeRequest('GET', '/users/42'));
        $this->assertStringContainsString('"id"', $res->getBody());
    }

    public function test_router_throws_on_unknown_route(): void
    {
        $c = $this->freshContainer();
        $router = new Router($c);

        $this->expectException(\Phantom\Routing\Exceptions\RouteNotFoundException::class);
        $router->dispatch($this->makeRequest('GET', '/does-not-exist'));
    }

    public function test_router_throws_on_wrong_method(): void
    {
        $c = $this->freshContainer();
        $router = new Router($c);
        $router->get('/items', fn() => Response::json([]));

        $this->expectException(\Phantom\Routing\Exceptions\MethodNotAllowedException::class);
        $router->dispatch($this->makeRequest('POST', '/items'));
    }

    public function test_router_injects_controller_dependencies(): void
    {
        $c = $this->freshContainer();
        $router = new Router($c);
        $router->get('/test', [SimpleController::class, 'index']);

        $res = $router->dispatch($this->makeRequest('GET', '/test'));
        $this->assertSame(200, $res->getStatus());
        $this->assertStringContainsString('hello from service', $res->getBody());
    }

    // ── Middleware ────────────────────────────────────────────────────────

    public function test_middleware_adds_header(): void
    {
        $c = $this->freshContainer();
        $pipeline = new MiddlewarePipeline($c);
        $pipeline->pipe(AddHeaderMiddleware::class);

        $req = $this->makeRequest('GET', '/');
        $res = $pipeline->run($req, fn($r) => Response::json(['ok' => true]));

        $this->assertSame('phantom', $res->getHeaders()['X-Test']);
    }

    public function test_middleware_can_block_request(): void
    {
        $c = $this->freshContainer();
        $pipeline = new MiddlewarePipeline($c);
        $pipeline->pipe(BlockMiddleware::class);

        $req = $this->makeRequest('GET', '/');
        $res = $pipeline->run($req, fn($r) => Response::json(['ok' => true]));

        $this->assertSame(403, $res->getStatus());
    }

    // ── Validator ─────────────────────────────────────────────────────────

    public function test_validator_passes_valid_data(): void
    {
        $v = new Validator();
        $result = $v->validate(
            ['name' => 'Alice', 'email' => 'alice@example.com'],
            ['name' => 'required|string', 'email' => 'required|email'],
        );
        $this->assertTrue($result->passes());
    }

    public function test_validator_fails_missing_required(): void
    {
        $v = new Validator();
        $result = $v->validate([], ['name' => 'required']);
        $this->assertTrue($result->fails());
        $this->assertArrayHasKey('name', $result->errors());
    }

    public function test_validator_fails_bad_email(): void
    {
        $v = new Validator();
        $result = $v->validate(['email' => 'not-an-email'], ['email' => 'email']);
        $this->assertTrue($result->fails());
    }

    public function test_validator_min_length(): void
    {
        $v = new Validator();
        $result = $v->validate(['pw' => 'abc'], ['pw' => 'min_length:8']);
        $this->assertTrue($result->fails());
    }

    public function test_validator_in_rule(): void
    {
        $v = new Validator();
        $result = $v->validate(['role' => 'superadmin'], ['role' => 'in:admin,user,editor']);
        $this->assertTrue($result->fails());
    }

    public function test_validator_fail_response_is_422(): void
    {
        $v = new Validator();
        $result = $v->validate([], ['name' => 'required']);
        $res = $result->failResponse();
        $this->assertSame(422, $res->getStatus());
    }

    // ── Response ──────────────────────────────────────────────────────────

    public function test_response_json_sets_content_type(): void
    {
        $res = Response::json(['a' => 1]);
        $this->assertSame('application/json', $res->getHeaders()['Content-Type']);
    }

    public function test_response_redirect_has_location_header(): void
    {
        $res = Response::redirect('/dashboard');
        $this->assertSame('/dashboard', $res->getHeaders()['Location']);
        $this->assertSame(302, $res->getStatus());
    }
}
