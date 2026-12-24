<?php

/**
 * Restricts the platform administration area to its designated owner account.
 */
final class SuperAdminAccess {
    private const OWNER_EMAIL = 'kunalgola766@gmail.com';

    public static function isAuthorizedUser(?array $user): bool {
        return is_array($user)
            && strtolower(trim((string)($user['role'] ?? ''))) === 'admin'
            && hash_equals(self::OWNER_EMAIL, strtolower(trim((string)($user['email'] ?? ''))));
    }

    public static function isCurrentUser(): bool {
        return self::isAuthorizedUser($_SESSION['user'] ?? null);
    }

    public static function requirePage(): void {
        if (self::isCurrentUser()) return;
        http_response_code(403);
        exit('Super Admin access required.');
    }
}
