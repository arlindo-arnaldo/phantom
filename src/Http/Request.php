<?php

declare(strict_types=1);

namespace Phantom\Http;

class Request
{
    private array $routeParams = [];

    public function __construct(
        private readonly string $method,
        private readonly string $uri,
        private readonly array  $query,
        private readonly array  $body,
        private readonly array  $headers,
        private readonly array  $server,
        private readonly array  $files = [],
    ) {}

    public static function fromGlobals(): static
    {
        $uri     = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $headers = function_exists('getallheaders') ? getallheaders() : [];

        $body = $_POST;
        if (
            empty($body) &&
            in_array($method, ['POST', 'PUT', 'PATCH'], true) &&
            str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')
        ) {
            $raw  = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }

        return new static($method, $uri, $_GET, $body, $headers, $_SERVER, $_FILES);
    }

    public function withRouteParams(array $params): static
    {
        $clone = clone $this;
        $clone->routeParams = $params;
        return $clone;
    }

    // ── Accessors ─────────────────────────────────────────────────────────

    public function method(): string  { return $this->method; }
    public function uri(): string     { return $this->uri; }

    public function path(): string
    {
        return '/' . ltrim(parse_url($this->uri, PHP_URL_PATH) ?? '/', '/');
    }

    public function query(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->query;
        return $this->query[$key] ?? $default;
    }

    public function input(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->body;
        return $this->body[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function header(string $key, mixed $default = null): mixed
    {
        $normalized = strtolower($key);
        foreach ($this->headers as $name => $value) {
            if (strtolower($name) === $normalized) return $value;
        }
        return $default;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function routeParams(): array { return $this->routeParams; }

    public function isJson(): bool
    {
        return str_contains($this->header('Content-Type', ''), 'application/json');
    }

    public function expectsJson(): bool
    {
        return str_contains($this->header('Accept', ''), 'application/json');
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }

    public function ip(): string
    {
        return $this->server['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
