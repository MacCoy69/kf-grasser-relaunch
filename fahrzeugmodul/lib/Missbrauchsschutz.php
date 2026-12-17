<?php
declare(strict_types=1);

// Zählt Formularanfragen und Fehlanmeldungen je Anschluss. Die IP-Adresse wird
// nie im Klartext gespeichert, sondern nur als Hash mit geheimem Schlüssel.
// Der Abgleich (alle 30 Minuten) löscht abgelaufene Einträge.
final class Missbrauchsschutz
{
    private const MAX_ANFRAGEN_PRO_STUNDE = 8;
    private const MAX_FEHLVERSUCHE = 5;
    private const SPERRE_SEKUNDEN = 900;

    public static function kennung(string $ip): string
    {
        // IPv6-Anschlüsse haben ein ganzes /64-Netz, deshalb zählt nur das Netz.
        $roh = @inet_pton($ip);
        if ($roh !== false && strlen($roh) === 16) {
            $ip = bin2hex(substr($roh, 0, 8));
        }
        return substr(hash_hmac('sha256', $ip, (string) (fm_config()['cron_schluessel'] ?? '')), 0, 24);
    }

    public static function anfrageErlaubt(string $ip): bool
    {
        self::raeumeAuf();
        $schluessel = 'anfragen_' . date('YmdH') . '_' . self::kennung($ip);
        fm_db()->prepare("INSERT INTO einstellungen (schluessel, wert) VALUES (?, '1')
            ON CONFLICT(schluessel) DO UPDATE SET wert = CAST(wert AS INTEGER) + 1")->execute([$schluessel]);
        return (int) Datenbank::einstellung($schluessel, '0') <= self::MAX_ANFRAGEN_PRO_STUNDE;
    }

    /** Verbleibende Sperre in Sekunden, 0 = frei */
    public static function anmeldungGesperrt(string $ip): int
    {
        $eintrag = self::anmeldungen()[self::kennung($ip)] ?? null;
        return $eintrag ? max(0, (int) $eintrag['bis'] - time()) : 0;
    }

    public static function fehlanmeldung(string $ip): void
    {
        $alle = self::anmeldungen();
        $k = self::kennung($ip);
        $n = (int) ($alle[$k]['n'] ?? 0) + 1;
        $alle[$k] = $n >= self::MAX_FEHLVERSUCHE
            ? ['n' => 0, 'bis' => time() + self::SPERRE_SEKUNDEN, 'zuletzt' => time()]
            : ['n' => $n, 'bis' => 0, 'zuletzt' => time()];
        Datenbank::setzeEinstellung('login_sperren', (string) json_encode($alle));
    }

    public static function anmeldungErfolgreich(string $ip): void
    {
        $alle = self::anmeldungen();
        unset($alle[self::kennung($ip)]);
        Datenbank::setzeEinstellung('login_sperren', (string) json_encode($alle));
    }

    public static function raeumeAuf(): void
    {
        fm_db()->prepare("DELETE FROM einstellungen WHERE schluessel LIKE 'anfragen\\_%' ESCAPE '\\' AND schluessel NOT LIKE ?")
            ->execute(['anfragen_' . date('YmdH') . '_%']);
        Datenbank::setzeEinstellung('login_sperren', (string) json_encode(self::anmeldungen()));
    }

    /** Nur Einträge der letzten Stunde. */
    private static function anmeldungen(): array
    {
        $alle = json_decode((string) Datenbank::einstellung('login_sperren', '{}'), true) ?: [];
        return array_filter($alle, fn($e) => (int) ($e['zuletzt'] ?? 0) > time() - 3600);
    }
}
