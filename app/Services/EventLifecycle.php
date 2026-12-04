<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;

/**
 * دورة حياة الفعالية وفق نموذج «التصريح»:
 *   شراء/تفعيل → رفع (7 أيام أو حتى تاريخ الفعالية +48س) → فترة سماح (30 يومًا) → حذف.
 */
final class EventLifecycle
{
    public static function passDays(): int
    {
        return max(1, (int) Settings::get('pass_days', '7'));
    }

    public static function graceDays(): int
    {
        return max(0, (int) Settings::get('grace_days', '30'));
    }

    /**
     * تفعيل التصريح لفعالية: يحدد نهاية الرفع ونهاية السماح.
     *
     * @return array{upload_until: string, grace_until: string}
     */
    public static function activate(int $eventId): array
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM events WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $eventId]);
        $event = $stmt->fetch();

        if ($event === false) {
            return ['upload_until' => '', 'grace_until' => ''];
        }

        $now = time();

        $uploadEnd = $now + self::passDays() * 86400;

        if (!empty($event['event_date'])) {
            $eventTs = strtotime((string) $event['event_date'] . ' 23:59:59');
            if ($eventTs !== false) {
                $uploadEnd = max($uploadEnd, $eventTs + 48 * 3600);
            }
        }

        $graceEnd = $uploadEnd + self::graceDays() * 86400;

        $update = $pdo->prepare(
            "UPDATE events
             SET pass_started_at = NOW(), upload_until = :upload1, grace_until = :grace,
                 expires_at = :upload2, status = 'active', upload_enabled = 1,
                 warned_stage = 0, updated_at = NOW()
             WHERE id = :id"
        );
        $uploadUntil = date('Y-m-d H:i:s', $uploadEnd);
        $graceUntil = date('Y-m-d H:i:s', $graceEnd);

        $update->execute([
            'upload1' => $uploadUntil,
            'upload2' => $uploadUntil,
            'grace'   => $graceUntil,
            'id'      => $eventId,
        ]);

        ActivityLogger::log('event.pass_activated', null, $eventId, [
            'upload_until' => date('Y-m-d H:i:s', $uploadEnd),
            'grace_until'  => date('Y-m-d H:i:s', $graceEnd),
        ]);

        return [
            'upload_until' => date('Y-m-d H:i:s', $uploadEnd),
            'grace_until'  => date('Y-m-d H:i:s', $graceEnd),
        ];
    }

    /** الحالة الحالية: draft / active / grace / purged. */
    public static function state(array $event): string
    {
        if (!empty($event['purged_at']) || (string) ($event['status'] ?? '') === 'deleted') {
            return 'purged';
        }

        $now = time();
        $uploadEnd = self::timestamp($event['upload_until'] ?? null);
        $graceEnd = self::timestamp($event['grace_until'] ?? null);

        if ($graceEnd !== null && $now > $graceEnd) {
            return 'purged';
        }
        if ($uploadEnd !== null && $now > $uploadEnd) {
            return 'grace';
        }

        return $uploadEnd === null ? 'draft' : 'active';
    }

    public static function isUploadOpen(array $event): bool
    {
        if ((string) ($event['status'] ?? '') !== 'active' || empty($event['upload_enabled'])) {
            return false;
        }

        $uploadEnd = self::timestamp($event['upload_until'] ?? null);

        return $uploadEnd === null || time() <= $uploadEnd;
    }

    public static function isViewable(array $event): bool
    {
        return self::state($event) !== 'purged';
    }

    /** الأيام المتبقية حتى نهاية فترة السماح (أو الرفع في طور النشاط). */
    public static function daysLeft(array $event): ?int
    {
        $state = self::state($event);
        $target = $state === 'grace'
            ? self::timestamp($event['grace_until'] ?? null)
            : self::timestamp($event['upload_until'] ?? null);

        if ($target === null) {
            return null;
        }

        return max(0, (int) ceil(($target - time()) / 86400));
    }

    /** حذف محتوى فعالية منتهية مع إبقاء صف الفعالية كسجل. */
    public static function purgeContent(int $eventId, ?array $event = null): bool
    {
        $pdo = Database::connection();

        if ($event === null) {
            $stmt = $pdo->prepare('SELECT * FROM events WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $eventId]);
            $event = $stmt->fetch() ?: null;
        }

        if ($event === null) {
            return false;
        }

        $media = $pdo->query('SELECT storage_path FROM media WHERE event_id = ' . $eventId)->fetchAll();
        foreach ($media as $row) {
            $path = (string) $row['storage_path'];
            foreach (DisplayImage::SIZES as $size) {
                @unlink(BASE_PATH . '/storage/' . DisplayImage::relativePath($path, $size));
            }
            UploadService::delete($path);
        }

        $messages = $pdo->query('SELECT media_path FROM guest_messages WHERE event_id = ' . $eventId)->fetchAll();
        foreach ($messages as $row) {
            if (!empty($row['media_path'])) {
                UploadService::delete((string) $row['media_path']);
            }
        }

        $zips = $pdo->query('SELECT file_path FROM zip_requests WHERE event_id = ' . $eventId)->fetchAll();
        foreach ($zips as $row) {
            if (!empty($row['file_path'])) {
                UploadService::delete((string) $row['file_path']);
            }
        }

        if (!empty($event['cover_image_path'])) {
            UploadService::delete((string) $event['cover_image_path']);
        }

        $pdo->exec('DELETE FROM media WHERE event_id = ' . $eventId);
        $pdo->exec('DELETE FROM guest_messages WHERE event_id = ' . $eventId);
        $pdo->exec('DELETE FROM zip_requests WHERE event_id = ' . $eventId);

        $pdo->prepare(
            "UPDATE events SET status = 'deleted', purged_at = NOW(), upload_enabled = 0, updated_at = NOW() WHERE id = :id"
        )->execute(['id' => $eventId]);

        ActivityLogger::log('event.purged', null, $eventId, ['reason' => 'grace_expired']);

        return true;
    }

    private static function timestamp(mixed $value): ?int
    {
        if (empty($value)) {
            return null;
        }

        $ts = strtotime((string) $value);

        return $ts === false ? null : $ts;
    }
}
