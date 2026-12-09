<?php
declare(strict_types=1);

// Meldet Störungen des Abgleichs per E-Mail: einmal, sobald die eingestellte
// Zahl an Fehlversuchen in Folge erreicht ist, danach höchstens einmal am Tag.
final class Ueberwachung
{
    public static function fehlversucheInFolge(): int
    {
        $db = fm_db();
        $letzterErfolg = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM abgleiche WHERE erfolgreich = 1')->fetchColumn();
        return (int) $db->query("SELECT COUNT(*) FROM abgleiche WHERE erfolgreich = 0 AND ende IS NOT NULL AND id > $letzterErfolg")->fetchColumn();
    }

    public static function nachFehler(): void
    {
        $c = fm_config();
        $empfaenger = trim((string) ($c['stoerung_an'] ?? ''));
        $schwelle = (int) ($c['stoerung_ab_fehlversuchen'] ?? 3);
        $anzahl = self::fehlversucheInFolge();
        if ($empfaenger === '' || $anzahl < $schwelle) {
            return;
        }
        $zuletzt = Datenbank::einstellung('stoerung_gemeldet');
        if ($zuletzt !== null && strtotime($zuletzt) > time() - 86400) {
            return;
        }
        $letzte = fm_db()->query('SELECT beginn, meldung FROM abgleiche WHERE erfolgreich = 0 ORDER BY id DESC LIMIT 1')->fetch();
        $text = "Der Fahrzeugabgleich von kfz-grasser.de ist $anzahl-mal in Folge fehlgeschlagen.\n\n"
            . "Letzter Versuch: {$letzte['beginn']}\nFehler: {$letzte['meldung']}\n\n"
            . "Die Website zeigt weiter den letzten erfolgreichen Stand.\n";
        if (Mailer::sende($empfaenger, 'Störung Fahrzeugabgleich kfz-grasser.de', $text)) {
            Datenbank::setzeEinstellung('stoerung_gemeldet', date('Y-m-d H:i:s'));
        }
    }

    /** Für den Admin: Zustand der Datenübernahme in einem Satz. */
    public static function zustand(): array
    {
        $db = fm_db();
        $letzter = $db->query('SELECT * FROM abgleiche WHERE ende IS NOT NULL ORDER BY id DESC LIMIT 1')->fetch() ?: null;
        $erfolg = $db->query('SELECT ende FROM abgleiche WHERE erfolgreich = 1 ORDER BY id DESC LIMIT 1')->fetchColumn() ?: null;
        return [
            'letzter' => $letzter,
            'letzter_erfolg' => $erfolg,
            'fehlversuche' => self::fehlversucheInFolge(),
        ];
    }
}
