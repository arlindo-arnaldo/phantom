<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Phantom\Application;

$app = new Application(dirname(__DIR__));

// ── Global middleware ─────────────────────────────────────────────────────
$app->use(\Phantom\Middleware\CorsMiddleware::class);

// ── Routes ────────────────────────────────────────────────────────────────

// Option A: load a routes file
$app->loadRoutes(__DIR__ . '/../config/routes.php');

// Option B: register controllers with #[Route] attributes
// $app->registerControllers(
//     App\Controllers\UserController::class,
// );

// ── Run ───────────────────────────────────────────────────────────────────
$app->run();
