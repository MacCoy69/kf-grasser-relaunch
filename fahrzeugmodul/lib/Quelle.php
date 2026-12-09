<?php
declare(strict_types=1);

// Eine Quelle liefert den aktuellen Bestand als Liste normalisierter Inserate
// (Felder siehe MobileDeAbbildung::normalisiere). Wirft bei Störung eine Exception.
interface Quelle
{
    /** @return array<int, array<string, mixed>> */
    public function holeInserate(): array;

    /** Lädt ein Bild der Quelle herunter und gibt die Rohdaten zurück. */
    public function holeBild(string $url): string;

    public function name(): string;
}
