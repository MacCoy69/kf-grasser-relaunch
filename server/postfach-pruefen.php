<?php
// Fragt den Mailserver, ob info@ und website@grassercars.de Mails annehmen.
// Es wird nichts gesendet. Rueckgabe 0 = beide vorhanden.
$s = @fsockopen('w022a15a.kasserver.com', 25, $nr, $text, 8);
if (!$s) { echo "Mailserver nicht erreichbar: $text\n"; exit(1); }
stream_set_timeout($s, 8);
$antwort = function () use ($s) {
    do { $z = fgets($s); } while ($z !== false && ($z[3] ?? '') === '-');
    return trim((string) $z);
};
$antwort();
$fehler = 0;
foreach (['EHLO www.grassercars.de', 'MAIL FROM:<website@grassercars.de>', 'RCPT TO:<info@grassercars.de>', 'RCPT TO:<website@grassercars.de>', 'QUIT'] as $befehl) {
    fwrite($s, $befehl . "\r\n");
    $a = $antwort();
    if (str_starts_with($befehl, 'RCPT')) {
        $ok = str_starts_with($a, '250');
        $fehler += $ok ? 0 : 1;
        echo substr($befehl, 9, -1), $ok ? ": vorhanden\n" : ": FEHLT\n";
    }
}
exit($fehler ? 1 : 0);
