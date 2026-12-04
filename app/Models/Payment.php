<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/** دفعات التصريح (تحويل بنكي مبدئيًا). */
final class Payment
{
    /** @return array<string, mixed>|null */
    public static function pendingForEvent(int $eventId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM payments
             WHERE event_id = :event AND user_id = :user AND status = 'pending'
               AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['event' => $eventId, 'user' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed> */
    public static function createPending(int $eventId, int $userId, int $planId, float $amount): array
    {
        $pdo = Database::connection();

        $reference = '';
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'LAH-' . $eventId . '-' . strtoupper(bin2hex(random_bytes(3)));
            $check = $pdo->prepare('SELECT 1 FROM payments WHERE reference_code = :ref LIMIT 1');
            $check->execute(['ref' => $candidate]);
            if ($check->fetchColumn() === false) {
                $reference = $candidate;
                break;
            }
        }

        if ($reference === '') {
            $reference = 'LAH-' . $eventId . '-' . strtoupper(bin2hex(random_bytes(6)));
        }

        $stmt = $pdo->prepare(
            "INSERT INTO payments
                (user_id, event_id, plan_id, amount, currency, provider, reference_code, status, expires_at, created_at)
             VALUES (:user, :event, :plan, :amount, 'SAR', 'bank_transfer', :ref, 'pending', DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())"
        );
        $stmt->execute([
            'user' => $userId, 'event' => $eventId, 'plan' => $planId,
            'amount' => $amount, 'ref' => $reference,
        ]);

        $id = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        return (array) $stmt->fetch();
    }

    public static function attachReceipt(int $id, string $path, string $hash, string $transactionRef, string $termsVersion, string $termsIp, ?string $customerPhone = null): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE payments
             SET receipt_path = :path, receipt_hash = :hash, transaction_ref = :ref,
                 terms_accepted_at = NOW(), terms_version = :terms_version, terms_ip = :terms_ip,
                 customer_phone = :phone,
                 status = 'pending', expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR), created_at = NOW()
             WHERE id = :id AND status = 'pending'"
        );
        $stmt->execute([
            'path' => $path, 'hash' => $hash, 'ref' => $transactionRef,
            'terms_version' => $termsVersion, 'terms_ip' => $termsIp,
            'phone' => $customerPhone, 'id' => $id,
        ]);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findForOwner(int $id, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM payments WHERE id = :id AND user_id = :user LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<int, array<string, mixed>> */
    public static function forEvent(int $eventId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM payments WHERE event_id = :event ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function markPaid(int $id, int $adminId): void
    {
        $pdo = Database::connection();

        $pdo->prepare(
            "UPDATE payments
             SET status = 'paid', paid_at = NOW(), reviewed_by = :admin, reviewed_at = NOW(),
                 invoice_number = COALESCE(invoice_number, CONCAT('LH-', YEAR(NOW()), '-', LPAD(id, 5, '0'))),
                 invoice_issued_at = COALESCE(invoice_issued_at, NOW())
             WHERE id = :id"
        )->execute(['admin' => $adminId, 'id' => $id]);
    }

    public static function reject(int $id, int $adminId, string $note): void
    {
        Database::connection()->prepare(
            "UPDATE payments
             SET status = 'failed', reviewed_by = :admin, reviewed_at = NOW(), review_note = :note
             WHERE id = :id"
        )->execute(['admin' => $adminId, 'note' => mb_substr($note, 0, 500), 'id' => $id]);
    }

    /** إنهاء الطلبات التي انتهت مهلتها. */
    public static function expireStale(): int
    {
        return (int) Database::connection()->exec(
            "UPDATE payments
             SET status = 'failed', review_note = COALESCE(review_note, 'انتهت مهلة الدفع (24 ساعة)')
             WHERE status = 'pending' AND expires_at IS NOT NULL AND expires_at <= NOW()"
        );
    }
}
