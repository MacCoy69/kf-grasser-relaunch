<?php
declare(strict_types=1);

// Gleicht den Bestand der Quelle (mobile.de) mit der eigenen Datenbank ab,
// übernimmt Bilder und erzeugt danach die öffentlichen Seiten neu.
final class Abgleich
{
    // Felder, die aus der Quelle kommen. Darstellungsfelder aus dem Admin
    // (eigener_titel, eigener_text, sortierung, hervorgehoben, ausgeblendet,
    // titelbild_id) fasst der Abgleich nie an.
    private const QUELLFELDER = [
        'interne_nummer', 'marke', 'modell', 'modellbeschreibung', 'zustand', 'kategorie',
        'erstzulassung', 'kilometer', 'leistung_kw', 'hubraum', 'kraftstoff', 'getriebe',
        'farbe', 'herstellerfarbe', 'innenausstattung', 'tueren', 'sitze', 'vorbesitzer',
        'preis_brutto', 'mwst_satz', 'beschreibung', 'ausstattung', 'verbrauch', 'rohdaten',
        'quelle_geaendert',
    ];

    public static function quelle(): Quelle
    {
        $c = fm_config();
        if (($c['quelle'] ?? 'beispiel') === 'startbestand') {
            return new BeispielQuelle(FM_ORDNER . '/startbestand/inserate.json', 'Startbestand (mobile.de-Händlerseite)');
        }
        if (($c['quelle'] ?? 'beispiel') === 'mobilede') {
            $m = $c['mobilede'];
            return new MobileDeQuelle($m['benutzer'], $m['passwort'], (string) $m['kundennummer'], $m['basis'] ?? 'https://services.mobile.de');
        }
        return new BeispielQuelle(FM_ORDNER . '/beispieldaten/inserate.json');
    }

    /** @return array<string, mixed> Ergebnis für Protokoll und Admin */
    public static function lauf(string $ausloeser, ?Quelle $quelle = null): array
    {
        $db = fm_db(); // legt auch den Datenordner an
        Missbrauchsschutz::raeumeAuf();
        $sperre = fopen(FM_DATEN . '/abgleich.lock', 'c');
        if (!$sperre) {
            return ['erfolgreich' => false, 'meldung' => 'Sperrdatei kann nicht angelegt werden.'];
        }
        if (!flock($sperre, LOCK_EX | LOCK_NB)) {
            fclose($sperre);
            return ['erfolgreich' => false, 'meldung' => 'Ein Abgleich läuft bereits.'];
        }

        $db->prepare('INSERT INTO abgleiche (beginn, ausloeser) VALUES (datetime(\'now\',\'localtime\'), ?)')->execute([$ausloeser]);
        $laufId = (int) $db->lastInsertId();
        $zaehler = ['neu' => 0, 'geaendert' => 0, 'unveraendert' => 0, 'verkauft' => 0, 'bilder_neu' => 0];

        try {
            $quelle ??= self::quelle();
            $inserate = $quelle->holeInserate();
            $aktive = (int) $db->query("SELECT COUNT(*) FROM fahrzeuge WHERE quelle = 'mobilede' AND status = 'aktiv'")->fetchColumn();
            if ($inserate === [] && $aktive > 0) {
                throw new RuntimeException("{$quelle->name()} lieferte keine Inserate, obwohl $aktive Fahrzeuge aktiv sind. Zur Sicherheit nichts geändert.");
            }

            $gesehen = [];
            // Rückwärts, damit neue Fahrzeuge oben landen und beim Erstimport
            // die Reihenfolge von mobile.de erhalten bleibt.
            foreach (array_reverse($inserate) as $inserat) {
                $gesehen[] = $inserat['mobile_id'];
                $ergebnis = self::uebernimm($inserat);
                $zaehler[$ergebnis]++;
                $id = self::idZu($inserat['mobile_id']);
                $zaehler['bilder_neu'] += self::bilderAbgleichen($id, $inserat['bilder'], $quelle);
            }

            // Was bei mobile.de nicht mehr steht, gilt als verkauft.
            $offen = $db->query("SELECT id, mobile_id FROM fahrzeuge WHERE quelle = 'mobilede' AND status = 'aktiv'")->fetchAll();
            foreach ($offen as $f) {
                if (!in_array($f['mobile_id'], $gesehen, true)) {
                    $db->prepare("UPDATE fahrzeuge SET status = 'verkauft', verkauft_am = datetime('now','localtime'), geaendert = datetime('now','localtime') WHERE id = ?")->execute([$f['id']]);
                    $zaehler['verkauft']++;
                }
            }

            Seitengenerator::alles();

            $meldung = sprintf('%d Inserate von %s: %d neu, %d geändert, %d verkauft, %d neue Bilder.',
                count($inserate), $quelle->name(), $zaehler['neu'], $zaehler['geaendert'], $zaehler['verkauft'], $zaehler['bilder_neu']);
            self::beende($laufId, true, $zaehler, $meldung);
            return ['erfolgreich' => true, 'meldung' => $meldung] + $zaehler;
        } catch (Throwable $fehler) {
            self::beende($laufId, false, $zaehler, $fehler->getMessage());
            Ueberwachung::nachFehler();
            return ['erfolgreich' => false, 'meldung' => $fehler->getMessage()] + $zaehler;
        } finally {
            flock($sperre, LOCK_UN);
            fclose($sperre);
        }
    }

    /** @return 'neu'|'geaendert'|'unveraendert' */
    private static function uebernimm(array $inserat): string
    {
        $db = fm_db();
        $werte = [];
        foreach (self::QUELLFELDER as $feld) {
            $wert = $inserat[$feld] ?? null;
            $werte[$feld] = is_array($wert) ? json_encode($wert, JSON_UNESCAPED_UNICODE) : $wert;
        }

        $st = $db->prepare('SELECT * FROM fahrzeuge WHERE mobile_id = ?');
        $st->execute([$inserat['mobile_id']]);
        $alt = $st->fetch();

        if ($alt === false) {
            $werte['mobile_id'] = $inserat['mobile_id'];
            $werte['quelle'] = 'mobilede';
            $werte['slug'] = Slug::frei(Slug::aus(Format::titel(['eigener_titel' => null] + $inserat)));
            $werte['sortierung'] = (int) $db->query('SELECT COALESCE(MIN(sortierung), 0) - 1 FROM fahrzeuge')->fetchColumn();
            $spalten = array_keys($werte);
            $db->prepare('INSERT INTO fahrzeuge (' . implode(',', $spalten) . ') VALUES (' . implode(',', array_fill(0, count($spalten), '?')) . ')')
                ->execute(array_values($werte));
            return 'neu';
        }

        $geaendert = $alt['status'] !== 'aktiv';
        foreach (self::QUELLFELDER as $feld) {
            if ($feld !== 'rohdaten' && (string) $alt[$feld] !== (string) $werte[$feld]) {
                $geaendert = true;
            }
        }
        $setzen = implode(',', array_map(fn($f) => "$f = ?", array_keys($werte)));
        $db->prepare("UPDATE fahrzeuge SET $setzen, status = 'aktiv', verkauft_am = NULL" .
            ($geaendert ? ", geaendert = datetime('now','localtime')" : '') . ' WHERE id = ?')
            ->execute([...array_values($werte), $alt['id']]);
        return $geaendert ? 'geaendert' : 'unveraendert';
    }

    private static function idZu(string $mobileId): int
    {
        $st = fm_db()->prepare('SELECT id FROM fahrzeuge WHERE mobile_id = ?');
        $st->execute([$mobileId]);
        return (int) $st->fetchColumn();
    }

    /** @param array<int, array{schluessel:string,url:string}> $bilder */
    private static function bilderAbgleichen(int $fahrzeugId, array $bilder, Quelle $quelle): int
    {
        $db = fm_db();
        $neu = 0;
        $schluessel = [];
        foreach ($bilder as $bild) {
            $schluessel[] = $bild['schluessel'];
            $st = $db->prepare('SELECT id FROM bilder WHERE fahrzeug_id = ? AND quelle_schluessel = ?');
            $st->execute([$fahrzeugId, $bild['schluessel']]);
            if ($st->fetchColumn() !== false) {
                $db->prepare('UPDATE bilder SET bei_quelle_entfernt = 0 WHERE fahrzeug_id = ? AND quelle_schluessel = ?')
                    ->execute([$fahrzeugId, $bild['schluessel']]);
                continue;
            }
            $basis = substr(sha1($bild['schluessel']), 0, 12);
            $masse = Bilder::speichere($quelle->holeBild($bild['url']), $fahrzeugId, $basis);
            $position = (int) $db->query('SELECT COALESCE(MAX(position), -1) + 1 FROM bilder WHERE fahrzeug_id = ' . $fahrzeugId)->fetchColumn();
            $db->prepare('INSERT INTO bilder (fahrzeug_id, quelle_schluessel, datei, breite, hoehe, position) VALUES (?,?,?,?,?,?)')
                ->execute([$fahrzeugId, $bild['schluessel'], $basis, $masse['breite'], $masse['hoehe'], $position]);
            $neu++;
        }
        // Bei mobile.de gelöschte Einzelbilder werden nicht mehr gezeigt, bleiben aber gespeichert.
        $alle = $db->prepare('SELECT id, quelle_schluessel FROM bilder WHERE fahrzeug_id = ? AND quelle_schluessel IS NOT NULL AND quelle_schluessel NOT LIKE \'manuell:%\'');
        $alle->execute([$fahrzeugId]);
        foreach ($alle->fetchAll() as $b) {
            if (!in_array($b['quelle_schluessel'], $schluessel, true)) {
                $db->prepare('UPDATE bilder SET bei_quelle_entfernt = 1 WHERE id = ?')->execute([$b['id']]);
            }
        }
        return $neu;
    }

    private static function beende(int $laufId, bool $ok, array $zaehler, string $meldung): void
    {
        fm_db()->prepare("UPDATE abgleiche SET ende = datetime('now','localtime'), erfolgreich = ?, neu = ?, geaendert = ?, verkauft = ?, bilder_neu = ?, meldung = ? WHERE id = ?")
            ->execute([$ok ? 1 : 0, $zaehler['neu'], $zaehler['geaendert'], $zaehler['verkauft'], $zaehler['bilder_neu'], mb_substr($meldung, 0, 2000), $laufId]);
    }
}
