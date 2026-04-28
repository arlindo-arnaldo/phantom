<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Example service — holds business logic, injected into controllers by the DI container.
 * Replace the in-memory arrays with your real database layer.
 */
class UserService
{
    // Simulated in-memory "database"
    private array $users = [
        1 => ['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com'],
        2 => ['id' => 2, 'name' => 'Bob',   'email' => 'bob@example.com'],
    ];

    public function all(): array
    {
        return array_values($this->users);
    }

    public function find(int $id): ?array
    {
        return $this->users[$id] ?? null;
    }

    public function create(array $data): array
    {
        $id = count($this->users) + 1;
        $user = [
            'id'    => $id,
            'name'  => $data['name'],
            'email' => $data['email'],
        ];
        $this->users[$id] = $user;
        return $user;
    }

    public function update(int $id, array $data): ?array
    {
        if (!isset($this->users[$id])) {
            return null;
        }
        $this->users[$id] = array_merge($this->users[$id], $data);
        return $this->users[$id];
    }

    public function delete(int $id): void
    {
        unset($this->users[$id]);
    }
}
