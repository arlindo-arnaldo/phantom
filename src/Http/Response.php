<?php

declare(strict_types=1);

namespace Phantom\Http;

class Response
{
    private array $headers = [];

    public function __construct(
        private mixed  $body   = '',
        private int    $status = 200,
        array          $headers = [],
    ) {
        $this->headers = $headers;
    }

    // ── Static factories ──────────────────────────────────────────────────

    public static function json(mixed $data, int $status = 200, array $headers = []): static
    {
        $headers['Content-Type'] = 'application/json';
        return new static(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), $status, $headers);
    }

    public static function html(string $html, int $status = 200, array $headers = []): static
    {
        $headers['Content-Type'] = 'text/html; charset=UTF-8';
        return new static($html, $status, $headers);
    }

    public static function text(string $text, int $status = 200): static
    {
        return new static($text, $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public static function redirect(string $url, int $status = 302): static
    {
        return new static('', $status, ['Location' => $url]);
    }

    public static function notFound(string $message = 'Not Found'): static
    {
        return static::json(['error' => $message], 404);
    }

    public static function serverError(string $message = 'Server Error'): static
    {
        return static::json(['error' => $message], 500);
    }

    // ── Builder ───────────────────────────────────────────────────────────

    public function withHeader(string $name, string $value): static
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;
        return $clone;
    }

    public function withStatus(int $status): static
    {
        $clone = clone $this;
        $clone->status = $status;
        return $clone;
    }

    // ── Send ──────────────────────────────────────────────────────────────

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }
        echo $this->body;
    }

    // ── Accessors ─────────────────────────────────────────────────────────

    public function getStatus(): int    { return $this->status; }
    public function getBody(): mixed    { return $this->body; }
    public function getHeaders(): array { return $this->headers; }
}
