# Phantom Framework

> A lightweight PHP 8.1+ MVC micro-framework with DI, middleware, validation and scaffolding CLI — without the complexity of Laravel.

---

## Requirements

- PHP 8.1+
- Composer

---

## Installation

```bash
composer require phantom/framework
```

---

## Quick start

**1. Create the entry point** (`public/index.php`):

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Phantom\Application;

$app = new Application(dirname(__DIR__));

$app->use(\Phantom\Middleware\CorsMiddleware::class); // global middleware

$app->loadRoutes(__DIR__ . '/../config/routes.php');  // file-based routes
// or
$app->registerControllers(App\Controllers\UserController::class); // attribute-based

$app->run();
```

**2. Define routes** (`config/routes.php`):

```php
<?php
/** @var \Phantom\Routing\Router $router */

use Phantom\Http\{Request, Response};

$router->get('/', fn(Request $r) => Response::json(['status' => 'ok']));
$router->get('/users/{id}', [App\Controllers\UserController::class, 'show']);
$router->post('/users',     [App\Controllers\UserController::class, 'store']);
```

**3. Start the PHP dev server**:

```bash
php -S localhost:8000 -t public
```

---

## Routing

Phantom supports **two ways** to define routes — use either or both.

### File-based (`routes.php`)

```php
$router->get('/path',    $action);
$router->post('/path',   $action);
$router->put('/path',    $action);
$router->patch('/path',  $action);
$router->delete('/path', $action);
```

Actions can be a closure or `[ControllerClass::class, 'method']`.

### Attribute-based (PHP 8)

```php
use Phantom\Routing\Route;
use Phantom\Routing\Middleware;

class UserController
{
    #[Route('GET', '/users')]
    public function index(Request $request): Response { ... }

    #[Route('GET', '/users/{id}')]
    public function show(Request $request, int $id): Response { ... }
}
```

Register the controller in `index.php`:

```php
$app->registerControllers(App\Controllers\UserController::class);
```

---

## Dependency Injection

The container auto-wires dependencies via PHP Reflection.

```php
// Bind interface → implementation
$app->container->bind(UserRepositoryInterface::class, UserRepository::class);

// Singleton
$app->container->singleton(CacheService::class, CacheService::class);

// Pre-built instance
$app->container->instance(Config::class, new Config('/path/to/config'));

// Auto-wire (no registration needed for concrete classes)
$ctrl = $app->container->make(UserController::class);
```

Constructor injection works automatically:

```php
class UserController
{
    public function __construct(
        private UserService    $userService,   // auto-injected
        private Validator      $validator,     // auto-injected
    ) {}
}
```

---

## Middleware

### Creating a middleware

```php
use Phantom\Middleware\MiddlewareInterface;
use Phantom\Http\{Request, Response};
use Closure;

class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('Authorization');
        if (!$token) return Response::json(['error' => 'Unauthorized'], 401);
        return $next($request);
    }
}
```

Or generate it with the CLI:

```bash
php phantom make:middleware Auth
```

### Applying middleware

```php
// Global (wraps every request)
$app->use(AuthMiddleware::class);

// Route-level (file-based)
$router->get('/admin', $action)->middleware(AuthMiddleware::class);

// Controller-level attribute
#[Middleware(AuthMiddleware::class)]
class AdminController { ... }

// Method-level attribute
#[Route('DELETE', '/users/{id}')]
#[Middleware(AdminOnlyMiddleware::class)]
public function destroy(...): Response { ... }
```

---

## Validation

```php
$result = $this->validator->validate($request->all(), [
    'name'     => 'required|string|min_length:2|max_length:80',
    'email'    => 'required|email',
    'age'      => 'required|integer|min:18',
    'role'     => 'required|in:admin,user,editor',
    'password' => 'required|min_length:8|confirmed',
]);

if ($result->fails()) {
    return $result->failResponse(); // 422 JSON with all errors
}

// Access errors manually
$result->errors();           // ['email' => ['The field [email] must be...'], ...]
$result->firstError('email'); // 'The field [email] must be a valid email address.'
```

### Available rules

| Rule | Description |
|------|-------------|
| `required` | Field must be present and not empty |
| `string` | Must be a string |
| `integer` / `int` | Must be an integer |
| `numeric` | Must be numeric |
| `email` | Must be valid email |
| `url` | Must be valid URL |
| `boolean` / `bool` | Must be boolean-like |
| `min:N` | Minimum value (or string length) |
| `max:N` | Maximum value (or string length) |
| `min_length:N` | Minimum string length |
| `max_length:N` | Maximum string length |
| `in:a,b,c` | Must be one of the listed values |
| `confirmed` | Must match `field_confirmation` |
| `regex:/pattern/` | Must match regex |
| `nullable` | Allows null without failing other rules |

---

## HTTP Request

```php
$request->method()          // 'GET', 'POST', ...
$request->path()            // '/users/42'
$request->input('name')     // POST body value
$request->query('page', 1)  // GET param with default
$request->all()             // merged GET + POST
$request->header('Authorization')
$request->param('id')       // route param {id}
$request->ip()
$request->isJson()
$request->file('avatar')
```

---

## HTTP Response

```php
Response::json($data, 200);
Response::html('<h1>Hello</h1>');
Response::text('plain text');
Response::redirect('/login');
Response::notFound('User not found');
Response::serverError();

// Builder
Response::json($data)
    ->withStatus(201)
    ->withHeader('X-Custom', 'value');
```

---

## Views (for web apps)

```php
// In a controller
public function __construct(private \Phantom\View\View $view) {}

public function home(Request $request): Response
{
    return $this->view->render('home.index', ['user' => $user]);
    // renders views/home/index.php
}
```

In the view file (`views/home/index.php`):

```html
<h1>Hello, <?= htmlspecialchars($user['name']) ?>!</h1>
```

---

## CLI — Scaffolding

```bash
php phantom make:controller User      # → app/Controllers/UserController.php
php phantom make:service    User      # → app/Services/UserService.php
php phantom make:middleware Auth      # → app/Middleware/AuthMiddleware.php
php phantom make:model      User      # → app/Models/User.php
```

---

## Running tests

```bash
composer install
./vendor/bin/phpunit
```

---

## Project structure (generated app)

```
my-app/
├── app/
│   ├── Controllers/
│   ├── Services/
│   ├── Middleware/
│   └── Models/
├── config/
│   └── routes.php
├── views/
├── public/
│   └── index.php          ← web entry point
├── phantom                ← CLI binary
└── composer.json
```

---

## License

MIT
