<?php
declare(strict_types=1);

// Testquelle: liest Inserate im mobile.de-JSON-Format aus einer Datei und
// schickt sie durch dieselbe Abbildung wie der echte Abruf. Bilder werden aus
// lokalen Pfaden gelesen. Nur für Entwicklung und Vorführung.
final class BeispielQuelle implements Quelle
{
    public function __construct(private string $datei)
    {
    }

    public function name(): string
    {
        return 'Beispieldaten';
    }

    public function holeInserate(): array
    {
        $daten = json_decode((string) file_get_contents($this->datei), true);
        if (!is_array($daten)) {
            throw new RuntimeException('Beispieldaten nicht lesbar: ' . $this->datei);
        }
        return array_map([MobileDeAbbildung::class, 'normalisiere'], $daten['ads'] ?? []);
    }

    public function holeBild(string $url): string
    {
        $pfad = str_starts_with($url, 'lokal:')
            ? dirname(FM_ORDNER) . '/' . substr($url, 6)
            : $url;
        $inhalt = @file_get_contents($pfad);
        if ($inhalt === false) {
            throw new RuntimeException('Beispielbild fehlt: ' . $pfad);
        }
        return $inhalt;
    }
}
