<?php
declare(strict_types=1);

// Erzeugt aus der Datenbank die statischen Fahrzeugseiten, den Bestandsblock
// der Startseite, Weiterleitungen und die Sitemap. Kopf und Fuß werden aus
// einer bestehenden Seite übernommen, damit sie nie auseinanderlaufen.
final class Seitengenerator
{
    private const VORLAGE = 'werkstattleistungen.html';
    private const MARKE_START = '<!-- FAHRZEUGE:START -->';
    private const MARKE_ENDE = '<!-- FAHRZEUGE:ENDE -->';

    public static function alles(): void
    {
        $root = fm_config()['webroot'];
        $ordner = $root . '/fahrzeuge';
        if (!is_dir($ordner)) {
            mkdir($ordner, 0755, true);
        }

        $aktiv = self::fahrzeuge("status = 'aktiv' AND ausgeblendet = 0");
        $alle = self::fahrzeuge('1 = 1');

        $verkauft = array_slice(self::fahrzeuge("status = 'verkauft' AND ausgeblendet = 0 AND als_referenz = 1", 'verkauft_am DESC, id DESC'), 0, 3);
        self::schreibe($ordner . '/index.html', self::uebersicht($aktiv, $verkauft));

        $erwartet = ['index.html'];
        foreach ($alle as $f) {
            $datei = $f['slug'] . '.html';
            $erwartet[] = $datei;
            // Ausgeblendete Fahrzeuge bekommen keine Seite (Weiterleitung zur Übersicht).
            if ((int) $f['ausgeblendet'] === 1) {
                @unlink($ordner . '/' . $datei);
                continue;
            }
            self::schreibe($ordner . '/' . $datei, self::detail($f));
        }

        // Verwaiste Seiten (z. B. gelöschte manuelle Fahrzeuge) entfernen.
        foreach (glob($ordner . '/*.html') ?: [] as $datei) {
            if (!in_array(basename($datei), $erwartet, true)) {
                unlink($datei);
            }
        }

        self::weiterleitungen($ordner);
        self::startseite($root, $aktiv);
        self::sitemap($root, $alle);
    }

    /** @return array<int, array<string, mixed>> */
    private static function fahrzeuge(string $wo, string $reihenfolge = 'hervorgehoben DESC, sortierung ASC, id DESC'): array
    {
        $liste = fm_db()->query("SELECT * FROM fahrzeuge WHERE $wo ORDER BY $reihenfolge")->fetchAll();
        foreach ($liste as &$f) {
            $f['ausstattung'] = json_decode((string) $f['ausstattung'], true) ?: [];
            $f['verbrauch'] = json_decode((string) $f['verbrauch'], true) ?: [];
            $f['bilder'] = self::bilderVon($f);
            $f['titel'] = Format::titel($f);
        }
        return $liste;
    }

    /** Sichtbare Bilder, Titelbild zuerst. */
    public static function bilderVon(array $f): array
    {
        $st = fm_db()->prepare('SELECT * FROM bilder WHERE fahrzeug_id = ? AND ausgeblendet = 0 AND bei_quelle_entfernt = 0 ORDER BY position, id');
        $st->execute([$f['id']]);
        $bilder = $st->fetchAll();
        if (!empty($f['titelbild_id'])) {
            usort($bilder, fn($a, $b) => ((int) $b['id'] === (int) $f['titelbild_id']) <=> ((int) $a['id'] === (int) $f['titelbild_id']));
        }
        return $bilder;
    }

    // ---------- Bausteine ----------

    private static function vorlage(): string
    {
        static $html = null;
        return $html ??= (string) file_get_contents(fm_config()['webroot'] . '/' . self::VORLAGE);
    }

    /** Kopf oder Fuß aus der Vorlage, Pfade für den Unterordner angepasst. */
    private static function rahmen(string $tag, string $ruf): string
    {
        if (!preg_match('#<' . $tag . ' class="(kopf|fuss)">.*?</' . $tag . '>#s', self::vorlage(), $m)) {
            throw new RuntimeException("Vorlage ohne <$tag>");
        }
        $html = str_replace(' aria-current="page"', '', $m[0]);
        $html = preg_replace_callback('#\b(href|src)="(?!https?:|mailto:|tel:|\#|/)([^"]+)"#', fn($t) => $t[1] . '="../' . $t[2] . '"', $html);
        $html = str_replace('href="../fahrzeuge/index.html">Fahrzeuge</a>', 'href="index.html" aria-current="page">Fahrzeuge</a>', $html);
        $html = str_replace('href="../fahrzeuge/index.html"', 'href="index.html"', $html);
        if ($tag === 'header') {
            $html = preg_replace('#<a class="ruf" href="[^"]*">[^<]*</a>#', $ruf, $html);
        }
        return $html;
    }

    private static function seite(array $meta, string $inhalt, string $ruf, string $schema = ''): string
    {
        $basis = rtrim(fm_config()['basis_url'], '/');
        $robots = !empty($meta['noindex']) ? "\n<meta name=\"robots\" content=\"noindex, follow\">" : '';
        $bild = $meta['bild'] ?? $basis . '/img/og-grasser-cars.jpg';
        return '<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>' . e($meta['titel']) . '</title>
<meta name="description" content="' . e($meta['beschreibung']) . '">' . $robots . '
<link rel="canonical" href="' . e($meta['url']) . '">
<link rel="stylesheet" href="../assets/stil.css">
<script src="../assets/menue.js" defer></script>
<script src="../assets/formular.js" defer></script>
<meta property="og:type" content="website">
<meta property="og:locale" content="de_DE">
<meta property="og:url" content="' . e($meta['url']) . '">
<meta property="og:site_name" content="Grasser Cars · Sales · Services">
<meta property="og:title" content="' . e($meta['og_titel'] ?? $meta['titel']) . '">
<meta property="og:description" content="' . e($meta['beschreibung']) . '">
<meta property="og:image" content="' . e($bild) . '">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#12100F">
</head>
<body>

<a class="sprung" href="#start">Zum Inhalt springen</a>

' . self::rahmen('header', $ruf) . '

<main id="start">
' . $inhalt . '
</main>

' . self::rahmen('footer', '') . '
' . ($schema !== '' ? "\n<script type=\"application/ld+json\">\n$schema\n</script>\n" : '') . '
</body>
</html>
';
    }

    private static function bildTag(array $f, array $bild, string $sizes, string $alt, bool $lazy = true, string $praefix = ''): string
    {
        $srcset = [];
        foreach (Bilder::BREITEN as $w) {
            $echt = min($w, (int) $bild['breite']);
            $srcset[] = $praefix . Bilder::pfad((int) $f['id'], $bild['datei'], $w) . ' ' . $echt . 'w';
        }
        $breite = min(960, (int) $bild['breite']);
        $hoehe = (int) round((int) $bild['hoehe'] * $breite / max(1, (int) $bild['breite']));
        return '<img src="' . e($praefix . Bilder::pfad((int) $f['id'], $bild['datei'], 960)) . '" srcset="' . e(implode(', ', $srcset)) . '"'
            . ' sizes="' . e($sizes) . '" width="' . $breite . '" height="' . $hoehe . '"'
            . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async" alt="' . e($alt) . '">';
    }

    private static function platzhalter(): string
    {
        return '<div class="fz-ohnebild" aria-hidden="true"><span>Fotos folgen</span></div>';
    }

    /** Kerndaten als Liste [Bezeichnung => Wert] ohne leere Werte. */
    private static function kerndaten(array $f): array
    {
        return array_filter([
            'Erstzulassung' => Format::ez($f['erstzulassung']),
            'Laufleistung' => Format::km($f['kilometer'] !== null ? (int) $f['kilometer'] : null),
            'Leistung' => Format::leistung($f['leistung_kw'] !== null ? (int) $f['leistung_kw'] : null),
            'Kraftstoff' => $f['kraftstoff'],
            'Getriebe' => $f['getriebe'],
            'Hubraum' => Format::hubraum($f['hubraum'] !== null ? (int) $f['hubraum'] : null),
            'Außenfarbe' => $f['herstellerfarbe'] ?: $f['farbe'],
            'Innenausstattung' => $f['innenausstattung'],
            'Türen' => $f['tueren'],
            'Sitze' => $f['sitze'],
            'Vorbesitzer' => $f['vorbesitzer'] !== null ? (string) $f['vorbesitzer'] : null,
            'Zustand' => $f['zustand'],
            'Interne Nummer' => $f['interne_nummer'],
        ], fn($w) => $w !== null && $w !== '');
    }

    private static function preisZusatz(array $f): string
    {
        if ($f['preis_brutto'] === null) {
            return '';
        }
        return $f['mwst_satz'] !== null
            ? 'inkl. ' . Format::dezimal((float) $f['mwst_satz'], 0) . ' % MwSt., MwSt. ausweisbar'
            : 'Endpreis';
    }

    // ---------- Übersicht ----------

    private static function uebersicht(array $aktiv, array $verkauft = []): string
    {
        $basis = rtrim(fm_config()['basis_url'], '/');
        $marken = array_values(array_unique(array_filter(array_column($aktiv, 'marke'))));
        $kraftstoffe = array_values(array_unique(array_filter(array_column($aktiv, 'kraftstoff'))));
        sort($marken);
        sort($kraftstoffe);

        $karten = '';
        foreach ($aktiv as $f) {
            $bild = $f['bilder'][0] ?? null;
            $daten = array_filter([Format::ez($f['erstzulassung']), Format::km($f['kilometer'] !== null ? (int) $f['kilometer'] : null), Format::leistung($f['leistung_kw'] !== null ? (int) $f['leistung_kw'] : null)]);
            $karten .= '
        <li class="fz-karte" data-marke="' . e($f['marke']) . '" data-kraftstoff="' . e((string) $f['kraftstoff']) . '" data-jahr="' . (int) Format::jahr($f['erstzulassung']) . '" data-preis="' . (int) $f['preis_brutto'] . '">
          <a href="' . e($f['slug']) . '.html">
            <figure>' . ($bild ? self::bildTag($f, $bild, '(max-width:679px) 100vw, (max-width:999px) 50vw, 380px', $f['titel']) : self::platzhalter()) . '</figure>
            <div class="fz-karte-text">
              <h2>' . e($f['titel']) . '</h2>
              <p class="fz-karte-daten">' . e(implode(' · ', $daten)) . '</p>
              <p class="fz-karte-preis zahl">' . e(Format::preis($f['preis_brutto'] !== null ? (int) $f['preis_brutto'] : null)) . '</p>
            </div>
          </a>
        </li>';
        }

        $optionen = fn(array $werte) => implode('', array_map(fn($w) => '<option>' . e($w) . '</option>', $werte));
        $filter = count($aktiv) > 3 ? '
      <form class="fz-filter" id="fz-filter" aria-label="Fahrzeuge filtern">
        <div class="feld"><label for="fz-marke">Marke</label><select id="fz-marke" name="marke"><option value="">Alle</option>' . $optionen($marken) . '</select></div>
        <div class="feld"><label for="fz-kraftstoff">Kraftstoff</label><select id="fz-kraftstoff" name="kraftstoff"><option value="">Alle</option>' . $optionen($kraftstoffe) . '</select></div>
        <div class="feld"><label for="fz-jahr">Baujahr ab</label><select id="fz-jahr" name="jahr"><option value="">Alle</option><option>2020</option><option>2015</option><option>2010</option><option>2000</option><option>1990</option><option>1980</option></select></div>
        <div class="feld"><label for="fz-preis">Preis bis</label><select id="fz-preis" name="preis"><option value="">Alle</option><option value="50000">50.000 €</option><option value="75000">75.000 €</option><option value="100000">100.000 €</option><option value="150000">150.000 €</option></select></div>
        <p class="fz-treffer" id="fz-treffer" aria-live="polite">' . count($aktiv) . ' Fahrzeuge</p>
      </form>' : '';

        $leer = $aktiv === [] ? '<p class="lede">Gerade ist kein Fahrzeug im Bestand. Sprechen Sie uns an — oft kommen passende Fahrzeuge herein, bevor sie inseriert sind.</p>' : '';

        $inhalt = '
  <section class="block">
    <div class="innen">
      <nav class="brotkrumen" aria-label="Brotkrumen">
        <a href="../index.html">Start</a> <span aria-hidden="true">›</span> <span>Fahrzeuge</span>
      </nav>
      <div class="kopfzeile" style="margin-top:1.5rem">
        <span class="eyebrow">Verkauf · Roßtal bei Nürnberg</span>
        <h1 style="margin-top:.55rem">Fahrzeuge im Bestand</h1>
        <p>Überwiegend Porsche, alte wie neue Modelle, dazu ausgewählte Sportwagen. Jedes Fahrzeug haben wir vor dem Verkauf selbst auf der Hebebühne gehabt.</p>
      </div>' . $filter . $leer . '
      <ul class="fz-raster" id="fz-raster">' . $karten . '
      </ul>
      <p class="fz-keine" id="fz-keine" hidden>Kein Fahrzeug passt zu diesem Filter. <button type="button" class="knopf zweit" id="fz-zuruecksetzen">Filter zurücksetzen</button></p>
      <p class="hinweis">Alle Preise sind Endpreise zuzüglich Überführung. Angaben zu Kraftstoffverbrauch und CO₂-Emissionen finden Sie auf der jeweiligen Fahrzeugseite.</p>' . self::zuletztVerkauft($verkauft) . '
    </div>
  </section>

  <section class="block warm">
    <div class="innen">
      <div class="kopfzeile">
        <span class="eyebrow">Ankauf und Suche</span>
        <h2>Nicht das Richtige dabei?</h2>
        <p>Sagen Sie uns, was Sie suchen. Und wenn Sie Ihren Porsche verkaufen möchten, machen wir Ihnen ein Angebot — Bewertung nach Zustand, nicht nach Tabelle.</p>
      </div>
      <div class="cta-reihe"><a class="knopf" href="../kontakt.html#anfrage">Suchauftrag oder Ankauf anfragen</a><a class="knopf zweit" href="tel:+49912795023">09127 95023</a></div>
    </div>
  </section>

<script>
(function () {
  var form = document.getElementById("fz-filter");
  if (!form) return;
  var karten = Array.prototype.slice.call(document.querySelectorAll("#fz-raster .fz-karte"));
  var treffer = document.getElementById("fz-treffer");
  var keine = document.getElementById("fz-keine");
  function filtern() {
    var m = form.marke.value, k = form.kraftstoff.value, j = +form.jahr.value || 0, p = +form.preis.value || 0, n = 0;
    karten.forEach(function (c) {
      var d = c.dataset;
      var ok = (!m || d.marke === m) && (!k || d.kraftstoff === k) && (!j || +d.jahr >= j) && (!p || (+d.preis > 0 && +d.preis <= p));
      c.hidden = !ok; if (ok) n++;
    });
    treffer.textContent = n + (n === 1 ? " Fahrzeug" : " Fahrzeuge");
    keine.hidden = n > 0;
  }
  form.addEventListener("change", filtern);
  document.getElementById("fz-zuruecksetzen").addEventListener("click", function () { form.reset(); filtern(); });
})();
</script>';

        $schema = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Start', 'item' => $basis . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Fahrzeuge', 'item' => $basis . '/fahrzeuge/'],
                ]],
                ['@type' => 'ItemList', 'name' => 'Fahrzeuge im Bestand', 'itemListElement' => array_map(fn($i, $f) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'url' => $basis . '/fahrzeuge/' . $f['slug'] . '.html', 'name' => $f['titel'],
                ], array_keys($aktiv), $aktiv)],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return self::seite([
            'titel' => 'Porsche und Sportwagen kaufen in Roßtal bei Nürnberg | Grasser',
            'beschreibung' => 'Geprüfte Porsche und Sportwagen aus eigenem Bestand, gewartet in der eigenen Werkstatt. Grasser Cars in Roßtal bei Nürnberg.',
            'url' => $basis . '/fahrzeuge/',
        ], $inhalt, '<a class="ruf" href="../kontakt.html#anfrage">Termin anfragen</a>', (string) $schema);
    }

    /** Ruhiger Abschnitt mit den jüngsten Verkäufen: Vertrauensbeleg, ohne Preis. */
    private static function zuletztVerkauft(array $verkauft): string
    {
        if ($verkauft === []) {
            return '';
        }
        $karten = '';
        foreach ($verkauft as $f) {
            $bild = $f['bilder'][0] ?? null;
            $daten = array_filter([Format::ez($f['erstzulassung']), Format::leistung($f['leistung_kw'] !== null ? (int) $f['leistung_kw'] : null)]);
            $karten .= '
        <li class="fz-karte fz-karte-verkauft">
          <a href="' . e($f['slug']) . '.html">
            <figure>' . ($bild ? self::bildTag($f, $bild, '(max-width:679px) 100vw, (max-width:999px) 50vw, 380px', $f['titel']) : self::platzhalter()) . '<span class="fz-marke-verkauft">Verkauft</span></figure>
            <div class="fz-karte-text">
              <h3>' . e($f['titel']) . '</h3>
              <p class="fz-karte-daten">' . e(implode(' · ', $daten)) . '</p>
            </div>
          </a>
        </li>';
        }
        return '
      <div class="fz-verkauft-block">
        <div class="kopfzeile">
          <span class="eyebrow">Zuletzt verkauft</span>
          <h2>Diese Fahrzeuge haben ein neues Zuhause gefunden</h2>
          <p>Ein Blick auf die jüngsten Verkäufe zeigt, welche Fahrzeuge bei uns stehen. Sie suchen etwas Vergleichbares? Sprechen Sie uns an.</p>
        </div>
        <ul class="fz-raster">' . $karten . '
        </ul>
      </div>';
    }

    // ---------- Detailseite ----------

    private static function detail(array $f): string
    {
        $basis = rtrim(fm_config()['basis_url'], '/');
        $verkauft = $f['status'] === 'verkauft';
        $url = $basis . '/fahrzeuge/' . $f['slug'] . '.html';
        $preis = Format::preis($f['preis_brutto'] !== null ? (int) $f['preis_brutto'] : null);
        $daten = self::kerndaten($f);

        // Galerie: erstes Bild groß, weitere als Raster; Klick öffnet Großansicht.
        $galerie = '';
        $anzahl = count($f['bilder']);
        $sichtbar = 5; // ein großes, vier kleine; der Rest nur in der Großansicht
        foreach ($f['bilder'] as $i => $bild) {
            $gross = Bilder::pfad((int) $f['id'], $bild['datei'], 1600);
            $alt = $f['titel'] . ', Bild ' . ($i + 1);
            if ($i >= $sichtbar) {
                $galerie .= '<a class="fz-bild fz-bild-weitere" href="' . e($gross) . '" data-index="' . $i . '" data-alt="' . e($alt) . '" hidden></a>';
                continue;
            }
            $mehr = ($i === $sichtbar - 1 && $anzahl > $sichtbar)
                ? '<span class="fz-bild-mehr" aria-hidden="true">+ ' . ($anzahl - $sichtbar) . ' Fotos</span>' : '';
            $label = $mehr !== '' ? ' aria-label="Alle ' . $anzahl . ' Fotos ansehen"' : '';
            $galerie .= '<a class="fz-bild' . ($i === 0 ? ' fz-bild-gross' : '') . '" href="' . e($gross) . '" data-index="' . $i . '"' . $label . '>'
                . self::bildTag($f, $bild, $i === 0 ? '(max-width:899px) 100vw, 62vw' : '(max-width:899px) 50vw, 20vw', $alt, $i > 0) . $mehr . '</a>';
        }
        if ($galerie === '') {
            $galerie = self::platzhalter();
        }

        $datenHtml = '';
        foreach ($daten as $k => $v) {
            $datenHtml .= '<div><dt>' . e($k) . '</dt><dd>' . e((string) $v) . '</dd></div>';
        }

        $text = Format::absaetze($f['eigener_text'] ?: $f['beschreibung']);
        $ausstattung = $f['ausstattung'] ? '<ul class="generationen">' . implode('', array_map(fn($a) => '<li>' . e($a) . '</li>', $f['ausstattung'])) . '</ul>' : '';

        $v = $f['verbrauch'];
        $envkv = [];
        if (isset($v['kombiniert'])) {
            $envkv['Kraftstoffverbrauch kombiniert'] = Format::dezimal((float) $v['kombiniert']) . ' ' . ($v['einheit'] ?? 'l/100 km');
        }
        if (isset($v['innerorts'])) {
            $envkv['innerorts'] = Format::dezimal((float) $v['innerorts']) . ' ' . ($v['einheit'] ?? 'l/100 km');
        }
        if (isset($v['ausserorts'])) {
            $envkv['außerorts'] = Format::dezimal((float) $v['ausserorts']) . ' ' . ($v['einheit'] ?? 'l/100 km');
        }
        if (isset($v['co2'])) {
            $envkv['CO₂-Emissionen kombiniert'] = Format::dezimal((float) $v['co2'], 0) . ' g/km';
        }
        if (isset($v['co2_klasse'])) {
            $envkv['CO₂-Klasse'] = $v['co2_klasse'];
        }
        if (isset($v['schadstoffklasse'])) {
            $envkv['Schadstoffklasse'] = $v['schadstoffklasse'];
        }
        if (isset($v['plakette'])) {
            $envkv['Umweltplakette'] = $v['plakette'];
        }
        $envkvHtml = '';
        foreach ($envkv as $k => $w) {
            $envkvHtml .= '<div><dt>' . e($k) . '</dt><dd>' . e((string) $w) . '</dd></div>';
        }
        $envkvBlock = $envkvHtml !== ''
            ? '<dl class="daten fz-envkv">' . $envkvHtml . '</dl><p class="hinweis">Werte nach Herstellerangabe bzw. laut Fahrzeugpapieren, ermittelt nach dem vorgeschriebenen Messverfahren.</p>'
            : '<p class="hinweis">Angaben zu Kraftstoffverbrauch und CO₂-Emissionen auf Anfrage.</p>';

        $hinweisVerkauft = $verkauft ? '
      <div class="fz-verkauft" role="status"><b>Dieses Fahrzeug ist verkauft.</b> Die Seite bleibt als Referenz bestehen. <a href="index.html">Zum aktuellen Bestand</a></div>' : '';

        $anfrage = $verkauft ? '
  <section class="block warm" id="anfrage">
    <div class="innen">
      <div class="kopfzeile"><span class="eyebrow">Ähnliches Fahrzeug gesucht?</span><h2>Wir halten die Augen offen</h2>
      <p>Sagen Sie uns, wonach Sie suchen. Passende Fahrzeuge kommen oft herein, bevor sie inseriert sind.</p></div>
      <div class="cta-reihe"><a class="knopf" href="../kontakt.html#anfrage">Suchauftrag senden</a><a class="knopf zweit" href="index.html">Aktueller Bestand</a></div>
    </div>
  </section>' : self::anfrageFormular($f, $preis);

        $preisBlock = $verkauft
            ? '<p class="fz-preis zahl">Verkauft</p>'
            : '<p class="fz-preis zahl">' . e($preis) . '</p><p class="fz-preis-zusatz">' . e(self::preisZusatz($f)) . '</p>';

        $inhalt = '
  <section class="block fz-detail">
    <div class="innen">
      <nav class="brotkrumen" aria-label="Brotkrumen">
        <a href="../index.html">Start</a> <span aria-hidden="true">›</span> <a href="index.html">Fahrzeuge</a> <span aria-hidden="true">›</span> <span>' . e($f['titel']) . '</span>
      </nav>' . $hinweisVerkauft . '
      <div class="fz-kopf">
        <div class="fz-galerie" id="fz-galerie">' . $galerie . '</div>
        <aside class="fz-seite">
          <span class="eyebrow">' . e($f['marke']) . ($f['zustand'] ? ' · ' . e($f['zustand']) : '') . '</span>
          <h1>' . e($f['titel']) . '</h1>' . $preisBlock . '
          <dl class="daten fz-kerndaten">' . $datenHtml . '</dl>' . ($verkauft ? '' : '
          <div class="cta-reihe"><a class="knopf" href="#anfrage">Zu diesem Fahrzeug anfragen</a><a class="knopf zweit" href="tel:+49912795023">Anrufen</a></div>') . '
        </aside>
      </div>
    </div>
  </section>

  <section class="block warm">
    <div class="innen fz-text-raster">
      <div>
        <span class="eyebrow">Beschreibung</span>
        <h2 class="fz-h2">Zum Fahrzeug</h2>
        <div class="fz-text">' . ($text ?: '<p>Weitere Informationen erhalten Sie gern persönlich.</p>') . '</div>' . ($ausstattung ? '
        <h3 class="fz-h3">Ausstattung</h3>' . $ausstattung : '') . '
      </div>
      <div>
        <span class="eyebrow">Verbrauch und Emissionen</span>
        <h2 class="fz-h2">Umweltangaben</h2>' . $envkvBlock . '
        <h3 class="fz-h3">Aus der eigenen Werkstatt</h3>
        <p>Jedes Fahrzeug haben wir vor dem Verkauf selbst durchgesehen. Wartung und Service übernehmen wir auch danach — nach Herstellervorgaben, in Roßtal.</p>
      </div>
    </div>
  </section>
' . $anfrage . '

<dialog class="fz-lightbox" id="fz-lightbox" aria-label="Bildansicht">
  <button type="button" class="fz-lb-zu" aria-label="Schließen">×</button>
  <button type="button" class="fz-lb-zurueck" aria-label="Vorheriges Bild">‹</button>
  <button type="button" class="fz-lb-vor" aria-label="Nächstes Bild">›</button>
</dialog>
<script>
(function () {
  var links = Array.prototype.slice.call(document.querySelectorAll(".fz-bild"));
  var box = document.getElementById("fz-lightbox");
  if (!links.length || !box || !box.showModal) return;
  var img = document.createElement("img"), i = 0;
  box.insertBefore(img, box.firstChild);
  function zeige(n) { i = (n + links.length) % links.length; var a = links[i], b = a.querySelector("img"); img.src = a.getAttribute("href"); img.alt = b ? b.alt : (a.getAttribute("data-alt") || ""); }
  links.forEach(function (a, n) { a.addEventListener("click", function (e) { e.preventDefault(); zeige(n); box.showModal(); }); });
  box.querySelector(".fz-lb-zu").addEventListener("click", function () { box.close(); });
  box.querySelector(".fz-lb-vor").addEventListener("click", function () { zeige(i + 1); });
  box.querySelector(".fz-lb-zurueck").addEventListener("click", function () { zeige(i - 1); });
  box.addEventListener("keydown", function (e) { if (e.key === "ArrowRight") zeige(i + 1); if (e.key === "ArrowLeft") zeige(i - 1); });
  box.addEventListener("click", function (e) { if (e.target === box) box.close(); });
})();
</script>';

        $bilderUrls = array_map(fn($b) => $basis . '/fahrzeuge/' . Bilder::pfad((int) $f['id'], $b['datei'], 1600), array_slice($f['bilder'], 0, 6));
        $auto = array_filter([
            '@type' => 'Car',
            'name' => $f['titel'],
            'url' => $url,
            'brand' => ['@type' => 'Brand', 'name' => $f['marke']],
            'model' => trim($f['modell'] . ' ' . $f['modellbeschreibung']),
            'vehicleIdentificationNumber' => null,
            'productionDate' => Format::jahr($f['erstzulassung']) ? (string) Format::jahr($f['erstzulassung']) : null,
            'dateVehicleFirstRegistered' => $f['erstzulassung'] ? $f['erstzulassung'] . '-01' : null,
            'mileageFromOdometer' => $f['kilometer'] !== null ? ['@type' => 'QuantitativeValue', 'value' => (int) $f['kilometer'], 'unitCode' => 'KMT'] : null,
            'fuelType' => $f['kraftstoff'],
            'vehicleTransmission' => $f['getriebe'],
            'color' => $f['herstellerfarbe'] ?: $f['farbe'],
            'image' => $bilderUrls ?: null,
            'itemCondition' => $f['zustand'] === 'Neufahrzeug' ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
            'offers' => $f['preis_brutto'] !== null ? [
                '@type' => 'Offer',
                'price' => (int) $f['preis_brutto'],
                'priceCurrency' => 'EUR',
                'availability' => $verkauft ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
                'seller' => ['@id' => $basis . '/#betrieb'],
                'url' => $url,
            ] : null,
        ], fn($w) => $w !== null && $w !== '');
        $schema = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Start', 'item' => $basis . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Fahrzeuge', 'item' => $basis . '/fahrzeuge/'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $f['titel'], 'item' => $url],
                ]],
                $auto,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        $kurz = implode(', ', array_filter([Format::ez($f['erstzulassung']) ? 'EZ ' . Format::ez($f['erstzulassung']) : null, Format::km($f['kilometer'] !== null ? (int) $f['kilometer'] : null), Format::leistung($f['leistung_kw'] !== null ? (int) $f['leistung_kw'] : null)]));
        return self::seite([
            'titel' => $f['titel'] . ($verkauft ? ' (verkauft)' : ' kaufen') . ' | Grasser Roßtal',
            'og_titel' => $f['titel'],
            'beschreibung' => mb_substr($f['titel'] . ($kurz ? ': ' . $kurz : '') . ($verkauft ? '. Verkauft.' : '. ' . $preis . '. Geprüft in der eigenen Werkstatt, Grasser Cars in Roßtal bei Nürnberg.'), 0, 158),
            'url' => $url,
            'noindex' => $verkauft,
            'bild' => $bilderUrls[0] ?? null,
        ], $inhalt, $verkauft
            ? '<a class="ruf" href="../kontakt.html#anfrage">Termin anfragen</a>'
            : '<a class="ruf" href="#anfrage">Fahrzeug anfragen</a>', (string) $schema);
    }

    private static function anfrageFormular(array $f, string $preis): string
    {
        $bezug = $f['titel'] . ' (' . $preis . ($f['mobile_id'] ? ', mobile.de ' . $f['mobile_id'] : '') . ')';
        return '
  <section class="block" id="anfrage">
    <div class="innen">
      <div class="kontakt">
        <div>
          <span class="eyebrow">Anfrage</span>
          <h2 style="font-size:clamp(1.6rem,3.4vw,2.3rem);margin:.55rem 0 1rem">Interesse an diesem Fahrzeug?</h2>
          <p style="max-width:52ch;margin-bottom:1.2rem">Besichtigung, Probefahrt, Inzahlungnahme oder Fragen zur Historie: Schreiben Sie uns oder rufen Sie an. Wir melden uns persönlich.</p>
          <ul class="zeiten kontaktwege" aria-label="Kontakt">
            <li><span>Telefon</span><a class="zahl" href="tel:+49912795023">09127 95023</a></li>
            <li><span>Mobil</span><a class="zahl" href="tel:+491711254528">0171 1254528</a></li>
            <li><span>E-Mail</span><a href="mailto:mail@grassercars.de">mail@grassercars.de</a></li>
          </ul>
          <p class="umkreis">Beim Kauf als Verbraucher gilt die gesetzliche Gewährleistung. <a href="../gewaehrleistung.html">Ihre Rechte im Überblick</a></p>
        </div>
        <form class="formular" method="post" action="../anfrage.php" data-formular>
          <h2 class="formular-titel">Fahrzeuganfrage</h2>
          <input type="hidden" name="anliegen" value="Fahrzeug aus dem Bestand">
          <input type="hidden" name="fahrzeug" value="' . e($bezug) . '">
          <input type="hidden" name="zurueck" value="fahrzeuge/' . e($f['slug']) . '.html">
          <div class="feld feld-honig" aria-hidden="true"><label for="f-web">Website</label><input id="f-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
          <div class="feld"><label for="f-name">Name</label><input id="f-name" name="name" type="text" autocomplete="name" required></div>
          <div class="feld-paar">
            <div class="feld"><label for="f-mail">E-Mail</label><input id="f-mail" name="email" type="email" autocomplete="email" required></div>
            <div class="feld"><label for="f-tel">Telefon <span class="optional">optional</span></label><input id="f-tel" name="telefon" type="tel" autocomplete="tel"></div>
          </div>
          <div class="feld"><label for="f-nachricht">Nachricht</label><textarea id="f-nachricht" name="nachricht" rows="5" required>Ich interessiere mich für den ' . e($f['titel']) . '. Bitte melden Sie sich bei mir.</textarea></div>
          <div class="feld feld-check"><input id="f-ds" name="datenschutz" type="checkbox" required><label for="f-ds">Ich bin einverstanden, dass meine Angaben zur Bearbeitung der Anfrage verwendet werden. Details in der <a href="../datenschutz.html">Datenschutzerklärung</a>.</label></div>
          <button class="knopf" type="submit">Anfrage senden</button>
        </form>
      </div>
    </div>
  </section>';
    }

    // ---------- Startseite, Weiterleitungen, Sitemap ----------

    private static function startseite(string $root, array $aktiv): void
    {
        $datei = $root . '/index.html';
        $html = (string) file_get_contents($datei);
        $a = strpos($html, self::MARKE_START);
        $b = strpos($html, self::MARKE_ENDE);
        if ($a === false || $b === false || $b < $a) {
            return; // Markierungen fehlen: Startseite nicht anfassen.
        }

        $block = "\n";
        $fokus = $aktiv[0] ?? null;
        if ($fokus) {
            $bild = $fokus['bilder'][0] ?? null;
            $daten = '';
            foreach (array_slice(self::kerndaten($fokus), 0, 4, true) as $k => $v) {
                $daten .= '<div><dt>' . e($k) . '</dt><dd class="zahl">' . e((string) $v) . '</dd></div>';
            }
            $text = trim((string) ($fokus['eigener_text'] ?: $fokus['beschreibung']));
            $text = mb_strimwidth(preg_replace('/\s+/', ' ', $text), 0, 180, ' …');
            $block .= '      <div class="fokus">
        ' . ($bild ? self::bildTag($fokus, $bild, '(max-width:859px) 100vw, 55vw', $fokus['titel'], true, 'fahrzeuge/') : self::platzhalter()) . '
        <div class="fokus-text">
          <span class="eyebrow">Fahrzeug im Fokus</span>
          <h3>' . e($fokus['titel']) . '</h3>
          <p class="fokus-preis zahl">' . e(Format::preis($fokus['preis_brutto'] !== null ? (int) $fokus['preis_brutto'] : null)) . '</p>
          <dl class="daten">' . $daten . '</dl>
          ' . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . '
          <div class="cta-reihe" style="margin-top:.5rem"><a class="knopf" href="fahrzeuge/' . e($fokus['slug']) . '.html">Fahrzeug ansehen</a></div>
        </div>
      </div>
';
        }
        if ($aktiv !== []) {
            $zeilen = '';
            foreach ($aktiv as $f) {
                $vorschau = isset($f['bilder'][0])
                    ? '<img class="fz-thumb" src="fahrzeuge/' . e(Bilder::pfad((int) $f['id'], $f['bilder'][0]['datei'], 480)) . '" width="96" height="72" loading="lazy" decoding="async" alt="">'
                    : '<span class="fz-thumb fz-thumb-leer" aria-hidden="true"></span>';
                $zeilen .= '<tr><td><div class="fz-zeile">' . $vorschau . '<div><a class="modell" href="fahrzeuge/' . e($f['slug']) . '.html">' . e($f['titel']) . '</a>'
                    . ($f['kraftstoff'] ? '<span class="zusatz">' . e((string) $f['kraftstoff']) . ($f['getriebe'] ? ', ' . e((string) $f['getriebe']) : '') . '</span>' : '') . '</div></div></td>'
                    . '<td class="zahl">' . e((string) Format::ez($f['erstzulassung'])) . '</td>'
                    . '<td class="zahl">' . e((string) Format::km($f['kilometer'] !== null ? (int) $f['kilometer'] : null)) . '</td>'
                    . '<td class="zahl">' . ($f['leistung_kw'] !== null ? (int) $f['leistung_kw'] . ' kW' : '') . '</td>'
                    . '<td class="zahl">' . e(Format::preis($f['preis_brutto'] !== null ? (int) $f['preis_brutto'] : null)) . '</td></tr>';
            }
            $block .= '      <div class="tabelle-huelle">
        <table class="bestand">
          <caption>Gesamter Bestand, Stand ' . e(self::datumLang()) . '</caption>
          <thead>
            <tr><th scope="col">Fahrzeug</th><th scope="col">Erstzulassung</th><th scope="col">Laufleistung</th><th scope="col">Leistung</th><th scope="col">Preis</th></tr>
          </thead>
          <tbody>' . $zeilen . '</tbody>
        </table>
      </div>
';
        }
        $block .= '      <div class="cta-reihe" style="margin-top:1.5rem"><a class="knopf" href="fahrzeuge/index.html">Alle Fahrzeuge ansehen</a></div>
      <p class="hinweis">Alle Preise verstehen sich als Endpreise zuzüglich Überführung. Die Angaben zu Kraftstoffverbrauch und CO₂-Emissionen stehen auf der jeweiligen Fahrzeugseite.</p>
      ';
        $neu = substr($html, 0, $a + strlen(self::MARKE_START)) . $block . substr($html, $b);
        if ($neu !== $html) {
            self::schreibe($datei, $neu);
        }
    }

    private static function datumLang(): string
    {
        $monate = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
        return date('j') . '. ' . $monate[(int) date('n')] . ' ' . date('Y');
    }

    private static function weiterleitungen(string $ordner): void
    {
        $zeilen = ["# Automatisch erzeugt vom Fahrzeugmodul. Nicht von Hand ändern."];
        $liste = fm_db()->query('SELECT h.alter_slug, f.slug, f.status, f.ausgeblendet FROM slug_historie h JOIN fahrzeuge f ON f.id = h.fahrzeug_id')->fetchAll();
        foreach ($liste as $r) {
            $ziel = (int) $r['ausgeblendet'] === 1 ? '/fahrzeuge/' : '/fahrzeuge/' . $r['slug'] . '.html';
            $zeilen[] = 'Redirect 301 /fahrzeuge/' . $r['alter_slug'] . '.html ' . $ziel;
        }
        // Ausgeblendete Fahrzeuge führen zur Übersicht statt ins Leere.
        foreach (fm_db()->query('SELECT slug FROM fahrzeuge WHERE ausgeblendet = 1')->fetchAll() as $r) {
            $zeilen[] = 'Redirect 302 /fahrzeuge/' . $r['slug'] . '.html /fahrzeuge/';
        }
        self::schreibe($ordner . '/.htaccess', implode("\n", $zeilen) . "\n");
    }

    private static function sitemap(string $root, array $alle): void
    {
        $basis = rtrim(fm_config()['basis_url'], '/');
        $urls = [];
        foreach (glob($root . '/*.html') ?: [] as $datei) {
            $name = basename($datei);
            if ($name === '404.html') {
                continue;
            }
            $urls[] = [$name === 'index.html' ? $basis . '/' : $basis . '/' . $name, date('Y-m-d', (int) filemtime($datei))];
        }
        $urls[] = [$basis . '/fahrzeuge/', date('Y-m-d')];
        foreach ($alle as $f) {
            if ($f['status'] === 'aktiv' && (int) $f['ausgeblendet'] === 0) {
                $urls[] = [$basis . '/fahrzeuge/' . $f['slug'] . '.html', substr((string) $f['geaendert'], 0, 10)];
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $mod]) {
            $xml .= '  <url><loc>' . e($loc) . '</loc><lastmod>' . e($mod) . "</lastmod></url>\n";
        }
        self::schreibe($root . '/sitemap.xml', $xml . "</urlset>\n");
    }

    private static function schreibe(string $datei, string $inhalt): void
    {
        $tmp = $datei . '.tmp';
        file_put_contents($tmp, $inhalt);
        rename($tmp, $datei);
    }
}
