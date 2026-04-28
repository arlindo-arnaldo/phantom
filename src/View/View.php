<?php

declare(strict_types=1);

namespace Phantom\View;

use Phantom\Http\Response;
use Phantom\View\Exceptions\ViewNotFoundException;

class View
{
    private string $viewsPath;
    private array  $shared = [];

    public function __construct(string $viewsPath = '')
    {
        $this->viewsPath = rtrim($viewsPath ?: (defined('APP_BASE_PATH') ? APP_BASE_PATH . '/views' : getcwd() . '/views'), '/');
    }

    /**
     * Share data with all views.
     */
    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /**
     * Render a view and return a Response.
     */
    public function render(string $template, array $data = [], int $status = 200): Response
    {
        $html = $this->make($template, $data);
        return Response::html($html, $status);
    }

    /**
     * Compile view to string.
     */
    public function make(string $template, array $data = []): string
    {
        $file = $this->viewsPath . '/' . str_replace('.', '/', $template) . '.php';

        if (!file_exists($file)) {
            throw new ViewNotFoundException("View [{$template}] not found at [{$file}].");
        }

        // Merge shared data with local data (local takes precedence)
        $data = array_merge($this->shared, $data);

        ob_start();
        extract($data, EXTR_SKIP);
        require $file;
        return ob_get_clean() ?: '';
    }
}
