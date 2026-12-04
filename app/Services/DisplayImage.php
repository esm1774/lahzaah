<?php

declare(strict_types=1);

namespace Lahdha\Services;

/**
 * نسخ العرض المحسّنة من صور الضيوف.
 *
 * الأصل يبقى كما هو تمامًا (بلا ضغط أو إعادة ترميز) للتحميل والطباعة،
 * وهذه الخدمة تُنشئ نسخة مصغّرة تُعرض في المعرض/الجدار/«صوري» فقط.
 * تُولَّد مرة واحدة عند أول طلب ثم تُخزَّن.
 */
final class DisplayImage
{
    /** أحجام العرض المسموحة (أقصى عرض بالبكسل). */
    public const SIZES = [600, 1200, 1920];

    /** حدّ أمان لعدد بكسلات الأصل قبل فكّ الترميز في الذاكرة. */
    private const MAX_SOURCE_PIXELS = 60_000_000;

    /** جودة JPEG لنسخة العرض. */
    private const QUALITY = 82;

    /** المسار النسبي لنسخة العرض داخل storage/ (أو null إن تعذّر). */
    public static function ensure(string $storagePath, int $width): ?string
    {
        if (!in_array($width, self::SIZES, true)) {
            return null;
        }

        $source = BASE_PATH . '/storage/' . ltrim($storagePath, '/');
        if (!is_file($source)) {
            return null;
        }

        $relative = self::relativePath($storagePath, $width);
        $target = BASE_PATH . '/storage/' . $relative;

        if (is_file($target) && filesize($target) > 0) {
            return $relative;
        }

        $info = @getimagesize($source);
        if ($info === false) {
            return null;
        }

        [$srcWidth, $srcHeight] = $info;
        if ($srcWidth <= 0 || $srcHeight <= 0) {
            return null;
        }

        // حماية الذاكرة: الصور الضخمة تُقدَّم بأصلها بدل تعليق الخادم
        if ($srcWidth * $srcHeight > self::MAX_SOURCE_PIXELS) {
            return null;
        }

        // لا نكبّر الصور: إن كان الأصل أصغر من المقاس المطلوب نخدم الأصل نفسه
        if ($srcWidth <= $width) {
            return null;
        }

        $ratio = min(1, $width / $srcWidth);
        $dstWidth = max(1, (int) round($srcWidth * $ratio));
        $dstHeight = max(1, (int) round($srcHeight * $ratio));

        $data = @file_get_contents($source);
        if ($data === false) {
            return null;
        }

        $image = @imagecreatefromstring($data);
        if ($image === false) {
            return null;
        }

        $canvas = imagecreatetruecolor($dstWidth, $dstHeight);

        // خلفية بيضاء للصور ذات الشفافية (PNG/GIF/WebP)
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $dstWidth, $dstHeight, $white);

        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);

        $directory = dirname($target);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            imagedestroy($image);
            imagedestroy($canvas);
            return null;
        }

        imageinterlace($canvas, true);
        $saved = @imagejpeg($canvas, $target, self::QUALITY);

        imagedestroy($image);
        imagedestroy($canvas);

        if (!$saved) {
            return null;
        }

        @chmod($target, 0644);

        return $relative;
    }

    /** مسار نسخة العرض النسبي — «media/12/x.jpg» → «thumbs/12/x-1200.jpg». */
    public static function relativePath(string $storagePath, int $width): string
    {
        $clean = ltrim(str_replace('\\', '/', $storagePath), '/');
        $directory = dirname($clean);
        $directory = $directory === '.' ? '' : $directory . '/';

        $filename = pathinfo($clean, PATHINFO_FILENAME);

        return 'thumbs/' . $directory . $filename . '-' . $width . '.jpg';
    }
}
