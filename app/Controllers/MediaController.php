<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Models\Media;
use Lahdha\Services\DisplayImage;
use Lahdha\Services\UploadService;

/**
 * تقديم ملفات الوسائط — عبر Controller لا عبر المسار المباشر.
 * لا يُقدَّم إلا الملف المقبول (approved)؛ الملفات المعلّقة أو المرفوضة غير مرئية.
 */
final class MediaController
{
    public function show(array $params = []): void
    {
        // لا حاجة للجلسة هنا — تحرير القفل يتيح تحميل الصور بالتوازي
        \Lahdha\Core\Session::close();

        $id = (int) ($params['id'] ?? 0);
        $media = $id > 0 ? Media::findApproved($id) : null;

        if ($media === null) {
            $this->missing();
            return;
        }

        $served = UploadService::stream(
            (string) $media['storage_path'],
            (string) $media['mime_type'],
            (string) ($media['original_filename'] ?? 'photo'),
            true
        );

        if (!$served) {
            $this->missing();
        }
    }

    /**
     * نسخة عرض محسّنة: /media/{id}/{width}.jpg — الأصل لا يُمسّ.
     */
    public function display(array $params = []): void
    {
        \Lahdha\Core\Session::close();

        $id = (int) ($params['id'] ?? 0);
        $width = (int) preg_replace('/\D/', '', (string) ($params['width'] ?? ''));

        if ($id <= 0 || !in_array($width, DisplayImage::SIZES, true)) {
            $this->missing();
            return;
        }

        $media = Media::findApproved($id);
        if ($media === null) {
            $this->missing();
            return;
        }

        $relative = DisplayImage::ensure((string) $media['storage_path'], $width);

        if ($relative === null) {
            // تعذّر التوليد — نخدم الأصل بدل إظهار صورة مكسورة
            if (!UploadService::stream(
                (string) $media['storage_path'],
                (string) $media['mime_type'],
                (string) ($media['original_filename'] ?? 'photo'),
                true
            )) {
                $this->missing();
            }
            return;
        }

        $absolute = BASE_PATH . '/storage/' . $relative;
        $mtime = (int) @filemtime($absolute);
        $size = (int) @filesize($absolute);

        header('Content-Type: image/jpeg');
        header('Content-Length: ' . $size);
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: "' . md5($relative . '|' . $mtime) . '"');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('X-Content-Type-Options: nosniff');

        readfile($absolute);
    }

    private function missing(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'الصورة غير متاحة.';
    }
}
