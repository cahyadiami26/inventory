<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Autentikasi & hak akses (RBAC).
 */
final class Auth
{
    private const SESSION_KEY = '_auth_user_id';

    private static ?array $user = null;

    /** Matriks permission dari config/permissions.php. */
    private static ?array $permissions = null;

    public static function attempt(string $username, string $password): ?array
    {
        $user = User::findByUsernameOrEmail($username);
        if (!$user) {
            return null;
        }
        if (!(int) $user['is_active']) {
            return null;
        }
        if (!password_verify($password, (string) $user['password'])) {
            return null;
        }
        // Upgrade hash bila algoritma default berubah.
        if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            User::updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        self::login($user);
        return $user;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION[self::SESSION_KEY] = (int) $user['id'];
        self::$user = $user;
        User::touchLastLogin((int) $user['id']);
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_int($id) && !is_numeric($id)) {
            return null;
        }
        $user = User::find((int) $id);
        if (!$user || !(int) $user['is_active']) {
            unset($_SESSION[self::SESSION_KEY]);
            return null;
        }
        self::$user = $user;
        return $user;
    }

    public static function role(): string
    {
        return (string) (self::user()['role'] ?? '');
    }

    public static function isOwnerOrAdmin(): bool
    {
        return in_array(self::role(), ['admin', 'owner'], true);
    }

    private static function permissions(): array
    {
        if (self::$permissions === null) {
            self::$permissions = require ROOT_PATH . '/config/permissions.php';
        }
        return self::$permissions;
    }

    /** @return string[] */
    public static function permissionsFor(string $role): array
    {
        $map = self::permissions()['role_permissions'] ?? [];
        return $map[$role] ?? [];
    }

    public static function can(string $permission, ?string $role = null): bool
    {
        $role = $role ?? self::role();
        if ($role === '') {
            return false;
        }
        $perms = self::permissionsFor($role);
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }

    public static function canAny(array $permissions): bool
    {
        foreach ($permissions as $p) {
            if (self::can($p)) {
                return true;
            }
        }
        return false;
    }

    public static function roleLabel(?string $role = null): string
    {
        $role = $role ?? self::role();
        $roles = self::permissions()['roles'] ?? [];
        return $roles[$role] ?? ucfirst($role);
    }

    /** @return array<string,string> */
    public static function roleLabels(): array
    {
        return self::permissions()['roles'] ?? [];
    }

    /** @return array<string,string> */
    public static function permissionLabels(): array
    {
        return self::permissions()['labels'] ?? [];
    }

    /** Reset cache (dipakai setelah user diubah). */
    public static function forget(): void
    {
        self::$user = null;
    }
}
