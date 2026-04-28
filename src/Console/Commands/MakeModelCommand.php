<?php

declare(strict_types=1);

namespace Phantom\Console\Commands;

use Phantom\Console\Command;

class MakeModelCommand extends Command
{
    public function run(array $args): void
    {
        $name = $args[0] ?? null;

        if (!$name) {
            $this->error("Usage: php phantom make:model <ModelName>");
            exit(1);
        }

        $dir  = $this->basePath() . '/app/Models';
        $file = $dir . "/{$name}.php";

        $this->ensureDir($dir);
        $this->writeFile($file, $this->stub($name));
    }

    private function stub(string $name): string
    {
        $table = strtolower(preg_replace('/[A-Z]/', '_$0', lcfirst($name))) . 's';

        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Models;

class {$name}
{
    public string \$table = '{$table}';

    public function __construct(
        public readonly ?int \$id = null,
        // Add your model properties here
    ) {}

    public static function fromArray(array \$data): static
    {
        return new static(
            id: \$data['id'] ?? null,
            // Map your fields here
        );
    }

    public function toArray(): array
    {
        return [
            'id' => \$this->id,
            // Map your fields here
        ];
    }
}
PHP;
    }
}
