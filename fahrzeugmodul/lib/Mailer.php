<?php
declare(strict_types=1);

// Schlichter Versand über PHP mail() (bei All-Inkl. vorhanden).
// Lokal ohne Mailserver landen die Nachrichten in daten/mails.log.
final class Mailer
{
    public static function sende(string $an, string $betreff, string $text, ?string $antwortAn = null): bool
    {
        $c = fm_config();
        $absender = $c['formular_absender'] ?? 'website@kfz-grasser.de';
        $kopf = [
            'From: Grasser Website <' . $absender . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        if ($antwortAn !== null && filter_var($antwortAn, FILTER_VALIDATE_EMAIL)) {
            $kopf[] = 'Reply-To: ' . $antwortAn;
        }
        $betreffKodiert = '=?UTF-8?B?' . base64_encode($betreff) . '?=';

        if (PHP_SAPI === 'cli-server' || getenv('FM_MAIL_LOG')) {
            file_put_contents(FM_DATEN . '/mails.log', "---\nAn: $an\nBetreff: $betreff\n" . implode("\n", $kopf) . "\n\n$text\n", FILE_APPEND);
            return true;
        }
        return mail($an, $betreffKodiert, $text, implode("\r\n", $kopf), '-f' . $absender);
    }
}
