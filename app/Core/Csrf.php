<?php

declare(strict_types=1);

namespace Lahdha\Core;

/**
 * حماية CSRF بـ Token في الجلسة + مقارنة آمنة hash_equals.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function verify(): bool
    {
        $sent = $_POST['_token'] ?? '';
        $known = (string) Session::get(self::KEY, '');

        return is_string($sent) && $known !== '' && hash_equals($known, $sent);
    }
}
