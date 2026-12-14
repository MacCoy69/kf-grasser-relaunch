<?php
declare(strict_types=1);

// Änderungen aus dem Adminbereich. Jede Änderung erzeugt die Seiten neu.
final class Verwaltung
{
    public const KRAFTSTOFFE = ['Benzin', 'Diesel', 'Elektro', 'Hybrid (Benzin/Elektro)', 'Hybrid (Diesel/Elektro)', 'Autogas (LPG)', 'Erdgas (CNG)', 'Sonstige'];
    public const GETRIEBE = ['Schaltgetriebe', 'Automatik', 'Halbautomatik'];
    private const MAX_BILD_BYTES = 15 * 1024 * 1024;

    public static function fahrzeug(int $id): ?array
    {
        $st = fm_db()->prepare('SELECT * FROM fahrzeuge WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Reihenfolge innerhalb einer Statusgruppe ändern. */
    public static function verschiebe(int $id, string $richtung): void
    {
        $f = self::fahrzeug($id);
        if (!$f) {
            return;
        }
        $st = fm_db()->prepare('SELECT id FROM fahrzeuge WHERE status = ? ORDER BY hervorgehoben DESC, sortierung ASC, id DESC');
        $st->execute([$f['status']]);
        $ids = array_map('intval', array_column($st->fetchAll(), 'id'));
        $i = array_search($id, $ids, true);
        $j = $richtung === 'hoch' ? $i - 1 : $i + 1;
        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        // Hervorgehobene stehen immer oben: beim Tausch über die Grenze den Status mitnehmen.
        $nachbar = self::fahrzeug($ids[$i]);
        if ($nachbar && (int) $nachbar['hervorgehoben'] !== (int) $f['hervorgehoben']) {
            self::setze($id, 'hervorgehoben', (int) $nachbar['hervorgehoben']);
            self::setze($ids[$i], 'hervorgehoben', (int) $f['hervorgehoben']);
        }
        $up = fm_db()->prepare('UPDATE fahrzeuge SET sortierung = ? WHERE id = ?');
        foreach ($ids as $pos => $fid) {
            $up->execute([$pos, $fid]);
        }
    }

    public static function setze(int $id, string $feld, mixed $wert): void
    {
        $erlaubt = ['hervorgehoben', 'ausgeblendet', 'als_referenz', 'titelbild_id', 'eigener_titel', 'eigener_text', 'status'];
        if (!in_array($feld, $erlaubt, true)) {
            throw new InvalidArgumentException('Feld nicht erlaubt');
        }
        fm_db()->prepare("UPDATE fahrzeuge SET $feld = ? WHERE id = ?")->execute([$wert, $id]);
    }

    public static function speichereDarstellung(int $id, array $daten): void
    {
        $titel = trim((string) ($daten['eigener_titel'] ?? ''));
        $text = trim(str_replace("\r", '', (string) ($daten['eigener_text'] ?? '')));
        fm_db()->prepare("UPDATE fahrzeuge SET eigener_titel = ?, eigener_text = ?, hervorgehoben = ?, ausgeblendet = ?, geaendert = datetime('now','localtime') WHERE id = ?")
            ->execute([$titel !== '' ? mb_substr($titel, 0, 120) : null, $text !== '' ? $text : null,
                !empty($daten['hervorgehoben']) ? 1 : 0, !empty($daten['ausgeblendet']) ? 1 : 0, $id]);
        $slug = trim((string) ($daten['slug'] ?? ''));
        if ($slug !== '') {
            Slug::aendere($id, $slug);
        }
    }

    /** Daten eines manuell angelegten Fahrzeugs speichern. @return int id */
    public static function speichereManuell(?int $id, array $d): int
    {
        $zahl = fn($k) => ($d[$k] ?? '') === '' ? null : (int) preg_replace('/[^0-9]/', '', (string) $d[$k]);
        $dez = fn($k) => ($d[$k] ?? '') === '' ? null : (float) str_replace(',', '.', (string) $d[$k]);
        $text = fn($k, $max = 200) => ($t = trim((string) ($d[$k] ?? ''))) === '' ? null : mb_substr($t, 0, $max);

        $marke = $text('marke', 60) ?? '';
        $modell = $text('modell', 60) ?? '';
        if ($marke === '' || $modell === '') {
            throw new InvalidArgumentException('Marke und Modell sind Pflichtfelder.');
        }
        $ez = (string) ($d['erstzulassung'] ?? '');
        $werte = [
            'marke' => $marke,
            'modell' => $modell,
            'modellbeschreibung' => $text('modellbeschreibung', 120) ?? '',
            'zustand' => $text('zustand', 40),
            'erstzulassung' => preg_match('/^\d{4}-\d{2}$/', $ez) ? $ez : null,
            'kilometer' => $zahl('kilometer'),
            'leistung_kw' => $zahl('leistung_kw'),
            'hubraum' => $zahl('hubraum'),
            'kraftstoff' => in_array($d['kraftstoff'] ?? '', self::KRAFTSTOFFE, true) ? $d['kraftstoff'] : null,
            'getriebe' => in_array($d['getriebe'] ?? '', self::GETRIEBE, true) ? $d['getriebe'] : null,
            'farbe' => $text('farbe', 60),
            'innenausstattung' => $text('innenausstattung', 120),
            'vorbesitzer' => $zahl('vorbesitzer'),
            'preis_brutto' => $zahl('preis_brutto'),
            'mwst_satz' => !empty($d['mwst_ausweisbar']) ? 19.0 : null,
            'beschreibung' => $text('beschreibung', 20000),
            'ausstattung' => json_encode(array_values(array_filter(array_map('trim', explode("\n", (string) ($d['ausstattung'] ?? ''))))), JSON_UNESCAPED_UNICODE),
            'verbrauch' => json_encode(array_filter([
                'kombiniert' => $dez('verbrauch_kombiniert'),
                'einheit' => ($d['verbrauch_kombiniert'] ?? '') !== '' ? 'l/100 km' : null,
                'co2' => $dez('co2'),
                'co2_klasse' => $text('co2_klasse', 5),
            ], fn($w) => $w !== null), JSON_UNESCAPED_UNICODE),
            'interne_nummer' => $text('interne_nummer', 40),
        ];
        $db = fm_db();
        if ($id === null) {
            $werte['quelle'] = 'manuell';
            $werte['slug'] = Slug::frei(Slug::aus($marke, $modell, $werte['modellbeschreibung']));
            $werte['sortierung'] = (int) $db->query('SELECT COALESCE(MIN(sortierung), 0) - 1 FROM fahrzeuge')->fetchColumn();
            $spalten = array_keys($werte);
            $db->prepare('INSERT INTO fahrzeuge (' . implode(',', $spalten) . ') VALUES (' . implode(',', array_fill(0, count($spalten), '?')) . ')')
                ->execute(array_values($werte));
            return (int) $db->lastInsertId();
        }
        $setzen = implode(',', array_map(fn($f) => "$f = ?", array_keys($werte)));
        $db->prepare("UPDATE fahrzeuge SET $setzen, geaendert = datetime('now','localtime') WHERE id = ? AND quelle = 'manuell'")
            ->execute([...array_values($werte), $id]);
        return $id;
    }

    public static function loescheManuell(int $id): void
    {
        $f = self::fahrzeug($id);
        if (!$f || $f['quelle'] !== 'manuell') {
            throw new InvalidArgumentException('Nur manuell angelegte Fahrzeuge können gelöscht werden.');
        }
        foreach (glob(Bilder::ordner($id) . '/*') ?: [] as $datei) {
            unlink($datei);
        }
        @rmdir(Bilder::ordner($id));
        fm_db()->prepare('DELETE FROM fahrzeuge WHERE id = ?')->execute([$id]);
    }

    /** Bilder hochladen (nur für manuelle Fahrzeuge oder als Ergänzung). @return int Anzahl */
    public static function ladeBilderHoch(int $id, array $dateien): int
    {
        $anzahl = 0;
        $namen = (array) ($dateien['tmp_name'] ?? []);
        foreach ($namen as $i => $tmp) {
            if (($dateien['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                continue;
            }
            if (filesize($tmp) > self::MAX_BILD_BYTES) {
                throw new InvalidArgumentException('Ein Bild ist größer als 15 MB.');
            }
            $roh = (string) file_get_contents($tmp);
            $info = @getimagesizefromstring($roh);
            if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                throw new InvalidArgumentException('Nur JPEG, PNG oder WebP.');
            }
            $schluessel = 'manuell:' . sha1($roh);
            $basis = substr(sha1($schluessel), 0, 12);
            $masse = Bilder::speichere($roh, $id, $basis);
            $pos = (int) fm_db()->query('SELECT COALESCE(MAX(position), -1) + 1 FROM bilder WHERE fahrzeug_id = ' . $id)->fetchColumn();
            fm_db()->prepare('INSERT OR IGNORE INTO bilder (fahrzeug_id, quelle_schluessel, datei, breite, hoehe, position) VALUES (?,?,?,?,?,?)')
                ->execute([$id, $schluessel, $basis, $masse['breite'], $masse['hoehe'], $pos]);
            $anzahl++;
        }
        return $anzahl;
    }

    public static function bildAktion(int $fahrzeugId, int $bildId, string $tat): void
    {
        $db = fm_db();
        $st = $db->prepare('SELECT * FROM bilder WHERE id = ? AND fahrzeug_id = ?');
        $st->execute([$bildId, $fahrzeugId]);
        $bild = $st->fetch();
        if (!$bild) {
            return;
        }
        switch ($tat) {
            case 'titel':
                self::setze($fahrzeugId, 'titelbild_id', $bildId);
                $db->prepare('UPDATE bilder SET ausgeblendet = 0 WHERE id = ?')->execute([$bildId]);
                break;
            case 'ausblenden':
                $db->prepare('UPDATE bilder SET ausgeblendet = 1 - ausgeblendet WHERE id = ?')->execute([$bildId]);
                break;
            case 'hoch':
            case 'runter':
                $alle = $db->prepare('SELECT id FROM bilder WHERE fahrzeug_id = ? ORDER BY position, id');
                $alle->execute([$fahrzeugId]);
                $ids = array_map('intval', array_column($alle->fetchAll(), 'id'));
                $i = array_search($bildId, $ids, true);
                $j = $tat === 'hoch' ? $i - 1 : $i + 1;
                if ($i !== false && $j >= 0 && $j < count($ids)) {
                    [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                    $up = $db->prepare('UPDATE bilder SET position = ? WHERE id = ?');
                    foreach ($ids as $pos => $bid) {
                        $up->execute([$pos, $bid]);
                    }
                }
                break;
            case 'loeschen':
                if (!str_starts_with((string) $bild['quelle_schluessel'], 'manuell:')) {
                    throw new InvalidArgumentException('Bilder von mobile.de werden ausgeblendet, nicht gelöscht.');
                }
                Bilder::loesche($fahrzeugId, $bild['datei']);
                $db->prepare('DELETE FROM bilder WHERE id = ?')->execute([$bildId]);
                $db->prepare('UPDATE fahrzeuge SET titelbild_id = NULL WHERE id = ? AND titelbild_id = ?')->execute([$fahrzeugId, $bildId]);
                break;
        }
    }
}
