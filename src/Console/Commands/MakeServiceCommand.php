<?php

declare(strict_types=1);

namespace Phantom\Console\Commands;

use Phantom\Console\Command;

class MakeServiceCommand extends Command
{
    public function run(array $args): void
    {
        $name = $args[0] ?? null;

        if (!$name) {
            $this->error("Usage: php phantom make:service <ServiceName>");
            exit(1);
        }

        if (!str_ends_with($name, 'Service')) {
            $name .= 'Service';
        }

        $dir  = $this->basePath() . '/app/Services';
        $file = $dir . "/{$name}.php";

        $this->ensureDir($dir);
        $this->writeFile($file, $this->stub($name));
    }

    private function stub(string $name): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Services;

class {$name}
{
    public function __construct()
    {
        // Inject repositories or other services here
    }

    // Add your business logic methods here
}
PHP;
    }
}
