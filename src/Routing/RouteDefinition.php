<?php

declare(strict_types=1);

namespace Phantom\Routing;

class RouteDefinition
{
    private string $name = '';
    private array  $middlewares = [];
    private string $pattern;

    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly mixed  $action,
    ) {
        $this->pattern = $this->buildPattern($path);
    }

    // ── Builder methods ───────────────────────────────────────────────────

    public function name(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function middleware(string ...$classes): static
    {
        foreach ($classes as $class) {
            $this->middlewares[] = $class;
        }
        return $this;
    }

    // ── Matching ──────────────────────────────────────────────────────────

    /**
     * Try to match the given URI against this route.
     *
     * @return array<string, string>|null  Named params on match, null on miss.
     */
    public function match(string $uri): ?array
    {
        if (!preg_match($this->pattern, $uri, $matches)) {
            return null;
        }

        // Return only named capture groups (string keys)
        return array_filter(
            $matches,
            fn($key) => is_string($key),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Convert /users/{id} → a named-capture regex.
     */
    private function buildPattern(string $path): string
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#u';
    }

    // ── Accessors ─────────────────────────────────────────────────────────

    public function getAction(): mixed        { return $this->action; }
    public function getMiddlewares(): array   { return $this->middlewares; }
    public function getName(): string         { return $this->name; }
    public function getMethod(): string       { return $this->method; }
    public function getPath(): string         { return $this->path; }
}
