<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Model pengguna.
 */
final class User
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByUsernameOrEmail(string $login): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1',
            [$login, $login]
        );
    }

    public static function findByUsername(string $username): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE username = ?', [$username]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function all(): array
    {
        return Database::fetchAll('SELECT id, name, username, email, role, is_active, last_login, created_at FROM users ORDER BY name');
    }

    public static function create(array $data): int
    {
        return Database::insert('users', [
            'name'      => $data['name'],
            'username'  => $data['username'],
            'email'     => $data['email'] !== '' ? $data['email'] : null,
            'password'  => password_hash($data['password'], PASSWORD_DEFAULT),
            'role'      => $data['role'] ?? 'sales',
            'is_active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    public static function updateProfile(int $id, array $data): void
    {
        Database::update('users', array_filter([
            'name'     => $data['name'] ?? null,
            'username' => $data['username'] ?? null,
            'email'    => array_key_exists('email', $data) ? ($data['email'] !== '' ? $data['email'] : null) : null,
            'role'     => $data['role'] ?? null,
            'is_active' => isset($data['is_active']) ? (int) $data['is_active'] : null,
        ], static fn ($v) => $v !== null), 'id = :where_id', ['where_id' => $id]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Database::update('users', ['password' => $hash], 'id = :where_id', ['where_id' => $id]);
    }

    public static function touchLastLogin(int $id): void
    {
        Database::update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = :where_id', ['where_id' => $id]);
    }

    public static function count(): int
    {
        return (int) Database::fetchValue('SELECT COUNT(*) FROM users', [], 0);
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $parts = array_values(array_filter($parts));
        if ($parts === []) {
            return '?';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }
}
