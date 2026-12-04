<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;
use Lahdha\Core\Session;

/** سجل تدقيق لكل إجراء إداري حساس. */
final class AdminAudit
{
    /** @param array<string, mixed> $details */
    public static function log(string $action, ?string $targetType = null, ?int $targetId = null, array $details = []): void
    {
        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO admin_audit (admin_id, action, target_type, target_id, details, ip_address, user_agent, created_at)
                 VALUES (:admin, :action, :type, :target, :details, :ip, :ua, NOW())'
            );
            $stmt->execute([
                'admin'   => Session::get('admin_id'),
                'action'  => $action,
                'type'    => $targetType,
                'target'  => $targetId,
                'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
                'ip'      => ActivityLogger::ip(),
                'ua'      => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (\Throwable $e) {
            error_log('admin audit: ' . $e->getMessage());
        }
    }
}
