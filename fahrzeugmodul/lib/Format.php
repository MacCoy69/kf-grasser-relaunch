<?php
declare(strict_types=1);

// Anzeigeformate für Fahrzeugdaten.
final class Format
{
    public static function titel(array $f): string
    {
        if (!empty($f['eigener_titel'])) {
            return $f['eigener_titel'];
        }
        $teile = [$f['marke'], $f['modell']];
        // modellbeschreibung beginnt oft schon mit dem Modell ("911 Carrera 4S")
        if ($f['modellbeschreibung'] !== '' && !str_starts_with(mb_strtolower($f['modellbeschreibung']), mb_strtolower((string) $f['modell']))) {
            $teile[] = $f['modellbeschreibung'];
        } elseif ($f['modellbeschreibung'] !== '') {
            $teile = [$f['marke'], $f['modellbeschreibung']];
        }
        return trim(implode(' ', array_filter($teile)));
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
