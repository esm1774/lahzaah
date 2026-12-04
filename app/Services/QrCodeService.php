<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

/**
 * توليد QR Code بصيغة PNG (بدون أي طلب خارجي).
 */
final class QrCodeService
{
    /**
     * توليد صورة PNG لرابط رفع الفعالية.
     */
    public static function png(string $data, int $size = 320): string
    {
        $qrCode = new QrCode(
            $data,
            new Encoding('UTF-8'),
            ErrorCorrectionLevel::Medium,
            $size,
            16,
            RoundBlockSizeMode::Margin,
            new Color(15, 23, 42),
            new Color(255, 255, 255)
        );

        $writer = new PngWriter();

        // مكتبة QR تُعلن معاملات nullable بشكل ضمني (Deprecation في PHP 8.4)
        // نكتم تحذيرات المكتبات حتى لا تفسد استجابة الصورة.
        $level = error_reporting(error_reporting() & ~E_DEPRECATED);

        try {
            $result = $writer->write($qrCode);
        } finally {
            error_reporting($level);
        }

        return $result->getString();
    }
}
