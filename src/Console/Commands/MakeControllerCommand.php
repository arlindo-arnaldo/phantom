<?php

declare(strict_types=1);

namespace Phantom\Console\Commands;

use Phantom\Console\Command;

class MakeControllerCommand extends Command
{
    public function run(array $args): void
    {
        $name = $args[0] ?? null;

        if (!$name) {
            $this->error("Usage: php phantom make:controller <ControllerName>");
            exit(1);
        }

        // Ensure it ends with Controller
        if (!str_ends_with($name, 'Controller')) {
            $name .= 'Controller';
        }

        $dir  = $this->basePath() . '/app/Controllers';
        $file = $dir . "/{$name}.php";

        $this->ensureDir($dir);
        $this->writeFile($file, $this->stub($name));
    }

    private function stub(string $name): string
    {
        $base = str_replace('Controller', '', $name);
        $service = $base . 'Service';

        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Controllers;

use Phantom\Routing\Route;
use Phantom\Routing\Middleware;
use Phantom\Http\Request;
use Phantom\Http\Response;
use App\Services\\{$service};

class {$name}
{
    public function __construct(
        private {$service} \${$this->camel($service)},
    ) {}

    #[Route('GET', '/{$this->kebab($base)}')]
    public function index(Request \$request): Response
    {
        return Response::json(['message' => 'List of {$base}']);
    }

    #[Route('GET', '/{$this->kebab($base)}/{id}')]
    public function show(Request \$request, int \$id): Response
    {
        return Response::json(['message' => 'Show {$base}', 'id' => \$id]);
    }

    #[Route('POST', '/{$this->kebab($base)}')]
    public function store(Request \$request): Response
    {
        return Response::json(['message' => '{$base} created'], 201);
    }

    #[Route('PUT', '/{$this->kebab($base)}/{id}')]
    public function update(Request \$request, int \$id): Response
    {
        return Response::json(['message' => '{$base} updated', 'id' => \$id]);
    }

    #[Route('DELETE', '/{$this->kebab($base)}/{id}')]
    public function destroy(Request \$request, int \$id): Response
    {
        return Response::json(['message' => '{$base} deleted', 'id' => \$id]);
    }
}
PHP;
    }

    private function camel(string $name): string
    {
        return lcfirst($name);
    }

    private function kebab(string $name): string
    {
        return strtolower(preg_replace('/[A-Z]/', '-$0', lcfirst($name)));
    }
}
