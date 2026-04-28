<?php

declare(strict_types=1);

namespace Phantom\Console;

class Kernel
{
    private array $commands = [];

    public function __construct()
    {
        $this->commands = [
            'make:controller' => Commands\MakeControllerCommand::class,
            'make:service'    => Commands\MakeServiceCommand::class,
            'make:middleware' => Commands\MakeMiddlewareCommand::class,
            'make:model'      => Commands\MakeModelCommand::class,
        ];
    }

    public function run(array $argv): void
    {
        $command = $argv[1] ?? null;
        $args    = array_slice($argv, 2);

        if (!$command || $command === '--help' || $command === 'help') {
            $this->showHelp();
            return;
        }

        if (!isset($this->commands[$command])) {
            $this->error("Unknown command: [{$command}]");
            $this->showHelp();
            exit(1);
        }

        $instance = new $this->commands[$command]();
        $instance->run($args);
    }

    private function showHelp(): void
    {
        echo "\n";
        echo "\033[1;35m  Phantom Framework CLI\033[0m\n";
        echo "\033[90m  ─────────────────────────────\033[0m\n\n";
        echo "  \033[33mAvailable commands:\033[0m\n\n";
        foreach ($this->commands as $name => $_) {
            echo "    \033[32m{$name}\033[0m\n";
        }
        echo "\n  \033[90mUsage: php phantom <command> <Name>\033[0m\n\n";
    }

    private function error(string $msg): void
    {
        echo "\033[31m  ERROR: {$msg}\033[0m\n";
    }
}
