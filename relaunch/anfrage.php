<?php
declare(strict_types=1);

// Empfängt Kontakt- und Fahrzeuganfragen. Mit JavaScript kommt die Antwort als
// JSON zurück, ohne JavaScript als schlichte Bestätigungsseite.
require __DIR__ . '/../fahrzeugmodul/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kontakt.html', true, 303);
    exit;
}

$ergebnis = Anfrage::verarbeite($_POST, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));

if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($ergebnis['ok'] ? 200 : 422);
    echo json_encode($ergebnis, JSON_UNESCAPED_UNICODE);
    exit;
}

$zurueck = (string) ($_POST['zurueck'] ?? 'kontakt.html');
if (!preg_match('#^[a-z0-9/\-]+\.html$#', $zurueck)) {
    $zurueck = 'kontakt.html';
}
http_response_code($ergebnis['ok'] ? 200 : 422);
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $ergebnis['ok'] ? 'Vielen Dank' : 'Anfrage nicht gesendet' ?> | Grasser Cars</title>
<link rel="stylesheet" href="assets/stil.css">
</head>
<body>
<main class="block"><div class="innen" style="max-width:640px">
  <a href="index.html"><img src="img/logo-grasser.svg" width="160" height="59" alt="Grasser Cars Sales Services, zur Startseite"></a>
  <h1 style="margin:2rem 0 1rem"><?= $ergebnis['ok'] ? 'Vielen Dank' : 'Das hat nicht geklappt' ?></h1>
  <p class="lede"><?= e($ergebnis['meldung']) ?></p>
  <div class="cta-reihe" style="margin-top:1.5rem">
    <a class="knopf" href="<?= e($zurueck) ?>"><?= $ergebnis['ok'] ? 'Zurück' : 'Zurück zum Formular' ?></a>
    <a class="knopf zweit" href="tel:+49912795023">09127 95023</a>
  </div>
</div></main>
</body>
</html>
