<?php
declare(strict_types=1);

// Speichert ein Fahrzeugbild als WebP in mehreren Breiten unter
// <webroot>/fahrzeuge/bilder/<fahrzeug-id>/<basis>-<breite>.webp
final class Bilder
{
    public const BREITEN = [480, 960, 1600];

    public static function ordner(int $fahrzeugId): string
    {
        return fm_config()['webroot'] . '/fahrzeuge/bilder/' . $fahrzeugId;
    }

    /** Öffentlicher Pfad relativ zum Ordner fahrzeuge/ */
    public static function pfad(int $fahrzeugId, string $basis, int $breite): string
    {
        return 'bilder/' . $fahrzeugId . '/' . $basis . '-' . $breite . '.webp';
    }

    /** @return array{breite:int,hoehe:int} */
    public static function speichere(string $rohdaten, int $fahrzeugId, string $basis): array
    {
        $bild = @imagecreatefromstring($rohdaten);
        if ($bild === false) {
            throw new RuntimeException('Bild konnte nicht gelesen werden');
        }
        $ordner = self::ordner($fahrzeugId);
        if (!is_dir($ordner)) {
            mkdir($ordner, 0755, true);
        }
        $w = imagesx($bild);
        $h = imagesy($bild);
        foreach (self::BREITEN as $ziel) {
            $breite = min($ziel, $w);
            $hoehe = (int) round($h * $breite / $w);
            $klein = imagecreatetruecolor($breite, $hoehe);
            imagecopyresampled($klein, $bild, 0, 0, 0, 0, $breite, $hoehe, $w, $h);
            imagewebp($klein, $ordner . '/' . $basis . '-' . $ziel . '.webp', 80);
        }
        return ['breite' => $w, 'hoehe' => $h];
    }

    public static function loesche(int $fahrzeugId, string $basis): void
    {
        foreach (self::BREITEN as $breite) {
            @unlink(self::ordner($fahrzeugId) . '/' . $basis . '-' . $breite . '.webp');
        }
    }
}
