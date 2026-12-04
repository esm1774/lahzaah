<?php

declare(strict_types=1);

namespace Lahdha\Core;

use RuntimeException;

/**
 * عارض Views: ملفات PHP في resources/views مع دعم Layout.
 */
final class View
{
    private const VIEWS_PATH = BASE_PATH . '/resources/views';

    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $content = self::partial($view, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = self::VIEWS_PATH . '/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException('Layout غير موجود: ' . $layout);
        }

        extract($data, EXTR_SKIP);
        include $layoutFile;
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = self::VIEWS_PATH . '/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View غير موجود: ' . $view);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }
}
