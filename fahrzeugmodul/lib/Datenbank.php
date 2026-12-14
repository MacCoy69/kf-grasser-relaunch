<?php
declare(strict_types=1);

// Datenmodell des Fahrzeugmoduls. Jede Änderung als neue Version anhängen.
final class Datenbank
{
    private const VERSIONEN = [
        1 => [
            "CREATE TABLE fahrzeuge (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                quelle TEXT NOT NULL DEFAULT 'mobilede',          -- 'mobilede' | 'manuell'
                mobile_id TEXT UNIQUE,                             -- mobileAdId
                interne_nummer TEXT,
                status TEXT NOT NULL DEFAULT 'aktiv',              -- 'aktiv' | 'verkauft'
                marke TEXT NOT NULL DEFAULT '',
                modell TEXT NOT NULL DEFAULT '',
                modellbeschreibung TEXT NOT NULL DEFAULT '',
                zustand TEXT,
                kategorie TEXT,
                erstzulassung TEXT,                                -- 'YYYY-MM'
                kilometer INTEGER,
                leistung_kw INTEGER,
                hubraum INTEGER,
                kraftstoff TEXT,
                getriebe TEXT,
                farbe TEXT,
                herstellerfarbe TEXT,
                innenausstattung TEXT,
                tueren TEXT,
                sitze INTEGER,
                vorbesitzer INTEGER,
                preis_brutto INTEGER,                              -- ganze Euro
                mwst_satz REAL,                                    -- NULL = nicht ausweisbar
                beschreibung TEXT,                                 -- Text von mobile.de
                ausstattung TEXT NOT NULL DEFAULT '[]',            -- JSON-Liste
                verbrauch TEXT NOT NULL DEFAULT '{}',              -- JSON (Pkw-EnVKV)
                rohdaten TEXT,                                     -- letzte Antwort von mobile.de
                quelle_geaendert TEXT,                             -- modificationDate bei mobile.de
                -- Darstellung, nur im Admin gepflegt
                eigener_titel TEXT,
                eigener_text TEXT,
                sortierung INTEGER NOT NULL DEFAULT 0,
                hervorgehoben INTEGER NOT NULL DEFAULT 0,
                ausgeblendet INTEGER NOT NULL DEFAULT 0,
                titelbild_id INTEGER,
                slug TEXT NOT NULL UNIQUE,
                angelegt TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                geaendert TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                verkauft_am TEXT
            )",
            "CREATE TABLE bilder (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fahrzeug_id INTEGER NOT NULL REFERENCES fahrzeuge(id) ON DELETE CASCADE,
                quelle_schluessel TEXT,                            -- Bild-Hash bzw. URL bei mobile.de
                datei TEXT NOT NULL,                               -- Basisname ohne Breite/Endung
                breite INTEGER,
                hoehe INTEGER,
                position INTEGER NOT NULL DEFAULT 0,
                ausgeblendet INTEGER NOT NULL DEFAULT 0,
                bei_quelle_entfernt INTEGER NOT NULL DEFAULT 0,
                angelegt TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                UNIQUE (fahrzeug_id, quelle_schluessel)
            )",
            "CREATE TABLE slug_historie (
                alter_slug TEXT PRIMARY KEY,
                fahrzeug_id INTEGER NOT NULL REFERENCES fahrzeuge(id) ON DELETE CASCADE
            )",
            "CREATE TABLE abgleiche (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                beginn TEXT NOT NULL,
                ende TEXT,
                erfolgreich INTEGER NOT NULL DEFAULT 0,
                ausloeser TEXT,                                    -- 'cron' | 'admin' | 'cli'
                neu INTEGER DEFAULT 0,
                geaendert INTEGER DEFAULT 0,
                verkauft INTEGER DEFAULT 0,
                bilder_neu INTEGER DEFAULT 0,
                meldung TEXT
            )",
            "CREATE TABLE einstellungen (
                schluessel TEXT PRIMARY KEY,
                wert TEXT
            )",
            "CREATE INDEX idx_fahrzeuge_status ON fahrzeuge(status, ausgeblendet, sortierung)",
            "CREATE INDEX idx_bilder_fahrzeug ON bilder(fahrzeug_id, position)",
        ],
        2 => [
            // Verkaufte Fahrzeuge im Abschnitt „Zuletzt verkauft“ zeigen (1) oder nicht (0).
            "ALTER TABLE fahrzeuge ADD COLUMN als_referenz INTEGER NOT NULL DEFAULT 1",
        ],
    ];

    public static function migriere(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_version (version INTEGER NOT NULL)');
        $aktuell = (int) $pdo->query('SELECT COALESCE(MAX(version), 0) FROM schema_version')->fetchColumn();
        foreach (self::VERSIONEN as $version => $befehle) {
            if ($version <= $aktuell) {
                continue;
            }
            $pdo->beginTransaction();
            foreach ($befehle as $sql) {
                $pdo->exec($sql);
            }
            $pdo->prepare('INSERT INTO schema_version (version) VALUES (?)')->execute([$version]);
            $pdo->commit();
        }
    }

    public static function einstellung(string $schluessel, ?string $standard = null): ?string
    {
        $st = fm_db()->prepare('SELECT wert FROM einstellungen WHERE schluessel = ?');
        $st->execute([$schluessel]);
        $wert = $st->fetchColumn();
        return $wert === false ? $standard : (string) $wert;
    }

    public static function setzeEinstellung(string $schluessel, ?string $wert): void
    {
        fm_db()->prepare('INSERT INTO einstellungen (schluessel, wert) VALUES (?, ?)
            ON CONFLICT(schluessel) DO UPDATE SET wert = excluded.wert')->execute([$schluessel, $wert]);
    }
}
