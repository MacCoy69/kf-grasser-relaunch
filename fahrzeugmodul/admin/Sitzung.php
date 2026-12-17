<?php
declare(strict_types=1);

// Anmeldung, Sitzung und CSRF-Schutz für den Adminbereich.
final class Sitzung
{
    public static function starte(): void
    {
        $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('grasser_admin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/admin/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        // Nach 8 Stunden ohne Aktivität abmelden.
        if (!empty($_SESSION['angemeldet']) && time() - (int) ($_SESSION['aktiv'] ?? 0) > 28800) {
            self::abmelden();
            session_start();
        }
        $_SESSION['aktiv'] = time();
    }

    public static function angemeldet(): bool
    {
        return !empty($_SESSION['angemeldet']);
    }

    public static function csrf(): string
    {
        return (string) $_SESSION['csrf'];
    }

    public static function pruefeCsrf(): void
    {
        if (!hash_equals(self::csrf(), (string) ($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            exit('Sitzung abgelaufen. Bitte die Seite neu laden.');
        }
    }

    /** @return string|null Fehlermeldung oder null bei Erfolg */
    public static function anmelden(string $benutzer, string $passwort): ?string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt');
        $gesperrt = Missbrauchsschutz::anmeldungGesperrt($ip);
        if ($gesperrt > 0) {
            return 'Zu viele Fehlversuche. Bitte in ' . (int) ceil($gesperrt / 60) . ' Minuten erneut versuchen.';
        }

        $admin = fm_config()['admin'] ?? [];
        $hash = (string) ($admin['passwort_hash'] ?? '');
        // Passwort immer prüfen, damit die Antwortzeit den Benutzernamen nicht verrät.
        $passwortOk = password_verify($passwort, $hash !== '' ? $hash : password_hash('-', PASSWORD_DEFAULT));
        $ok = $hash !== '' && hash_equals((string) ($admin['benutzer'] ?? ''), $benutzer) && $passwortOk;

        if (!$ok) {
            usleep(600000);
            Missbrauchsschutz::fehlanmeldung($ip);
            return 'Benutzername oder Passwort falsch.';
        }

        Missbrauchsschutz::anmeldungErfolgreich($ip);
        session_regenerate_id(true);
        $_SESSION['angemeldet'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return null;
    }

    public static function abmelden(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function meldung(?string $text = null, string $art = 'ok'): ?array
    {
        if ($text !== null) {
            $_SESSION['meldung'] = ['text' => $text, 'art' => $art];
            return null;
        }
        $m = $_SESSION['meldung'] ?? null;
        unset($_SESSION['meldung']);
        return $m;
    }
}
