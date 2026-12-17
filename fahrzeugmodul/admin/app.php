<?php
declare(strict_types=1);

// Adminbereich: Steuerung der Darstellung, kein Dateneingabe-CMS (Angebot, Punkt 3).
require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/Sitzung.php';
require __DIR__ . '/Verwaltung.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

Sitzung::starte();
$seite = (string) ($_GET['seite'] ?? 'start');

function weiter(string $ziel = 'index.php'): never
{
    header('Location: ' . $ziel, true, 303);
    exit;
}

// ---------- Aktionen (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aktion = (string) ($_POST['aktion'] ?? '');

    if ($aktion === 'anmelden') {
        Sitzung::pruefeCsrf();
        $fehler = Sitzung::anmelden(trim((string) ($_POST['benutzer'] ?? '')), (string) ($_POST['passwort'] ?? ''));
        if ($fehler !== null) {
            Sitzung::meldung($fehler, 'fehler');
        }
        weiter();
    }
    if (!Sitzung::angemeldet()) {
        weiter();
    }
    Sitzung::pruefeCsrf();
    $id = (int) ($_POST['id'] ?? 0);
    $zurueck = $id > 0 ? 'index.php?seite=bearbeiten&id=' . $id : 'index.php';

    try {
        switch ($aktion) {
            case 'abmelden':
                Sitzung::abmelden();
                weiter();
            case 'abgleich':
                $r = Abgleich::lauf('admin');
                Sitzung::meldung($r['meldung'], $r['erfolgreich'] ? 'ok' : 'fehler');
                weiter();
            case 'verschieben':
                Verwaltung::verschiebe($id, (string) $_POST['richtung']);
                Seitengenerator::alles();
                weiter('index.php#f' . $id);
            case 'schalter':
                $feld = (string) $_POST['feld'];
                if (!in_array($feld, ['hervorgehoben', 'ausgeblendet', 'als_referenz'], true)) {
                    throw new InvalidArgumentException('Unbekannter Schalter');
                }
                $f = Verwaltung::fahrzeug($id);
                Verwaltung::setze($id, $feld, $f && (int) $f[$feld] === 1 ? 0 : 1);
                Seitengenerator::alles();
                weiter('index.php#f' . $id);
            case 'darstellung':
                Verwaltung::speichereDarstellung($id, $_POST);
                Seitengenerator::alles();
                Sitzung::meldung('Gespeichert. Die Website ist aktualisiert.');
                weiter($zurueck);
            case 'manuell':
                $neuId = Verwaltung::speichereManuell($id > 0 ? $id : null, $_POST);
                if (!empty($_FILES['bilder'])) {
                    Verwaltung::ladeBilderHoch($neuId, $_FILES['bilder']);
                }
                Seitengenerator::alles();
                Sitzung::meldung($id > 0 ? 'Fahrzeug gespeichert.' : 'Fahrzeug angelegt.');
                weiter('index.php?seite=bearbeiten&id=' . $neuId);
            case 'status':
                $f = Verwaltung::fahrzeug($id);
                if ($f && $f['quelle'] === 'manuell') {
                    $neu = $f['status'] === 'aktiv' ? 'verkauft' : 'aktiv';
                    fm_db()->prepare("UPDATE fahrzeuge SET status = ?, verkauft_am = CASE WHEN ? = 'verkauft' THEN datetime('now','localtime') ELSE NULL END WHERE id = ?")->execute([$neu, $neu, $id]);
                    Seitengenerator::alles();
                    Sitzung::meldung($neu === 'verkauft' ? 'Als verkauft markiert.' : 'Wieder im Bestand.');
                }
                weiter($zurueck);
            case 'bilder_hochladen':
                $n = Verwaltung::ladeBilderHoch($id, $_FILES['bilder'] ?? []);
                Seitengenerator::alles();
                Sitzung::meldung($n === 1 ? '1 Bild hinzugefügt.' : "$n Bilder hinzugefügt.");
                weiter($zurueck . '#bilder');
            case 'bild':
                Verwaltung::bildAktion($id, (int) $_POST['bild'], (string) $_POST['tat']);
                Seitengenerator::alles();
                weiter($zurueck . '#b' . (int) $_POST['bild']);
            case 'loeschen':
                Verwaltung::loescheManuell($id);
                Seitengenerator::alles();
                Sitzung::meldung('Fahrzeug gelöscht.');
                weiter();
        }
    } catch (Throwable $fehler) {
        Sitzung::meldung($fehler instanceof InvalidArgumentException ? $fehler->getMessage() : 'Fehler: ' . $fehler->getMessage(), 'fehler');
        weiter($zurueck);
    }
    weiter();
}

// ---------- Ansichten ----------
$csrf = '<input type="hidden" name="csrf" value="' . e(Sitzung::csrf()) . '">';
$meldung = Sitzung::meldung();

function knopf(string $aktion, string $text, array $felder = [], string $klasse = 'k-zweit', string $titel = '', string $bestaetigen = ''): string
{
    global $csrf;
    $versteckt = '';
    foreach ($felder as $k => $v) {
        $versteckt .= '<input type="hidden" name="' . e($k) . '" value="' . e((string) $v) . '">';
    }
    $rueckfrage = $bestaetigen !== '' ? ' data-bestaetigen="' . e($bestaetigen) . '"' : '';
    return '<form method="post" class="k-form"' . $rueckfrage . '>' . $csrf . '<input type="hidden" name="aktion" value="' . e($aktion) . '">' . $versteckt
        . '<button class="' . e($klasse) . '" type="submit"' . ($titel ? ' title="' . e($titel) . '" aria-label="' . e($titel) . '"' : '') . '>' . $text . '</button></form>';
}

function vorschaubild(array $f): string
{
    $bilder = Seitengenerator::bilderVon($f);
    if (!$bilder) {
        return '<span class="a-ohnebild">ohne Bild</span>';
    }
    return '<img src="../fahrzeuge/' . e(Bilder::pfad((int) $f['id'], $bilder[0]['datei'], 480)) . '" alt="" width="96" height="72">';
}

ob_start();

if (!Sitzung::angemeldet()) {
    $titel = 'Anmelden';
    ?>
    <section class="a-anmelden">
      <h1>Fahrzeuge verwalten</h1>
      <p class="a-matt">Grasser Cars · Adminbereich</p>
      <?php if (empty(fm_config()['admin']['passwort_hash'])): ?>
        <p class="a-meldung fehler">Es ist noch kein Passwort eingerichtet (config.php).</p>
      <?php endif; ?>
      <form method="post" class="a-karte a-formular">
        <?= $csrf ?><input type="hidden" name="aktion" value="anmelden">
        <label for="benutzer">Benutzername</label>
        <input id="benutzer" name="benutzer" autocomplete="username" required autofocus>
        <label for="passwort">Passwort</label>
        <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
        <button class="k-haupt" type="submit">Anmelden</button>
      </form>
    </section>
    <?php
} elseif ($seite === 'anleitung') {
    $titel = 'Kurzanleitung';
    require __DIR__ . '/anleitung.php';
} elseif ($seite === 'bearbeiten' || $seite === 'neu') {
    $f = $seite === 'neu' ? null : Verwaltung::fahrzeug((int) ($_GET['id'] ?? 0));
    if ($seite === 'bearbeiten' && !$f) {
        weiter();
    }
    $manuell = $f === null || $f['quelle'] === 'manuell';
    $titel = $f ? Format::titel($f) : 'Fahrzeug anlegen';
    $bilder = [];
    if ($f) {
        $st = fm_db()->prepare('SELECT * FROM bilder WHERE fahrzeug_id = ? ORDER BY position, id');
        $st->execute([$f['id']]);
        $bilder = $st->fetchAll();
    }
    $v = $f ? (json_decode((string) $f['verbrauch'], true) ?: []) : [];
    $wert = fn(string $k) => e($f ? (string) ($f[$k] ?? '') : '');
    ?>
    <p><a href="index.php" class="a-zurueck">← Alle Fahrzeuge</a></p>
    <div class="a-kopfzeile">
      <div>
        <h1><?= e($titel) ?></h1>
        <?php if ($f): ?>
          <p class="a-matt">
            <?= $f['quelle'] === 'mobilede' ? 'Von mobile.de (Inserat ' . e((string) $f['mobile_id']) . ')' : 'Manuell angelegt' ?>
            · <?= $f['status'] === 'aktiv' ? 'im Bestand' : 'verkauft' ?>
            <?= (int) $f['ausgeblendet'] ? ' · <b>auf der Website ausgeblendet</b>' : '' ?>
          </p>
        <?php endif; ?>
      </div>
      <?php if ($f && !(int) $f['ausgeblendet']): ?>
        <a class="k-zweit" href="../fahrzeuge/<?= e($f['slug']) ?>.html" target="_blank" rel="noopener">Seite ansehen ↗</a>
      <?php endif; ?>
    </div>

    <?php if ($f): ?>
    <section class="a-karte">
      <h2>Darstellung auf der Website</h2>
      <form method="post" class="a-formular">
        <?= $csrf ?><input type="hidden" name="aktion" value="darstellung"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
        <label for="eigener_titel">Eigene Überschrift <span class="a-matt">leer = <?= e(Format::titel(['eigener_titel' => null] + $f)) ?></span></label>
        <input id="eigener_titel" name="eigener_titel" maxlength="120" value="<?= $wert('eigener_titel') ?>">
        <label for="eigener_text">Eigener Verkaufstext <span class="a-matt">leer = Text von <?= $f['quelle'] === 'mobilede' ? 'mobile.de' : 'unten' ?></span></label>
        <textarea id="eigener_text" name="eigener_text" rows="8"><?= $wert('eigener_text') ?></textarea>
        <?php if ($f['quelle'] === 'mobilede' && $f['beschreibung']): ?>
          <details><summary>Text von mobile.de anzeigen</summary><pre class="a-quelltext"><?= e((string) $f['beschreibung']) ?></pre></details>
        <?php endif; ?>
        <label for="slug">Adresse der Seite <span class="a-matt">/fahrzeuge/…html — alte Adresse leitet automatisch weiter</span></label>
        <input id="slug" name="slug" value="<?= $wert('slug') ?>" pattern="[a-z0-9\-]+">
        <label class="a-check"><input type="checkbox" name="hervorgehoben" value="1" <?= (int) $f['hervorgehoben'] ? 'checked' : '' ?>> Auf der Startseite hervorheben (oben in der Liste, erstes wird „Fahrzeug im Fokus“)</label>
        <label class="a-check"><input type="checkbox" name="ausgeblendet" value="1" <?= (int) $f['ausgeblendet'] ? 'checked' : '' ?>> Auf der Website ausblenden (bei mobile.de bleibt es sichtbar)</label>
        <button class="k-haupt" type="submit">Speichern</button>
      </form>
    </section>

    <section class="a-karte" id="bilder">
      <h2>Bilder</h2>
      <p class="a-matt">Reihenfolge mit den Pfeilen, Titelbild mit dem Stern. Ausgeblendete Bilder erscheinen nicht auf der Website.<?= $f['quelle'] === 'mobilede' ? ' Neue Bilder kommen von mobile.de; bei mobile.de gelöschte Bilder werden automatisch ausgeblendet.' : '' ?></p>
      <?php if (!$bilder): ?><p>Noch keine Bilder.</p><?php endif; ?>
      <ul class="a-bilder">
        <?php foreach ($bilder as $i => $b):
            $aus = (int) $b['ausgeblendet'] || (int) $b['bei_quelle_entfernt'];
            $istTitel = (int) $f['titelbild_id'] === (int) $b['id'] || (!$f['titelbild_id'] && $i === 0); ?>
          <li id="b<?= (int) $b['id'] ?>" class="<?= $aus ? 'aus' : '' ?>">
            <img src="../fahrzeuge/<?= e(Bilder::pfad((int) $f['id'], $b['datei'], 480)) ?>" alt="Bild <?= $i + 1 ?>" loading="lazy">
            <div class="a-bild-leiste">
              <?= knopf('bild', '↑', ['id' => $f['id'], 'bild' => $b['id'], 'tat' => 'hoch'], 'k-symbol', 'Nach vorn') ?>
              <?= knopf('bild', '↓', ['id' => $f['id'], 'bild' => $b['id'], 'tat' => 'runter'], 'k-symbol', 'Nach hinten') ?>
              <?= knopf('bild', $istTitel ? '★' : '☆', ['id' => $f['id'], 'bild' => $b['id'], 'tat' => 'titel'], 'k-symbol' . ($istTitel ? ' an' : ''), 'Als Titelbild') ?>
              <?= (int) $b['bei_quelle_entfernt'] ? '<span class="a-matt">bei mobile.de entfernt</span>' : knopf('bild', $b['ausgeblendet'] ? 'Zeigen' : 'Ausblenden', ['id' => $f['id'], 'bild' => $b['id'], 'tat' => 'ausblenden'], 'k-klein') ?>
              <?= str_starts_with((string) $b['quelle_schluessel'], 'manuell:') ? knopf('bild', 'Löschen', ['id' => $f['id'], 'bild' => $b['id'], 'tat' => 'loeschen'], 'k-klein k-gefahr', '', 'Bild endgültig löschen?') : '' ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <form method="post" enctype="multipart/form-data" class="a-hochladen">
        <?= $csrf ?><input type="hidden" name="aktion" value="bilder_hochladen"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
        <label for="bilder-neu">Eigene Bilder hinzufügen <span class="a-matt">JPEG, PNG oder WebP, bis 15 MB</span></label>
        <input id="bilder-neu" type="file" name="bilder[]" accept="image/jpeg,image/png,image/webp" multiple required>
        <button class="k-zweit" type="submit">Hochladen</button>
      </form>
    </section>
    <?php endif; ?>

    <?php if ($manuell): ?>
    <section class="a-karte">
      <h2><?= $f ? 'Fahrzeugdaten' : 'Neues Fahrzeug' ?></h2>
      <p class="a-matt">Für Fahrzeuge, die (noch) nicht bei mobile.de stehen, etwa Kommissionsware oder angekündigte Fahrzeuge.</p>
      <form method="post" enctype="multipart/form-data" class="a-formular a-raster">
        <?= $csrf ?><input type="hidden" name="aktion" value="manuell"><input type="hidden" name="id" value="<?= (int) ($f['id'] ?? 0) ?>">
        <div><label for="marke">Marke *</label><input id="marke" name="marke" required value="<?= $wert('marke') ?>"></div>
        <div><label for="modell">Modell *</label><input id="modell" name="modell" required value="<?= $wert('modell') ?>"></div>
        <div class="breit"><label for="modellbeschreibung">Modellbezeichnung <span class="a-matt">z. B. 992 Carrera GTS</span></label><input id="modellbeschreibung" name="modellbeschreibung" value="<?= $wert('modellbeschreibung') ?>"></div>
        <div><label for="erstzulassung">Erstzulassung</label><input id="erstzulassung" name="erstzulassung" type="month" value="<?= $wert('erstzulassung') ?>"></div>
        <div><label for="kilometer">Laufleistung (km)</label><input id="kilometer" name="kilometer" inputmode="numeric" value="<?= $wert('kilometer') ?>"></div>
        <div><label for="leistung_kw">Leistung (kW)</label><input id="leistung_kw" name="leistung_kw" inputmode="numeric" value="<?= $wert('leistung_kw') ?>"></div>
        <div><label for="hubraum">Hubraum (cm³)</label><input id="hubraum" name="hubraum" inputmode="numeric" value="<?= $wert('hubraum') ?>"></div>
        <div><label for="kraftstoff">Kraftstoff</label><select id="kraftstoff" name="kraftstoff"><option value=""></option><?php foreach (Verwaltung::KRAFTSTOFFE as $k): ?><option <?= $f && $f['kraftstoff'] === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></div>
        <div><label for="getriebe">Getriebe</label><select id="getriebe" name="getriebe"><option value=""></option><?php foreach (Verwaltung::GETRIEBE as $k): ?><option <?= $f && $f['getriebe'] === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></div>
        <div><label for="farbe">Außenfarbe</label><input id="farbe" name="farbe" value="<?= $wert('farbe') ?>"></div>
        <div><label for="innenausstattung">Innenausstattung</label><input id="innenausstattung" name="innenausstattung" value="<?= $wert('innenausstattung') ?>"></div>
        <div><label for="vorbesitzer">Vorbesitzer</label><input id="vorbesitzer" name="vorbesitzer" inputmode="numeric" value="<?= $wert('vorbesitzer') ?>"></div>
        <div><label for="interne_nummer">Interne Nummer</label><input id="interne_nummer" name="interne_nummer" value="<?= $wert('interne_nummer') ?>"></div>
        <div><label for="preis_brutto">Preis (€) <span class="a-matt">leer = auf Anfrage</span></label><input id="preis_brutto" name="preis_brutto" inputmode="numeric" value="<?= $wert('preis_brutto') ?>"></div>
        <div><label class="a-check"><input type="checkbox" name="mwst_ausweisbar" value="1" <?= $f && $f['mwst_satz'] !== null ? 'checked' : '' ?>> MwSt. ausweisbar (19 %)</label></div>
        <div><label for="verbrauch_kombiniert">Verbrauch komb. (l/100 km)</label><input id="verbrauch_kombiniert" name="verbrauch_kombiniert" inputmode="decimal" value="<?= e(isset($v['kombiniert']) ? str_replace('.', ',', (string) $v['kombiniert']) : '') ?>"></div>
        <div><label for="co2">CO₂ komb. (g/km)</label><input id="co2" name="co2" inputmode="numeric" value="<?= e((string) ($v['co2'] ?? '')) ?>"></div>
        <div><label for="co2_klasse">CO₂-Klasse</label><input id="co2_klasse" name="co2_klasse" maxlength="5" value="<?= e((string) ($v['co2_klasse'] ?? '')) ?>"></div>
        <div class="breit"><label for="beschreibung">Beschreibung</label><textarea id="beschreibung" name="beschreibung" rows="6"><?= $wert('beschreibung') ?></textarea></div>
        <div class="breit"><label for="ausstattung">Ausstattung <span class="a-matt">ein Merkmal pro Zeile</span></label><textarea id="ausstattung" name="ausstattung" rows="5"><?= e($f ? implode("\n", json_decode((string) $f['ausstattung'], true) ?: []) : '') ?></textarea></div>
        <?php if (!$f): ?><div class="breit"><label for="bilder">Bilder</label><input id="bilder" type="file" name="bilder[]" accept="image/jpeg,image/png,image/webp" multiple></div><?php endif; ?>
        <div class="breit"><button class="k-haupt" type="submit"><?= $f ? 'Daten speichern' : 'Fahrzeug anlegen' ?></button></div>
      </form>
      <?php if ($f): ?>
        <div class="a-aktionen">
          <?= knopf('status', $f['status'] === 'aktiv' ? 'Als verkauft markieren' : 'Wieder in den Bestand', ['id' => $f['id']]) ?>
          <?= knopf('loeschen', 'Fahrzeug löschen', ['id' => $f['id']], 'k-zweit k-gefahr', '', 'Fahrzeug mit allen Bildern endgültig löschen?') ?>
        </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php
} else {
    $titel = 'Fahrzeuge';
    $z = Ueberwachung::zustand();
    $quelle = (fm_config()['quelle'] ?? 'beispiel') === 'mobilede' ? 'mobile.de' : 'Beispieldaten (Test)';
    $gruppen = [
        'aktiv' => fm_db()->query("SELECT * FROM fahrzeuge WHERE status = 'aktiv' ORDER BY hervorgehoben DESC, sortierung ASC, id DESC")->fetchAll(),
        'verkauft' => fm_db()->query("SELECT * FROM fahrzeuge WHERE status = 'verkauft' ORDER BY verkauft_am DESC, id DESC")->fetchAll(),
    ];
    ?>
    <div class="a-kopfzeile">
      <h1>Fahrzeuge</h1>
      <a class="k-haupt" href="index.php?seite=neu">+ Fahrzeug anlegen</a>
    </div>

    <section class="a-karte a-stand <?= $z['fehlversuche'] > 0 ? 'stoerung' : '' ?>">
      <div>
        <h2>Datenübernahme von <?= e($quelle) ?></h2>
        <?php if ($z['letzter']): ?>
          <p><?= $z['letzter']['erfolgreich'] ? '✓' : '⚠' ?> Letzter Abgleich: <?= e(date('d.m.Y H:i', strtotime($z['letzter']['ende']))) ?> Uhr — <?= e((string) $z['letzter']['meldung']) ?></p>
          <?php if ($z['fehlversuche'] > 0): ?><p><b><?= $z['fehlversuche'] ?> Fehlversuch(e) in Folge.</b> Die Website zeigt weiter den Stand vom <?= $z['letzter_erfolg'] ? e(date('d.m.Y H:i', strtotime($z['letzter_erfolg']))) : '–' ?> Uhr.</p><?php endif; ?>
        <?php else: ?>
          <p>Noch kein Abgleich gelaufen.</p>
        <?php endif; ?>
        <p class="a-matt">Läuft automatisch alle 30 Minuten.</p>
      </div>
      <?= knopf('abgleich', 'Jetzt aktualisieren', [], 'k-zweit') ?>
    </section>

    <?php foreach ($gruppen as $status => $liste): ?>
      <section class="a-karte">
        <h2><?= $status === 'aktiv' ? 'Im Bestand' : 'Verkauft (Referenzseiten)' ?> <span class="a-matt"><?= count($liste) ?></span></h2>
        <?php if (!$liste): ?><p class="a-matt">Keine.</p><?php endif; ?>
        <ul class="a-liste">
          <?php foreach ($liste as $f): ?>
            <li id="f<?= (int) $f['id'] ?>" class="<?= (int) $f['ausgeblendet'] ? 'aus' : '' ?>">
              <a class="a-bild" href="index.php?seite=bearbeiten&amp;id=<?= (int) $f['id'] ?>"><?= vorschaubild($f) ?></a>
              <div class="a-text">
                <a href="index.php?seite=bearbeiten&amp;id=<?= (int) $f['id'] ?>"><b><?= e(Format::titel($f)) ?></b></a>
                <span class="a-matt"><?= e(implode(' · ', array_filter([Format::ez($f['erstzulassung']), Format::km($f['kilometer'] !== null ? (int) $f['kilometer'] : null), Format::preis($f['preis_brutto'] !== null ? (int) $f['preis_brutto'] : null), $f['quelle'] === 'manuell' ? 'manuell' : null]))) ?></span>
                <?php if ((int) $f['hervorgehoben']): ?><span class="a-marke">Startseite</span><?php endif; ?>
                <?php if ((int) $f['ausgeblendet']): ?><span class="a-marke grau">ausgeblendet</span><?php endif; ?>
              </div>
              <div class="a-werkzeuge">
                <?php if ($status === 'aktiv'): ?>
                  <?= knopf('verschieben', '↑', ['id' => $f['id'], 'richtung' => 'hoch'], 'k-symbol', 'Nach oben') ?>
                  <?= knopf('verschieben', '↓', ['id' => $f['id'], 'richtung' => 'runter'], 'k-symbol', 'Nach unten') ?>
                  <?= knopf('schalter', (int) $f['hervorgehoben'] ? '★' : '☆', ['id' => $f['id'], 'feld' => 'hervorgehoben'], 'k-symbol' . ((int) $f['hervorgehoben'] ? ' an' : ''), 'Auf der Startseite hervorheben') ?>
                <?php endif; ?>
                <?php if ($status === 'verkauft'): ?>
                  <?= knopf('schalter', (int) $f['als_referenz'] ? 'In „Zuletzt verkauft“' : 'Nicht in „Zuletzt verkauft“', ['id' => $f['id'], 'feld' => 'als_referenz'], 'k-klein' . ((int) $f['als_referenz'] ? ' an' : ''), 'Im Abschnitt „Zuletzt verkauft“ der Fahrzeugübersicht zeigen oder nicht') ?>
                <?php endif; ?>
                <?= knopf('schalter', (int) $f['ausgeblendet'] ? 'Zeigen' : 'Ausblenden', ['id' => $f['id'], 'feld' => 'ausgeblendet'], 'k-klein') ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endforeach; ?>
    <?php
}

$inhalt = (string) ob_get_clean();
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titel) ?> · Grasser Admin</title>
<link rel="stylesheet" href="../assets/stil.css">
<link rel="stylesheet" href="admin.css">
<script src="admin.js" defer></script>
</head>
<body class="admin">
<header class="a-kopf">
  <a href="index.php" class="a-logo"><img src="../img/logo-grasser.svg" alt="Grasser" width="120" height="44"></a>
  <?php if (Sitzung::angemeldet()): ?>
    <nav><a href="index.php?seite=anleitung"<?= $seite === 'anleitung' ? ' aria-current="page"' : '' ?>>Anleitung</a><a href="../index.html" target="_blank" rel="noopener">Website ↗</a><?= knopf('abmelden', 'Abmelden', [], 'k-klein') ?></nav>
  <?php endif; ?>
</header>
<main class="a-inhalt">
  <?php if ($meldung): ?><p class="a-meldung <?= e($meldung['art']) ?>" role="status"><?= e($meldung['text']) ?></p><?php endif; ?>
  <?= $inhalt ?>
</main>
</body>
</html>
