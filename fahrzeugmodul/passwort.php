<?php
declare(strict_types=1);

// Setzt das Passwort für den Adminbereich.
// Nur Hash anzeigen:            php fahrzeugmodul/passwort.php
// Direkt in config.php setzen:  php fahrzeugmodul/passwort.php --setzen
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

function frage(string $text): string
{
    fwrite(STDOUT, $text);
    system('stty -echo 2>/dev/null');
    $wert = trim((string) fgets(STDIN));
    system('stty echo 2>/dev/null');
    fwrite(STDOUT, "\n");
    return $wert;
}

$passwort = frage('Neues Passwort (mind. 12 Zeichen, Eingabe unsichtbar): ');
if (mb_strlen($passwort) < 12) {
    fwrite(STDERR, "Zu kurz, nichts geändert.\n");
    exit(1);
}
if (frage('Passwort wiederholen: ') !== $passwort) {
    fwrite(STDERR, "Die Eingaben stimmen nicht überein, nichts geändert.\n");
    exit(1);
}
$hash = password_hash($passwort, PASSWORD_DEFAULT);
if (!in_array('--setzen', $argv, true)) {
    echo $hash, "\n";
    exit(0);
}

$datei = __DIR__ . '/config.php';
$neu = preg_replace_callback("#('passwort_hash'\s*=>\s*)'[^']*'#", fn($t) => $t[1] . "'" . $hash . "'", (string) file_get_contents($datei), -1, $anzahl);
if ($anzahl !== 1 || file_put_contents($datei, $neu, LOCK_EX) === false) {
    fwrite(STDERR, "config.php konnte nicht geändert werden.\n");
    exit(1);
}
echo 'Passwort gesetzt. Benutzername: ', (require $datei)['admin']['benutzer'], "\n";
