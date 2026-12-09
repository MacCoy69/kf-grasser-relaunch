<?php
declare(strict_types=1);

// Versand von Kontakt- und Fahrzeuganfragen an die Adresse aus config.php.
// Spam-Schutz: verstecktes Feld (Honeypot) und Begrenzung je IP-Adresse.
final class Anfrage
{
    private const MAX_PRO_STUNDE = 8;
    private const ANLIEGEN = ['Werkstatttermin', 'Porsche-Service', 'Oldtimer oder Youngtimer', 'Fahrzeug aus dem Bestand', 'Ankauf oder Inzahlungnahme', 'Bewerbung', 'Sonstiges'];

    /** @return array{ok:bool, meldung:string, felder?:array<int,string>} */
    public static function verarbeite(array $post, string $ip): array
    {
        // Bots füllen das versteckte Feld aus. Freundlich bestätigen, nichts senden.
        if (trim((string) ($post['website'] ?? '')) !== '') {
            return ['ok' => true, 'meldung' => 'Vielen Dank für Ihre Anfrage.'];
        }

        $name = self::zeile($post['name'] ?? '', 100);
        $email = self::zeile($post['email'] ?? '', 150);
        $telefon = self::zeile($post['telefon'] ?? '', 50);
        $anliegen = in_array($post['anliegen'] ?? '', self::ANLIEGEN, true) ? $post['anliegen'] : 'Sonstiges';
        $fahrzeug = self::zeile($post['fahrzeug'] ?? '', 200);
        $nachricht = trim(str_replace("\r", '', mb_substr((string) ($post['nachricht'] ?? ''), 0, 5000)));

        $fehlt = [];
        if ($name === '') {
            $fehlt[] = 'name';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fehlt[] = 'email';
        }
        if ($nachricht === '') {
            $fehlt[] = 'nachricht';
        }
        if (empty($post['datenschutz'])) {
            $fehlt[] = 'datenschutz';
        }
        if ($fehlt) {
            return ['ok' => false, 'meldung' => 'Bitte füllen Sie die markierten Felder aus.', 'felder' => $fehlt];
        }

        if (!self::imRahmen($ip)) {
            return ['ok' => false, 'meldung' => 'Zu viele Anfragen in kurzer Zeit. Bitte rufen Sie uns an: 09127 95023.'];
        }

        $betreff = 'Anfrage über die Website: ' . $anliegen . ($fahrzeug !== '' ? ' – ' . $fahrzeug : '');
        $text = "Neue Anfrage über kfz-grasser.de\n\n"
            . "Name: $name\nE-Mail: $email\n"
            . ($telefon !== '' ? "Telefon: $telefon\n" : '')
            . "Anliegen: $anliegen\n"
            . ($fahrzeug !== '' ? "Fahrzeug: $fahrzeug\n" : '')
            . "\nNachricht:\n$nachricht\n\n"
            . "---\nGesendet am " . date('d.m.Y \u\m H:i') . " Uhr. Einwilligung zur Datenverarbeitung erteilt.\n"
            . "Antworten Sie direkt auf diese E-Mail, um der anfragenden Person zu schreiben.\n";

        $an = (string) (fm_config()['formular_an'] ?? 'mail@kfz-grasser.de');
        if (!Mailer::sende($an, mb_substr($betreff, 0, 180), $text, $email)) {
            return ['ok' => false, 'meldung' => 'Die Nachricht konnte gerade nicht gesendet werden. Bitte schreiben Sie an mail@kfz-grasser.de oder rufen Sie an: 09127 95023.'];
        }
        return ['ok' => true, 'meldung' => 'Vielen Dank, Ihre Anfrage ist bei uns angekommen. Wir melden uns persönlich bei Ihnen.'];
    }

    private static function zeile(mixed $wert, int $max): string
    {
        // Keine Zeilenumbrüche in Einzeilern (verhindert Header-Injection).
        return trim(mb_substr(preg_replace('/[\r\n\t]+/', ' ', (string) $wert), 0, $max));
    }

    private static function imRahmen(string $ip): bool
    {
        $schluessel = 'anfragen_' . substr(hash('sha256', $ip . date('Y-m-d-H')), 0, 16);
        $anzahl = (int) Datenbank::einstellung($schluessel, '0');
        if ($anzahl >= self::MAX_PRO_STUNDE) {
            return false;
        }
        Datenbank::setzeEinstellung($schluessel, (string) ($anzahl + 1));
        // Alte Zähler gelegentlich aufräumen.
        if (random_int(1, 50) === 1) {
            fm_db()->exec("DELETE FROM einstellungen WHERE schluessel LIKE 'anfragen_%' AND rowid NOT IN (SELECT rowid FROM einstellungen WHERE schluessel LIKE 'anfragen_%' ORDER BY rowid DESC LIMIT 200)");
        }
        return true;
    }
}
