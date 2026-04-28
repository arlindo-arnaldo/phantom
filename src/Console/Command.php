<?php

declare(strict_types=1);

namespace Phantom\Console;

abstract class Command
{
    abstract public function run(array $args): void;

    protected function success(string $msg): void
    {
        echo "\033[32m  ✔ {$msg}\033[0m\n";
    }

    protected function error(string $msg): void
    {
        echo "\033[31m  ✘ {$msg}\033[0m\n";
    }

    protected function info(string $msg): void
    {
        echo "\033[36m  ⓘ {$msg}\033[0m\n";
    }

    protected function ensureDir(string $path): void
    {
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }

    protected function writeFile(string $path, string $content): void
    {
        if (file_exists($path)) {
            $this->error("File already exists: {$path}");
            return;
        }
        file_put_contents($path, $content);
        $this->success("Created: {$path}");
    }

    protected function basePath(): string
    {
        // Walk up from vendor to project root
        $dir = getcwd();
        return rtrim($dir, '/');
    }
}
