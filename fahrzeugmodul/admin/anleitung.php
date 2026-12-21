<?php
// Kurzanleitung für den Adminbereich (Angebot, Punkt 4.2). Wird in app.php eingebunden.
$hilfe = trim((string) (fm_config()['stoerung_an'] ?? ''));
?>
<p class="a-druck-aus"><a href="index.php" class="a-zurueck">← Alle Fahrzeuge</a></p>
<div class="a-kopfzeile">
  <div>
    <h1>Kurzanleitung Fahrzeugverwaltung</h1>
    <p class="a-matt">Grasser Cars · Stand Dezember 2026</p>
  </div>
  <button type="button" class="k-zweit a-druck-aus" onclick="window.print()">Drucken</button>
</div>

<section class="a-karte a-anleitung">
  <h2>Das Wichtigste in Kürze</h2>
  <ul>
    <li><b>Ihre Fahrzeuge pflegen Sie weiter bei mobile.de</b> — am Rechner oder in der App, so wie bisher.</li>
    <li>Die Website holt sich die Fahrzeuge <b>alle 30 Minuten</b> selbst ab, mit Daten, Text und allen Fotos.</li>
    <li>Hier im Adminbereich geben Sie <b>keine Fahrzeugdaten</b> ein. Sie bestimmen nur, <b>wie</b> die Fahrzeuge auf der Website erscheinen.</li>
  </ul>
</section>

<section class="a-karte a-anleitung">
  <h2>1. Anmelden und abmelden</h2>
  <ol>
    <li>Öffnen Sie <b>www.grassercars.de/admin/</b> im Browser.</li>
    <li>Geben Sie Benutzername und Passwort ein und klicken Sie auf <b>Anmelden</b>.</li>
    <li>Zum Schluss oben rechts auf <b>Abmelden</b> klicken. Nach acht Stunden ohne Aktivität werden Sie automatisch abgemeldet.</li>
  </ol>
  <p>Nach fünf falschen Versuchen ist die Anmeldung 15 Minuten gesperrt. Passwort vergessen? Wunderwald Media richtet Ihnen ein neues ein.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>2. Neues Fahrzeug, neuer Preis, neue Fotos</h2>
  <p>Alles bei <b>mobile.de</b> eintragen. Spätestens nach 30 Minuten steht es auf der Website.</p>
  <p>Soll es sofort erscheinen? Auf der Startseite des Adminbereichs auf <b>Jetzt aktualisieren</b> klicken.</p>
  <p>Neue Fahrzeuge erscheinen <b>oben in der Liste</b>, direkt unter den hervorgehobenen.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>3. Fahrzeug verkauft</h2>
  <p>Beenden oder löschen Sie das Inserat bei mobile.de. Beim nächsten Abgleich nimmt die Website das Fahrzeug aus dem Bestand und von der Startseite.</p>
  <p>Die Seite des Fahrzeugs bleibt als Referenz erhalten und zeigt den Hinweis <b>„verkauft“</b>. Im Adminbereich steht es dann unter <b>Verkauft (Referenzseiten)</b>. Soll die Referenzseite verschwinden, klicken Sie dort auf <b>Ausblenden</b>.</p>
  <p>Die drei zuletzt verkauften Fahrzeuge erscheinen auf der Fahrzeugübersicht im Abschnitt <b>„Zuletzt verkauft“</b> — ohne Preis, als Beleg dafür, welche Fahrzeuge bei Ihnen stehen. Soll ein Fahrzeug dort nicht auftauchen, klicken Sie in der Liste <b>Verkauft</b> auf <b>In „Zuletzt verkauft“</b>; der Knopf wechselt dann zu <b>Nicht in „Zuletzt verkauft“</b>.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>4. Reihenfolge und Startseite</h2>
  <ul>
    <li><b>↑ ↓</b> verschieben ein Fahrzeug in der Liste nach oben oder unten. So erscheint es auch auf der Website.</li>
    <li><b>☆ Stern</b> hebt ein Fahrzeug hervor: Es steht dann immer oben. Das <b>erste hervorgehobene</b> Fahrzeug zeigt die Startseite groß als <b>„Fahrzeug im Fokus“</b>.</li>
    <li>Ist kein Fahrzeug hervorgehoben, zeigt die Startseite das oberste Fahrzeug der Liste.</li>
  </ul>
</section>

<section class="a-karte a-anleitung">
  <h2>5. Fahrzeug ausblenden</h2>
  <p>Mit <b>Ausblenden</b> verschwindet ein Fahrzeug nur von der Website, bei mobile.de bleibt es stehen — zum Beispiel, wenn es reserviert ist. Mit <b>Zeigen</b> ist es wieder da. Ausgeblendete Fahrzeuge sind in der Liste blass dargestellt.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>6. Eigene Überschrift und eigener Text</h2>
  <p>Klicken Sie auf den Namen eines Fahrzeugs. Unter <b>Darstellung auf der Website</b> können Sie</p>
  <ul>
    <li>eine <b>eigene Überschrift</b> eintragen, etwa „Porsche 911 Carrera 4S (991) — Approved“,</li>
    <li>einen <b>eigenen Verkaufstext</b> schreiben, der statt des mobile.de-Textes erscheint. Den mobile.de-Text sehen Sie unter <b>Text von mobile.de anzeigen</b>.</li>
  </ul>
  <p>Bleibt ein Feld leer, nimmt die Website automatisch die Angaben von mobile.de. Mit <b>Speichern</b> ist die Website sofort aktualisiert. Ihre eigenen Texte bleiben erhalten, auch wenn sich bei mobile.de etwas ändert.</p>
  <p><b>Adresse der Seite:</b> nur ändern, wenn es wirklich nötig ist. Die alte Adresse leitet automatisch auf die neue weiter.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>7. Bilder</h2>
  <ul>
    <li><b>↑ ↓</b> ändern die Reihenfolge in der Galerie.</li>
    <li><b>☆ Stern</b> macht ein Bild zum <b>Titelbild</b>: Es erscheint in der Übersicht, auf der Startseite und als erstes Bild.</li>
    <li><b>Ausblenden</b> nimmt ein Bild von der Website, ohne es zu löschen. <b>Zeigen</b> holt es zurück.</li>
    <li>Löschen Sie ein Bild bei mobile.de, blendet die Website es automatisch aus.</li>
    <li>Unter <b>Eigene Bilder hinzufügen</b> können Sie zusätzliche Fotos hochladen (JPEG, PNG oder WebP, bis 15 MB). Diese Bilder lassen sich auch wieder löschen.</li>
  </ul>
</section>

<section class="a-karte a-anleitung">
  <h2>8. Fahrzeug ohne mobile.de-Inserat anlegen</h2>
  <p>Für Kommissionsware oder Fahrzeuge, die erst noch kommen:</p>
  <ol>
    <li>Oben rechts auf <b>+ Fahrzeug anlegen</b> klicken.</li>
    <li>Mindestens <b>Marke</b> und <b>Modell</b> ausfüllen, alles Weitere nach Bedarf. Preis leer lassen ergibt „Preis auf Anfrage“.</li>
    <li>Fotos auswählen und auf <b>Fahrzeug anlegen</b> klicken.</li>
  </ol>
  <p>Ist das Fahrzeug verkauft, auf <b>Als verkauft markieren</b> klicken. Stellen Sie es später doch bei mobile.de ein, löschen Sie den manuellen Eintrag mit <b>Fahrzeug löschen</b>, damit es nicht doppelt erscheint.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>9. Stand der Datenübernahme</h2>
  <ul>
    <li><b>✓</b> bedeutet: Der letzte Abgleich mit mobile.de hat geklappt. Daneben steht, was sich geändert hat.</li>
    <li><b>⚠</b> bedeutet: mobile.de war nicht erreichbar oder hat einen Fehler gemeldet. Die Website zeigt dann einfach weiter den letzten guten Stand — nichts geht verloren.</li>
    <li>Klappt es mehrmals hintereinander nicht, wird Wunderwald Media automatisch per E-Mail benachrichtigt und kümmert sich darum.</li>
  </ul>
</section>

<section class="a-karte a-anleitung">
  <h2>10. Anfragen von der Website</h2>
  <p>Anfragen aus dem Kontaktformular und von den Fahrzeugseiten kommen als E-Mail an <b>info@grassercars.de</b>. Bei Fahrzeuganfragen steht das Fahrzeug im Betreff. Antworten Sie einfach direkt auf die E-Mail — sie geht an die Person, die angefragt hat.</p>
</section>

<section class="a-karte a-anleitung">
  <h2>Tipps für gute Fahrzeugseiten</h2>
  <ul>
    <li><b>Verbrauch und CO₂</b> bei mobile.de vollständig eintragen. Die Website zeigt sie auf jeder Fahrzeugseite an.</li>
    <li>Das <b>stärkste Foto</b> als Titelbild wählen, am besten schräg von vorn bei gutem Licht. Möglichst bei allen Fahrzeugen dieselbe Bildfolge.</li>
    <li>Im eigenen Text erzählen, was das Fahrzeug besonders macht: Historie, Pflege, Ausstattung. Wörter wie „günstig“ oder „nur heute“ passen nicht zum Auftritt.</li>
  </ul>
</section>

<section class="a-karte a-anleitung">
  <h2>Hilfe</h2>
  <p>Bei Fragen oder Problemen: <b>Wunderwald Media</b><?= $hilfe !== '' ? ', <a href="mailto:' . e($hilfe) . '">' . e($hilfe) . '</a>' : '' ?>.</p>
</section>
