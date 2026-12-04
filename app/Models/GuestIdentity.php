<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * هوية ضيف اختيارية داخل فعالية — اسم + رمز سري (PIN).
 *
 * الهدف: استرجاع صور الضيف من **أي جهاز** بعد أن يضبط رمزه بنفسه.
 * لا تُعرض صور أحد بالاسم وحده: الرمز السري شرط إلزامي.
 */
final class GuestIdentity
{
    /** @return array<string, mixed>|null */
    public static function find(int $eventId, string $name): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM guest_identities WHERE event_id = :event AND name = :name LIMIT 1'
        );
        $stmt->execute(['event' => $eventId, 'name' => $name]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * هوية الجهاز الحالي في فعالية — عبر رمز الجهاز.
     *
     * @return array<string, mixed>|null
     */
    public static function findByToken(int $eventId, ?string $token): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT * FROM guest_identities WHERE event_id = :event AND token = :token LIMIT 1'
        );
        $stmt->execute(['event' => $eventId, 'token' => $token]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * إنشاء هوية جديدة أو تحديث رمزها إن كانت مرتبطة بنفس الجهاز.
     *
     * @return bool false إذا كان الاسم مستخدمًا بجهاز آخر
     */
    public static function claim(int $eventId, string $name, string $pinHash, string $token): bool
    {
        $existing = self::find($eventId, $name);

        if ($existing !== null) {
            if (!hash_equals((string) $existing['token'], $token)) {
                return false;
            }

            $stmt = Database::connection()->prepare(
                'UPDATE guest_identities SET pin_hash = :pin, token = :token WHERE id = :id'
            );
            $stmt->execute(['pin' => $pinHash, 'token' => $token, 'id' => (int) $existing['id']]);

            return true;
        }

        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO guest_identities (event_id, name, pin_hash, token, created_at, updated_at)
                 VALUES (:event, :name, :pin, :token, NOW(), NOW())'
            );
            $stmt->execute([
                'event' => $eventId,
                'name'  => $name,
                'pin'   => $pinHash,
                'token' => $token,
            ]);
        } catch (\PDOException) {
            // سباق على نفس الاسم — يُعتبر فاشلًا
            return false;
        }

        return true;
    }

    /** التحقق من اسم + رمز سري، وإرجاع رمز الجهاز المرتبط. */
    public static function verify(int $eventId, string $name, string $pin): ?string
    {
        $identity = self::find($eventId, $name);

        if ($identity === null) {
            // مقارنة وهمية لإبطاء التخمين
            password_verify($pin, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            return null;
        }

        if (!password_verify($pin, (string) $identity['pin_hash'])) {
            return null;
        }

        return (string) $identity['token'];
    }
}
