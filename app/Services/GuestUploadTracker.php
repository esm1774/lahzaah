<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Session;

/**
 * تتبّع صور الضيف داخل جلسته.
 *
 * لا يوجد حساب للضيف، فالجلسة (كوكي HttpOnly + SameSite=Strict) هي هويته:
 * عند الرفع يُحفظ معرّف الصورة في الجلسة، فيستطيع الضيف لاحقًا رؤية
 * صوره وحالة كل منها (قيد المراجعة / معروضة / مرفوضة) وحذف ما يراه.
 *
 * ملاحظة: انتقال الجلسة إلى جهاز آخر أو مسح الكوكي يُفقد سجل الضيف —
 * وهذا مقصود، إذ لا نكشف الصور غير المعتمدة لأحد عبر رابط.
 */
final class GuestUploadTracker
{
    private const SESSION_KEY = 'guest_uploads';

    /** أقصى عدد معرّفات محفوظة لكل فعالية حتى لا تتضخّم الجلسة. */
    private const MAX_PER_EVENT = 100;

    /** تسجيل صورة مرفوعة ضمن سجل الضيف الحالي. */
    public static function remember(int $eventId, int $mediaId): void
    {
        if ($eventId <= 0 || $mediaId <= 0) {
            return;
        }

        $all = self::bucket();

        $key = (string) $eventId;
        $ids = $all[$key] ?? [];
        if (!is_array($ids)) {
            $ids = [];
        }
        $ids[] = $mediaId;

        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) > self::MAX_PER_EVENT) {
            $ids = array_slice($ids, -self::MAX_PER_EVENT);
        }

        $all[$key] = $ids;
        Session::set(self::SESSION_KEY, $all);
    }

    /** معرّفات صور الضيف في فعالية معيّنة. */
    public static function ids(int $eventId): array
    {
        $all = self::bucket();
        $ids = $all[(string) $eventId] ?? [];

        if (!is_array($ids)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));
    }

    /** عدد صور الضيف في فعالية (لعرضه في رابط «صوري»). */
    public static function count(int $eventId): int
    {
        return count(self::ids($eventId));
    }

    /** هل هذه الصورة من رفع الضيف الحالي؟ */
    public static function owns(int $eventId, int $mediaId): bool
    {
        return $mediaId > 0 && in_array($mediaId, self::ids($eventId), true);
    }

    /** إزالة صورة من سجل الضيف (بعد حذفها). */
    public static function forget(int $eventId, int $mediaId): void
    {
        $all = self::bucket();
        $key = (string) $eventId;

        if (!isset($all[$key]) || !is_array($all[$key])) {
            return;
        }

        $all[$key] = array_values(array_diff(array_map('intval', $all[$key]), [$mediaId]));
        Session::set(self::SESSION_KEY, $all);
    }

    /** @return array<string, array<int, int>> */
    private static function bucket(): array
    {
        $all = Session::get(self::SESSION_KEY, []);

        if (!is_array($all)) {
            return [];
        }

        $clean = [];
        foreach ($all as $eventId => $ids) {
            if (is_array($ids)) {
                $clean[(string) $eventId] = $ids;
            }
        }

        return $clean;
    }
}
