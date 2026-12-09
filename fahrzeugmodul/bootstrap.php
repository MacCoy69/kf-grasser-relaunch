<?php
declare(strict_types=1);

// Gemeinsamer Einstieg für Abgleich, Generator und Admin.
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Berlin');

define('FM_ORDNER', __DIR__);
define('FM_DATEN', __DIR__ . '/daten');

spl_autoload_register(function (string $klasse): void {
    $datei = __DIR__ . '/lib/' . str_replace('\\', '/', $klasse) . '.php';
    if (is_file($datei)) {
        require $datei;
    }
});

function fm_config(): array
{
    static $config = null;
    if ($config === null) {
        $datei = __DIR__ . '/config.php';
        if (!is_file($datei)) {
            $datei = __DIR__ . '/config.beispiel.php';
        }
        $config = require $datei;
    }
    return $config;
}

function fm_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (!is_dir(FM_DATEN)) {
            mkdir(FM_DATEN, 0750, true);
        }
        $pdo = new PDO('sqlite:' . FM_DATEN . '/fahrzeuge.sqlite');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        Datenbank::migriere($pdo);
    }
    return $pdo;
}

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
