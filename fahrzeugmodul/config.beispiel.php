<?php
// Vorlage. Kopieren nach config.php und ausfüllen. config.php wird nie eingecheckt.
return [
    // Wo die öffentliche Website liegt (Ordner relaunch/ bzw. Webroot bei All-Inkl.)
    'webroot' => dirname(__DIR__) . '/relaunch',

    // Öffentliche Basis-URL ohne Schrägstrich am Ende (für Canonical, Schema, Sitemap)
    'basis_url' => 'https://www.kfz-grasser.de',

    // Datenquelle: 'beispiel' (Testdaten), 'startbestand' (aus der Händlerseite übernommen) oder 'mobilede'
    'quelle' => 'beispiel',

    // Zugang zur mobile.de Search-API (im Händlerbereich von mobile.de anlegen)
    'mobilede' => [
        'benutzer' => '',
        'passwort' => '',
        'kundennummer' => '',      // mobile.de-Kundennummer des Händlers
        'basis' => 'https://services.mobile.de',
    ],

    // Geheimer Schlüssel für den Aufruf des Abgleichs per URL (Cronjob bei All-Inkl.)
    'cron_schluessel' => 'BITTE-LANGEN-ZUFALLSWERT-EINTRAGEN',

    // Admin-Zugang: Benutzername und Passwort-Hash (password_hash(), siehe Kurzanleitung)
    'admin' => [
        'benutzer' => 'fabian',
        'passwort_hash' => '',
    ],

    // Benachrichtigung bei Störungen des Abgleichs
    'stoerung_an' => '',           // E-Mail-Adresse der Agentur
    'stoerung_ab_fehlversuchen' => 3,

    // Formulare
    'formular_an' => 'mail@kfz-grasser.de',
    'formular_absender' => 'website@kfz-grasser.de',
];
