<?php
declare(strict_types=1);

// Anzeigeformate für Fahrzeugdaten.
final class Format
{
    // Verkaufskürzel aus mobile.de-Titeln, die auf der Website nicht in die Überschrift gehören.
    private const KUERZEL = ['BRD', 'DE', 'TOP', 'KLAPPE', 'SCHECKHEFT', 'UNFALLFREI', 'NEUWERTIG', 'APPROVED',
        'GUTER', 'ZUSTAND', 'TÜV', 'NEU', 'DEUTSCH', 'ERSTLACK', 'GEPFLEGT', 'GARANTIE', 'SCHALTER', 'VOLL'];
    private const ELFER_GENERATIONEN = ['964', '993', '996', '997', '991', '992'];

    public static function titel(array $f): string
    {
        if (!empty($f['eigener_titel'])) {
            return $f['eigener_titel'];
        }
        $marke = trim((string) $f['marke']);
        $modell = trim((string) $f['modell']);
        $beschreibung = self::bereinige((string) $f['modellbeschreibung']);
        // mobile.de liefert oft "991 911 Carrera S": Generation vorne doppelt.
        if ($modell !== '' && preg_match('/^' . preg_quote($modell, '/') . '\s+911\b/u', $beschreibung)) {
            $beschreibung = trim(substr($beschreibung, strlen($modell)));
        }

        // Porsche 996 + "911 Carrera 2 Coupé" -> "Porsche 911 Carrera 2 Coupé (996)"
        if (strcasecmp($marke, 'Porsche') === 0 && in_array($modell, self::ELFER_GENERATIONEN, true)
            && preg_match('/^911\b\s*(.*)$/u', $beschreibung, $m)) {
            $rest = trim(preg_replace('/^' . $modell . '\b\s*/u', '', $m[1]));
            return trim("$marke 911 $rest") . " ($modell)";
        }
        $teile = [$marke, $modell];
        // Beschreibung beginnt oft schon mit dem Modell ("911 Carrera 4S")
        if ($beschreibung !== '' && str_starts_with(mb_strtolower($beschreibung), mb_strtolower($modell))) {
            $teile = [$marke, $beschreibung];
        } elseif ($beschreibung !== '') {
            $teile[] = $beschreibung;
        }
        return trim(implode(' ', array_filter($teile)));
    }

    /** Schneidet angehängte Verkaufskürzel ab ("… BRD-TOP-KLAPPE") und setzt "Coupé". */
    public static function bereinige(string $text): string
    {
        $behalten = [];
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $wort) {
            $teile = array_map(fn($t) => mb_strtoupper($t), explode('-', $wort));
            $istKuerzel = (count($teile) > 1 && array_intersect($teile, self::KUERZEL)) || in_array(mb_strtoupper($wort), ['BRD'], true);
            if ($istKuerzel) {
                break;
            }
            $behalten[] = $wort;
        }
        return preg_replace('/\bCoupe\b/u', 'Coupé', implode(' ', $behalten));
    }

    public static function preis(?int $euro): string
    {
        return $euro === null ? 'Preis auf Anfrage' : number_format($euro, 0, ',', '.') . ' €';
    }

    public static function km(?int $km): ?string
    {
        return $km === null ? null : number_format($km, 0, ',', '.') . ' km';
    }

    public static function ez(?string $ym): ?string
    {
        if (!$ym || !preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
            return null;
        }
        return $m[2] . '/' . $m[1];
    }

    public static function jahr(?string $ym): ?int
    {
        return $ym ? (int) substr($ym, 0, 4) : null;
    }

    public static function leistung(?int $kw): ?string
    {
        return $kw === null ? null : $kw . ' kW / ' . (int) round($kw * 1.35962) . ' PS';
    }

    public static function hubraum(?int $ccm): ?string
    {
        return $ccm === null ? null : number_format($ccm, 0, ',', '.') . ' cm³';
    }

    public static function dezimal(?float $z, int $stellen = 1): string
    {
        return number_format((float) $z, $stellen, ',', '.');
    }

    /** Absätze aus Klartext, sicher escaped. */
    public static function absaetze(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }
        $html = '';
        foreach (preg_split('/\n\s*\n/', str_replace("\r", '', $text)) as $absatz) {
            $html .= '<p>' . nl2br(e(trim($absatz)), false) . '</p>';
        }
        return $html;
    }
}
