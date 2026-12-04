<?php

declare(strict_types=1);

namespace Lahdha\Middleware;

use Lahdha\Core\Auth;
use Lahdha\Core\MiddlewareInterface;
use Lahdha\Core\Session;

/**
 * حماية الصفحات الخاصة: يوجّه غير المسجّلين لصفحة الدخول.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        if (!Auth::check()) {
            Session::flash('error', 'يجب تسجيل الدخول للوصول إلى هذه الصفحة.');
            header('Location: ' . url('/login'), true, 302);
            exit;
        }
    }
}
