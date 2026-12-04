<?php

declare(strict_types=1);

namespace Lahdha\Services;

use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

/**
 * إرسال البريد عبر PHPMailer —
 * في بيئة التطوير (MAIL_HOST=log) تُحفظ الرسائل في storage/logs/mail.log للاختبار.
 */
final class MailService
{
    public static function send(string $to, string $subject, string $htmlBody): bool
    {
        $host = (string) config('app.mail.host', '');

        if ($host === '' || $host === 'log') {
            return self::logToFile($to, $subject, $htmlBody);
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->SMTPAuth   = (string) config('app.mail.user', '') !== '';
            $mail->Username   = (string) config('app.mail.user', '');
            $mail->Password   = (string) config('app.mail.pass', '');
            $mail->Port       = (int) config('app.mail.port', 587);
            $mail->Timeout    = max(5, (int) config('app.mail.timeout', 20));
            $mail->CharSet    = 'UTF-8';

            $encryption = strtolower((string) config('app.mail.encryption', 'tls'));
            $mail->SMTPSecure = match ($encryption) {
                'ssl', 'smtps' => PHPMailer::ENCRYPTION_SMTPS,
                'none', ''     => '',
                default        => PHPMailer::ENCRYPTION_STARTTLS,
            };
            $mail->SMTPAutoTLS = $encryption !== 'none';

            $mail->setFrom(
                (string) config('app.mail.from.address', 'admin@lahzaah.com'),
                (string) config('app.mail.from.name', 'لحظة')
            );

            $replyTo = (string) config('app.mail.reply_to.address', '');
            if ($replyTo !== '') {
                $mail->addReplyTo($replyTo, (string) config('app.mail.reply_to.name', 'لحظة'));
            }

            // توقيع DKIM إن وُجد مفتاح خاص
            $dkimDomain = (string) config('app.mail.dkim.domain', '');
            $dkimPrivate = (string) config('app.mail.dkim.private', '');
            $dkimRelative = preg_replace('#^/?storage/#', '', $dkimPrivate) ?? $dkimPrivate;
            $dkimPath = $dkimPrivate !== '' ? (str_starts_with($dkimPrivate, '/') ? $dkimPrivate : BASE_PATH . '/storage/' . ltrim($dkimRelative, '/')) : '';

            if ($dkimDomain !== '' && $dkimPath !== '' && is_file($dkimPath)) {
                $mail->DKIM_domain = $dkimDomain;
                $mail->DKIM_selector = (string) config('app.mail.dkim.selector', 'lahdha');
                $mail->DKIM_private = $dkimPath;
                $mail->DKIM_passphrase = (string) config('app.mail.dkim.passphrase', '');
                $mail->DKIM_identity = (string) config('app.mail.from.address', '');
            }

            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;

            return $mail->send();
        } catch (Throwable $e) {
            $details = isset($mail) ? trim((string) $mail->ErrorInfo) : '';
            error_log('MailService: ' . $e->getMessage() . ($details !== '' ? ' | ' . $details : ''));
            return false;
        }
    }

    private static function logToFile(string $to, string $subject, string $htmlBody): bool
    {
        $line = sprintf(
            "[%s]\nTo: %s\nSubject: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            str_repeat('-', 60),
            $htmlBody
        );

        return error_log($line, 3, BASE_PATH . '/storage/logs/mail.log') !== false;
    }
}
