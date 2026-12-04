<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

final class User
{
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** إنشاء مستخدم وربطه بالباقة المجانية — يرجع المعرّف. */
    public static function create(string $email, string $name, string $passwordHash): int
    {
        $planId = Plan::find('free')['id'] ?? null;

        $stmt = Database::connection()->prepare("
            INSERT INTO users (email, password_hash, name, plan_id, created_at, updated_at)
            VALUES (:email, :hash, :name, :plan_id, NOW(), NOW())
        ");
        $stmt->execute([
            'email'    => $email,
            'hash'     => $passwordHash,
            'name'     => $name,
            'plan_id'  => $planId,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id
        ");
        $stmt->execute(['hash' => $passwordHash, 'id' => $id]);
    }

    public static function setEmailVerified(int $id): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE users SET email_verified_at = NOW(), updated_at = NOW() WHERE id = :id
        ");
        $stmt->execute(['id' => $id]);
    }

    public static function touchLogin(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id'
        );
        $stmt->execute(['ip' => \Lahdha\Services\ActivityLogger::ip(), 'id' => $id]);
    }

    public static function setSuspended(int $id, bool $suspended): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET suspended_at = :at, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['at' => $suspended ? date('Y-m-d H:i:s') : null, 'id' => $id]);
    }

    public static function setTotp(int $id, ?string $secret, bool $enabled): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET admin_totp_secret = :secret, admin_totp_enabled = :enabled, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['secret' => $secret, 'enabled' => $enabled ? 1 : 0, 'id' => $id]);
    }

    public static function setRole(int $id, string $role): void
    {
        $role = in_array($role, ['user', 'admin'], true) ? $role : 'user';
        $stmt = Database::connection()->prepare('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['role' => $role, 'id' => $id]);
    }

    public static function clearEmailVerified(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET email_verified_at = NULL, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    /** هل البريد مسجّل مسبقًا؟ */
    public static function emailExists(string $email): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetchColumn() !== false;
    }
}
