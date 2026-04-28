<?php

declare(strict_types=1);

namespace Phantom\Console\Commands;

use Phantom\Console\Command;

class MakeMiddlewareCommand extends Command
{
    public function run(array $args): void
    {
        $name = $args[0] ?? null;

        if (!$name) {
            $this->error("Usage: php phantom make:middleware <MiddlewareName>");
            exit(1);
        }

        if (!str_ends_with($name, 'Middleware')) {
            $name .= 'Middleware';
        }

        $dir  = $this->basePath() . '/app/Middleware';
        $file = $dir . "/{$name}.php";

        $this->ensureDir($dir);
        $this->writeFile($file, $this->stub($name));
    }

    private function stub(string $name): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Middleware;

use Closure;
use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Middleware\MiddlewareInterface;

class {$name} implements MiddlewareInterface
{
    public function handle(Request \$request, Closure \$next): Response
    {
        // Logic before the controller runs
        
        \$response = \$next(\$request);
        
        // Logic after the controller runs

        return \$response;
    }
}
PHP;
    }
}
