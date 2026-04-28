<?php

declare(strict_types=1);

namespace Phantom\Validation;

use Phantom\Http\Response;

class ValidationResult
{
    public function __construct(private readonly array $errors) {}

    public function passes(): bool  { return empty($this->errors); }
    public function fails(): bool   { return !$this->passes(); }
    public function errors(): array { return $this->errors; }

    public function firstError(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Shorthand: if validation fails, immediately return a 422 JSON response.
     */
    public function failResponse(): Response
    {
        return Response::json(['errors' => $this->errors], 422);
    }
}
