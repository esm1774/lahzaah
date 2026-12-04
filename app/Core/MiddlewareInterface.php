<?php

declare(strict_types=1);

namespace Lahdha\Core;

/**
 * عقد وسيطة (Middleware) — تُستدعى قبل وصول الطلب للمتحكّم.
 */
interface MiddlewareInterface
{
    /** يمكنها التوجيه أو إنهاء الطلب بـ exit — وإلا تُتابع للتحكّم. */
    public function handle(): void;
}
