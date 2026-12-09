<?php
declare(strict_types=1);

// Abgleich von der Kommandozeile: php fahrzeugmodul/abgleich.php
// Nur Seiten neu erzeugen:        php fahrzeugmodul/abgleich.php --nur-seiten
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/bootstrap.php';

if (in_array('--nur-seiten', $argv, true)) {
    Seitengenerator::alles();
    echo "Seiten neu erzeugt.\n";
    exit(0);
}

$ergebnis = Abgleich::lauf('cli');
echo ($ergebnis['erfolgreich'] ? 'OK: ' : 'FEHLER: ') . $ergebnis['meldung'] . "\n";
exit($ergebnis['erfolgreich'] ? 0 : 1);
