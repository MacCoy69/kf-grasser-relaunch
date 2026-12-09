<?php
declare(strict_types=1);

// Einstieg für den Cronjob bei All-Inkl. (ruft eine URL auf):
// https://www.kfz-grasser.de/system/abgleich.php?schluessel=<cron_schluessel>
require __DIR__ . '/../../fahrzeugmodul/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

$soll = (string) (fm_config()['cron_schluessel'] ?? '');
$ist = (string) ($_GET['schluessel'] ?? '');
if ($soll === '' || str_starts_with($soll, 'BITTE') || !hash_equals($soll, $ist)) {
    http_response_code(403);
    exit("Kein Zugriff.\n");
}

ignore_user_abort(true);
set_time_limit(300);
$ergebnis = Abgleich::lauf('cron');
http_response_code($ergebnis['erfolgreich'] ? 200 : 500);
echo ($ergebnis['erfolgreich'] ? 'OK: ' : 'FEHLER: ') . $ergebnis['meldung'] . "\n";
