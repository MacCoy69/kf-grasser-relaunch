<?php
declare(strict_types=1);

// Erzeugt den Passwort-Hash für config.php ('admin' => ['passwort_hash' => …]).
// Aufruf: php fahrzeugmodul/passwort.php   (Passwort wird verdeckt abgefragt)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
fwrite(STDOUT, 'Neues Passwort (mind. 12 Zeichen): ');
system('stty -echo 2>/dev/null');
$passwort = trim((string) fgets(STDIN));
system('stty echo 2>/dev/null');
fwrite(STDOUT, "\n");
if (mb_strlen($passwort) < 12) {
    fwrite(STDERR, "Zu kurz.\n");
    exit(1);
}
echo password_hash($passwort, PASSWORD_DEFAULT), "\n";
