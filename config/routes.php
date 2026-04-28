<?php

declare(strict_types=1);

/** @var \Phantom\Routing\Router $router */

use Phantom\Http\Request;
use Phantom\Http\Response;

// Simple closure routes
$router->get('/', fn(Request $r) => Response::json(['framework' => 'Phantom', 'status' => 'running']));

// Controller routes
// $router->get('/users',          [App\Controllers\UserController::class, 'index']);
// $router->get('/users/{id}',     [App\Controllers\UserController::class, 'show']);
// $router->post('/users',         [App\Controllers\UserController::class, 'store']);
// $router->put('/users/{id}',     [App\Controllers\UserController::class, 'update']);
// $router->delete('/users/{id}',  [App\Controllers\UserController::class, 'destroy']);
