<?php
declare(strict_types=1);

// Abruf des eigenen Bestands über die mobile.de Search-API.
// Doku: https://services.mobile.de/docs/search-api.html
// Ablauf: Suche nach customerNumber (Seiten à 100), danach jedes Inserat
// einzeln laden, weil das Suchergebnis nicht alle Felder enthält.
final class MobileDeQuelle implements Quelle
{
    private const ACCEPT = 'application/vnd.de.mobile.api+json';

    public function __construct(
        private string $benutzer,
        private string $passwort,
        private string $kundennummer,
        private string $basis = 'https://services.mobile.de',
    ) {
        if ($benutzer === '' || $passwort === '' || $kundennummer === '') {
            throw new RuntimeException('mobile.de-Zugangsdaten fehlen in config.php');
        }
    }

    public function name(): string
    {
        return 'mobile.de';
    }

    public function holeInserate(): array
    {
        $inserate = [];
        $seite = 1;
        do {
            $antwort = $this->json('/search-api/search?' . http_build_query([
                'customerNumber' => $this->kundennummer,
                'page.size' => 100,
                'page.number' => $seite,
            ]));
            $treffer = $antwort['ads'] ?? $antwort['searchResult']['ads'] ?? [];
            foreach ($treffer as $kurz) {
                $id = $kurz['mobileAdId'] ?? $kurz['id'] ?? null;
                if ($id === null) {
                    continue;
                }
                $voll = $this->json('/search-api/ad/' . rawurlencode((string) $id));
                $inserate[] = MobileDeAbbildung::normalisiere($voll['ad'] ?? $voll);
            }
            $seiten = (int) ($antwort['maxPages'] ?? $antwort['searchResult']['maxPages'] ?? 1);
            $seite++;
        } while ($seite <= $seiten && $seite <= 20);

        return $inserate;
    }

    public function holeBild(string $url): string
    {
        return $this->anfrage($url, 'image/*', false);
    }

    private function json(string $pfad): array
    {
        $roh = $this->anfrage($this->basis . $pfad, self::ACCEPT, true);
        $daten = json_decode($roh, true);
        if (!is_array($daten)) {
            throw new RuntimeException('mobile.de lieferte kein gültiges JSON für ' . $pfad);
        }
        return $daten;
    }

    private function anfrage(string $url, string $accept, bool $mitAnmeldung): string
    {
        $ch = curl_init($url);
        $kopf = ['Accept: ' . $accept, 'Accept-Encoding: gzip'];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 40,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => $kopf,
            CURLOPT_USERAGENT => 'Grasser-Fahrzeugmodul/1.0',
        ]);
        if ($mitAnmeldung) {
            curl_setopt($ch, CURLOPT_USERPWD, $this->benutzer . ':' . $this->passwort);
        }
        $antwort = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $fehler = curl_error($ch);
        if ($antwort === false || $status >= 400) {
            throw new RuntimeException("Abruf fehlgeschlagen ($status) $url $fehler");
        }
        return (string) $antwort;
    }
}
