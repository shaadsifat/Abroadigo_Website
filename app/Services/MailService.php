<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;

/**
 * Sends email over SMTP (settings → Email/SMTP) with PHPMailer when it is
 * installed and SMTP is configured. Otherwise the message is written to
 * storage/logs/mail-YYYY-MM-DD.log so nothing is lost in local development.
 */
final class MailService
{
    public static function send(string $to, string $subject, string $html, ?string $text = null): bool
    {
        $text ??= trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], "\n", $html))));
        $host = (string) setting('email.smtp_host', '');

        if ($host !== '' && class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->Port = (int) setting('email.smtp_port', 587);
                $mail->SMTPAuth = (string) setting('email.smtp_user', '') !== '';
                $mail->Username = (string) setting('email.smtp_user', '');
                $mail->Password = (string) setting('email.smtp_pass', '');
                $enc = (string) setting('email.smtp_encryption', 'tls');
                $mail->SMTPSecure = $enc === 'none' ? '' : $enc;
                $mail->CharSet = 'UTF-8';
                $mail->setFrom((string) setting('email.from_email', 'no-reply@abroadigo.com'), (string) setting('email.from_name', 'Abroadigo Education'));
                $mail->addAddress($to);
                $mail->Subject = $subject;
                $mail->isHTML(true);
                $mail->Body = $html;
                $mail->AltBody = $text;
                $mail->send();
                return true;
            } catch (\Throwable $e) {
                Logger::error('Mail failed: ' . $e->getMessage(), ['to' => $to, 'subject' => $subject]);
                return false;
            }
        }

        Logger::write('info', "To: $to | Subject: $subject\n$text\n", [], 'mail');
        return true;
    }
}
