<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * رموز المصادقة المؤقتة (استعادة كلمة المرور / تحقق البريد).
 * يُخزَّن في DB بصيغة sha256 فقط — الرمز الخام يُرسل بالبريد ويُهمل.
 */
final class AuthToken
{
    public const TYPE_PASSWORD_RESET = 'password_reset';
    public const TYPE_EMAIL_VERIFY = 'email_verification';

    /** إنشاء رمز جديد — يرجع الرمز الخام (يُرسل للبريد ولا يُخزَّن). */
    public static function create(int $userId, string $type, int $ttlSeconds): string
    {
        $plain = bin2hex(random_bytes(32));

        $stmt = Database::connection()->prepare("
            INSERT INTO auth_tokens (user_id, token_hash, type, expires_at, created_at)
            VALUES (:user_id, :hash, :type, (NOW() + INTERVAL :ttl SECOND), NOW())
        ");
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':hash', hash('sha256', $plain));
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':ttl', $ttlSeconds, \PDO::PARAM_INT);
        $stmt->execute();

        return $plain;
    }

    /** البحث عن رمز سليم: غير مستخدم وغير منتهٍ. */
    public static function findValid(string $plainToken, string $type): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM auth_tokens
            WHERE token_hash = :hash
              AND type = :type
              AND used_at IS NULL
              AND expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute(['hash' => hash('sha256', $plainToken), 'type' => $type]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function markUsed(int $id): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE auth_tokens SET used_at = NOW() WHERE id = :id
        ");
        $stmt->execute(['id' => $id]);
    }
}
