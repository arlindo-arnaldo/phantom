<?php

declare(strict_types=1);

namespace App\Controllers;

use Phantom\Http\Request;
use Phantom\Http\Response;
use Phantom\Routing\Route;
use Phantom\Routing\Middleware;
use Phantom\Validation\Validator;
use App\Services\UserService;

/**
 * Example controller showing Phantom's full feature set:
 *   - Attribute-based routing
 *   - DI injection (UserService + Validator auto-wired)
 *   - Validation with declarative rules
 *   - JSON responses
 */
#[Middleware(\App\Middleware\AuthMiddleware::class)]
class UserController
{
    public function __construct(
        private UserService $userService,
        private Validator   $validator,
    ) {}

    #[Route('GET', '/users')]
    public function index(Request $request): Response
    {
        $users = $this->userService->all();
        return Response::json($users);
    }

    #[Route('GET', '/users/{id}')]
    public function show(Request $request, int $id): Response
    {
        $user = $this->userService->find($id);

        if (!$user) {
            return Response::notFound("User [{$id}] not found.");
        }

        return Response::json($user);
    }

    #[Route('POST', '/users')]
    public function store(Request $request): Response
    {
        $result = $this->validator->validate($request->all(), [
            'name'                  => 'required|string|min_length:2|max_length:80',
            'email'                 => 'required|email',
            'password'              => 'required|min_length:8|confirmed',
            'password_confirmation' => 'required',
        ]);

        if ($result->fails()) {
            return $result->failResponse(); // 422 with errors
        }

        $user = $this->userService->create($request->all());
        return Response::json($user, 201);
    }

    #[Route('PUT', '/users/{id}')]
    public function update(Request $request, int $id): Response
    {
        $result = $this->validator->validate($request->all(), [
            'name'  => 'string|min_length:2|max_length:80',
            'email' => 'email',
        ]);

        if ($result->fails()) {
            return $result->failResponse();
        }

        $user = $this->userService->update($id, $request->all());
        return Response::json($user);
    }

    #[Route('DELETE', '/users/{id}')]
    public function destroy(Request $request, int $id): Response
    {
        $this->userService->delete($id);
        return Response::json(['message' => "User [{$id}] deleted."], 200);
    }
}
