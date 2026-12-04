<?php

declare(strict_types=1);

namespace Lahdha\Services;

use finfo;

/**
 * رفع آمن للصور — كل الفحوصات تتم في الخادم:
 * الامتداد + MIME الحقيقي + Magic Bytes + getimagesize + الحجم.
 * تُحفظ الملفات خارج public بأسماء عشوائية (UUID).
 */
final class UploadService
{
    /**
     * فحص ملف مرفوع قبل حفظه.
     *
     * @param array<string, mixed> $file عنصر من $_FILES
     * @return array{ok: bool, error: ?string, mime: ?string, extension: ?string, width: ?int, height: ?int, size: int}
     */
    public static function inspect(array $file, int $maxMb): array
    {
        $result = [
            'ok'        => false,
            'error'     => null,
            'mime'      => null,
            'extension' => null,
            'width'     => null,
            'height'    => null,
            'size'      => 0,
        ];

        if (!isset($file['error']) || is_array($file['error'])) {
            $result['error'] = 'تعذّر استقبال الملف.';
            return $result;
        }

        $code = (int) $file['error'];
        if ($code !== UPLOAD_ERR_OK) {
            $result['error'] = match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'حجم الملف أكبر من الحد المسموح.',
                UPLOAD_ERR_NO_FILE   => 'لم يتم اختيار أي ملف.',
                UPLOAD_ERR_PARTIAL   => 'تم رفع الملف جزئيًا — أعد المحاولة من فضلك.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'تعذّر حفظ الملف على الخادم.',
                default               => 'حدث خطأ أثناء رفع الملف.',
            };
            return $result;
        }

        $size = (int) ($file['size'] ?? 0);
        $result['size'] = $size;

        if ($size <= 0) {
            $result['error'] = 'الملف فارغ.';
            return $result;
        }

        if ($size > $maxMb * 1024 * 1024) {
            $result['error'] = 'الحد الأقصى لحجم الصورة هو ' . $maxMb . ' ميجابايت.';
            return $result;
        }

        /** @var array<string, string> $allowed */
        $allowed = (array) config('upload.allowed', []);

        $originalName = (string) ($file['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $acceptedExtensions = self::acceptedExtensions();

        if (!in_array($extension, $acceptedExtensions, true)) {
            $result['error'] = 'نوع الملف غير مدعوم. الأنواع المسموحة: ' . implode('، ', $acceptedExtensions);
            return $result;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            $result['error'] = 'ملف الرفع غير صالح.';
            return $result;
        }

        // 1) MIME الحقيقي من محتوى الملف (لا من الامتداد)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        if (!isset($allowed[$mime])) {
            $result['error'] = 'محتوى الملف ليس من نوع صورة مدعوم.';
            return $result;
        }

        // 2) Magic Bytes — توقيع الملف نفسه
        if (!self::hasValidMagicBytes($tmpPath, $mime)) {
            $result['error'] = 'توقيع الملف غير صالح — تم رفض الملف.';
            return $result;
        }

        // 3) getimagesize — الملف صورة فعلية بأبعاد صحيحة
        $info = @getimagesize($tmpPath);
        if ($info === false || !isset($info['mime']) || (string) $info['mime'] !== $mime) {
            $result['error'] = 'الملف ليس صورة صالحة.';
            return $result;
        }

        $result['ok']        = true;
        $result['mime']      = $mime;
        $result['extension'] = $allowed[$mime];
        $result['width']     = (int) $info[0];
        $result['height']    = (int) $info[1];

        return $result;
    }

    /**
     * فحص + حفظ الصورة داخل مجلد التخزين خارج public.
     *
     * @param array<string, mixed> $file
     * @return array{ok: bool, error: ?string, path: ?string, mime: ?string, size: int, width: ?int, height: ?int}
     */
    public static function storeImage(array $file, string $folder, int $maxMb): array
    {
        $info = self::inspect($file, $maxMb);

        if (!$info['ok']) {
            return [
                'ok'     => false,
                'error'  => $info['error'],
                'path'   => null,
                'mime'   => null,
                'size'   => 0,
                'width'  => null,
                'height' => null,
                'hash'   => null,
            ];
        }

        // بصمة الملف قبل النقل — تُستخدم لمنع رفع نفس الصورة مرتين
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $hash = $tmpPath !== '' && is_file($tmpPath) ? (string) @hash_file('sha256', $tmpPath) : '';

        $filename = self::uuid() . '.' . $info['extension'];
        $relative = trim($folder, '/') . '/' . $filename;
        $absolute = self::absolutePath($relative);
        $directory = dirname($absolute);

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return [
                'ok'     => false,
                'error'  => 'تعذّر تجهيز مجلد التخزين.',
                'path'   => null,
                'mime'   => null,
                'size'   => 0,
                'width'  => null,
                'height' => null,
                'hash'   => null,
            ];
        }

        $moved = @move_uploaded_file($tmpPath, $absolute);
        if (!$moved) {
            $moved = @rename($tmpPath, $absolute);
        }
        if (!$moved) {
            return [
                'ok'     => false,
                'error'  => 'تعذّر حفظ الملف على الخادم.',
                'path'   => null,
                'mime'   => null,
                'size'   => 0,
                'width'  => null,
                'height' => null,
                'hash'   => null,
            ];
        }

        @chmod($absolute, 0644);

        return [
            'ok'     => true,
            'error'  => null,
            'path'   => $relative,
            'mime'   => $info['mime'],
            'size'   => $info['size'],
            'width'  => $info['width'],
            'height' => $info['height'],
            'hash'   => $hash === '' ? null : $hash,
        ];
    }

    /**
     * حفظ رسالة صوتية للضيف (WebM / OGG / MP3 / M4A) بعد التحقق الكامل.
     *
     * @return array{ok: bool, error: ?string, path: ?string, mime: ?string, ext: ?string, size: int}
     */
    public static function storeAudio(array $file, string $folder, int $maxMb): array
    {
        $fail = static fn (string $error): array => [
            'ok' => false, 'error' => $error, 'path' => null, 'mime' => null, 'ext' => null, 'size' => 0,
        ];

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return $fail('لم يتم استلام أي ملف صوتي.');
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return $fail('حجم الملف أكبر من الحد المسموح في الخادم.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            return $fail('تعذّر استلام الملف الصوتي — حاول مجددًا.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return $fail('الملف الصوتي غير متاح.');
        }

        $size = (int) @filesize($tmpPath);
        if ($size <= 0) {
            return $fail('الملف الصوتي فارغ.');
        }
        if ($size > $maxMb * 1024 * 1024) {
            return $fail('حجم الرسالة الصوتية يجب أن يكون أقل من ' . $maxMb . ' ميجابايت.');
        }

        /** @var array<string, string> $allowed */
        $allowed = (array) config('upload.audio_allowed', []);
        if ($allowed === []) {
            return $fail('الرسائل الصوتية غير مفعّلة حاليًا.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        // بعض المتصفحات تُبلّغ حاوية webm كفيديو أو octet-stream — نعتمد التوقيع.
        if (!isset($allowed[$mime])) {
            $mime = self::detectAudioMime($tmpPath) ?? '';
        }

        if (!isset($allowed[$mime])) {
            return $fail('صيغة الصوت غير مدعومة — استخدم التسجيل من المتصفح أو ملف WebM/OGG/MP3/M4A.');
        }

        $extension = $allowed[$mime];
        $filename = self::uuid() . '.' . $extension;
        $relative = trim($folder, '/') . '/' . $filename;
        $absolute = self::absolutePath($relative);
        $directory = dirname($absolute);

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return $fail('تعذّر تجهيز مجلد التخزين.');
        }

        $moved = @move_uploaded_file($tmpPath, $absolute);
        if (!$moved) {
            $moved = @rename($tmpPath, $absolute);
        }
        if (!$moved) {
            return $fail('تعذّر حفظ الملف الصوتي على الخادم.');
        }

        @chmod($absolute, 0644);

        return [
            'ok'    => true,
            'error' => null,
            'path'  => $relative,
            'mime'  => $mime,
            'ext'   => $extension,
            'size'  => $size,
        ];
    }

    /**
     * حفظ إيصال تحويل بنكي (صورة أو PDF) بعد التحقق.
     *
     * @return array{ok: bool, error: ?string, path: ?string, hash: ?string, mime: ?string, size: int}
     */
    public static function storeReceipt(array $file, string $folder, int $maxMb): array
    {
        $fail = static fn (string $error): array => [
            'ok' => false, 'error' => $error, 'path' => null, 'hash' => null, 'mime' => null, 'size' => 0,
        ];

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error !== UPLOAD_ERR_OK) {
            return $fail('تعذّر استلام الإيصال — أعد المحاولة.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            return $fail('ملف الإيصال غير متاح.');
        }

        $size = (int) @filesize($tmp);
        if ($size <= 0) {
            return $fail('الإيصال فارغ.');
        }
        if ($size > $maxMb * 1024 * 1024) {
            return $fail('حجم الإيصال يجب أن يكون أقل من ' . $maxMb . ' ميجابايت.');
        }

        $allowed = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);

        if (!isset($allowed[$mime])) {
            return $fail('صيغة الإيصال غير مدعومة — استخدم صورة JPG/PNG أو PDF.');
        }

        $handle = @fopen($tmp, 'rb');
        $head = $handle !== false ? (string) fread($handle, 8) : '';
        if ($handle !== false) {
            fclose($handle);
        }

        $signatureOk = match ($mime) {
            'image/jpeg'      => str_starts_with($head, "\xFF\xD8\xFF"),
            'image/png'       => str_starts_with($head, "\x89PNG"),
            'image/webp'      => str_starts_with($head, 'RIFF') && substr($head, 0, 4) === 'RIFF',
            'application/pdf' => str_starts_with($head, '%PDF-'),
            default           => false,
        };

        if (!$signatureOk) {
            return $fail('ملف الإيصال غير صالح.');
        }

        $extension = $allowed[$mime];
        $relative = trim($folder, '/') . '/' . self::uuid() . '.' . $extension;
        $absolute = self::absolutePath($relative);
        $directory = dirname($absolute);

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return $fail('تعذّر تجهيز مجلد الإيصالات.');
        }

        if (!@move_uploaded_file($tmp, $absolute) && !@rename($tmp, $absolute)) {
            return $fail('تعذّر حفظ الإيصال.');
        }

        @chmod($absolute, 0644);

        return [
            'ok'    => true,
            'error' => null,
            'path'  => $relative,
            'hash'  => hash_file('sha256', $absolute) ?: null,
            'mime'  => $mime,
            'size'  => $size,
        ];
    }

    /** اكتشاف نوع الصوت من التوقيع الثنائي (Magic Bytes). */
    private static function detectAudioMime(string $path): ?string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        $head = (string) fread($handle, 16);
        fclose($handle);

        if (str_starts_with($head, "\x1A\x45\xDF\xA3")) {
            return 'audio/webm';
        }
        if (str_starts_with($head, 'OggS')) {
            return 'audio/ogg';
        }
        if (str_starts_with($head, 'ID3')) {
            return 'audio/mpeg';
        }
        if (strlen($head) >= 2 && $head[0] === "\xFF" && (ord($head[1]) & 0xE0) === 0xE0) {
            return 'audio/mpeg';
        }
        if (strlen($head) >= 8 && substr($head, 4, 4) === 'ftyp') {
            return 'audio/mp4';
        }

        return null;
    }

    /**
     * امتدادات الإدخال المقبولة (المحفوظة + الإضافية المعرّفة في allowed_extensions).
     * تُدمج القائمتان حتى لا تختلفا عن بعضهما.
     *
     * @return list<string>
     */
    private static function acceptedExtensions(): array
    {
        /** @var array<string, string> $allowed */
        $allowed = (array) config('upload.allowed', []);
        /** @var array<string, list<string>> $extra */
        $extra = (array) config('upload.allowed_extensions', []);

        $extensions = [];

        foreach ($allowed as $mime => $stored) {
            $stored = strtolower(trim((string) $stored));
            if ($stored !== '') {
                $extensions[$stored] = true;
            }

            foreach ((array) ($extra[$mime] ?? []) as $ext) {
                $ext = strtolower(trim((string) $ext));
                if ($ext !== '') {
                    $extensions[$ext] = true;
                }
            }
        }

        return array_keys($extensions);
    }

    /** التوقيعات السحرية لكل نوع صورة مدعوم. */
    private static function hasValidMagicBytes(string $path, string $mime): bool
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        $head = (string) fread($handle, 16);
        fclose($handle);

        return match ($mime) {
            'image/jpeg' => str_starts_with($head, "\xFF\xD8\xFF"),
            'image/png'  => str_starts_with($head, "\x89PNG\r\n\x1a\n"),
            'image/gif'  => str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'),
            'image/webp' => str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP',
            default      => false,
        };
    }

    /** UUID v4 — اسم ملف عشوائي لا يعتمد على اسم المستخدم. */
    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0F) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /** المسار المطلق داخل مجلد التخزين (مع منع الخروج من الجذر). */
    public static function absolutePath(string $relative): string
    {
        $relative = str_replace('\\', '/', $relative);
        $relative = ltrim($relative, '/');

        if (str_contains($relative, '..')) {
            $relative = str_replace('..', '', $relative);
        }

        $root = rtrim((string) config('upload.root', BASE_PATH . '/storage'), '/');

        return $root . '/' . $relative;
    }

    /** حذف ملف مخزّن (يتجاهل الأخطاء). */
    public static function delete(?string $relative): void
    {
        if ($relative === null || trim($relative) === '') {
            return;
        }

        $absolute = self::absolutePath($relative);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /** هل الملف موجود داخل التخزين؟ */
    public static function exists(?string $relative): bool
    {
        if ($relative === null || trim($relative) === '') {
            return false;
        }

        return is_file(self::absolutePath($relative));
    }

    /**
     * تقديم ملف من مجلد التخزين مع ترويسات HTTP مناسبة.
     *
     * يُستخدم للمعرض العام (approved) ولوحة مراجعة المضيف (أي حالة).
     *
     * @param bool $cacheable هل يُسمح بالتخزين المؤقت (للملفات المعروضة للعامة)
     */
    public static function stream(string $relative, string $mime, string $original, bool $cacheable = true): bool
    {
        if (!self::exists($relative)) {
            return false;
        }

        $absolute = self::absolutePath($relative);
        $size = @filesize($absolute);

        if (!str_starts_with($mime, 'image/')) {
            $mime = 'application/octet-stream';
        }

        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
        $ascii = ($ascii === null || $ascii === '') ? 'photo' : substr($ascii, 0, 80);

        header('Content-Type: ' . $mime);
        if ($size !== false) {
            header('Content-Length: ' . $size);
        }
        header('Cache-Control: ' . ($cacheable ? 'public, max-age=31536000, immutable' : 'private, no-store'));
        if ($cacheable) {
            $mtime = (int) @filemtime($absolute);
            header('ETag: "' . md5($relative . '|' . $mtime) . '"');
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        }
        header('X-Content-Type-Options: nosniff');
        header(
            'Content-Disposition: inline; filename="' . $ascii . '"'
            . "; filename*=UTF-8''" . rawurlencode($original)
        );

        readfile($absolute);

        return true;
    }
}
