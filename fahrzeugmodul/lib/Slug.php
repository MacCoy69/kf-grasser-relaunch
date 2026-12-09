<?php
declare(strict_types=1);

final class Slug
{
    public static function aus(string ...$teile): string
    {
        $text = mb_strtolower(implode(' ', array_filter($teile)));
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e']);
        $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim(substr($text, 0, 80), '-') ?: 'fahrzeug';
    }

    /** Liefert einen freien Slug; belegte bekommen -2, -3 … */
    public static function frei(string $wunsch, ?int $eigeneId = null): string
    {
        $db = fm_db();
        $kandidat = $wunsch;
        for ($n = 2; ; $n++) {
            $st = $db->prepare('SELECT id FROM fahrzeuge WHERE slug = ? UNION SELECT fahrzeug_id FROM slug_historie WHERE alter_slug = ?');
            $st->execute([$kandidat, $kandidat]);
            $belegt = $st->fetchColumn();
            if ($belegt === false || (int) $belegt === $eigeneId) {
                return $kandidat;
            }
            $kandidat = $wunsch . '-' . $n;
        }
    }

    /** Ändert den Slug eines Fahrzeugs und merkt sich den alten für die Weiterleitung. */
    public static function aendere(int $fahrzeugId, string $neu): string
    {
        $db = fm_db();
        $alt = (string) $db->query('SELECT slug FROM fahrzeuge WHERE id = ' . $fahrzeugId)->fetchColumn();
        $neu = self::frei(self::aus($neu), $fahrzeugId);
        if ($neu === $alt) {
            return $alt;
        }
        $db->prepare('DELETE FROM slug_historie WHERE alter_slug = ?')->execute([$neu]);
        $db->prepare('INSERT OR REPLACE INTO slug_historie (alter_slug, fahrzeug_id) VALUES (?, ?)')->execute([$alt, $fahrzeugId]);
        $db->prepare('UPDATE fahrzeuge SET slug = ? WHERE id = ?')->execute([$neu, $fahrzeugId]);
        return $neu;
    }
}
