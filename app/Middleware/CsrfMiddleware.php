<?php

declare(strict_types=1);

namespace Lahdha\Middleware;

use Lahdha\Core\Csrf;
use Lahdha\Core\MiddlewareInterface;

/**
 * التحقق من CSRF Token في كل طلب POST.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        if (Csrf::verify()) {
            return;
        }

        if (wants_json()) {
            json_response([
                'ok'      => false,
                'code'    => 'csrf_invalid',
                'message' => 'انتهت صلاحية الجلسة أو رمز الحماية غير صالح — أعد تحميل الصفحة وحاول مجددًا.',
            ], 403);
        }

        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>طلب مرفوض</title></head>'
            . '<body style="font-family: system-ui, sans-serif; text-align: center; padding: 4rem;">'
            . '<h1>طلب مرفوض (403)</h1>'
            . '<p>رمز الحماية CSRF غير صالح أو انتهت جلستك. يرجى العودة والمحاولة مرة أخرى.</p>'
            . '<p><a href="javascript:history.back()">العودة للخلف</a></p>'
            . '</body></html>';
        exit;
    }
}
