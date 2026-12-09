<?php
declare(strict_types=1);

// Übersetzt ein Inserat im JSON-Format der mobile.de Search-API
// (Accept: application/vnd.de.mobile.api+json) in das eigene Datenmodell.
// Tolerant geschrieben: Werte dürfen als Text oder als Objekt mit
// localized/value/key kommen. Mit der ersten echten Antwort gegenprüfen.
final class MobileDeAbbildung
{
    private const KRAFTSTOFF = [
        'PETROL' => 'Benzin', 'DIESEL' => 'Diesel', 'ELECTRICITY' => 'Elektro',
        'HYBRID' => 'Hybrid (Benzin/Elektro)', 'HYBRID_DIESEL' => 'Hybrid (Diesel/Elektro)',
        'LPG' => 'Autogas (LPG)', 'CNG' => 'Erdgas (CNG)', 'HYDROGENIUM' => 'Wasserstoff',
        'ETHANOL' => 'Ethanol', 'OTHER' => 'Sonstige',
    ];
    private const GETRIEBE = [
        'MANUAL_GEAR' => 'Schaltgetriebe', 'AUTOMATIC_GEAR' => 'Automatik',
        'SEMIAUTOMATIC_GEAR' => 'Halbautomatik',
    ];
    private const ZUSTAND = ['NEW' => 'Neufahrzeug', 'USED' => 'Gebrauchtfahrzeug'];

    // Ausstattungsmerkmale, die als true/false kommen. Erweiterbar.
    private const AUSSTATTUNG = [
        'navigationSystem' => 'Navigationssystem', 'sunroof' => 'Schiebedach',
        'headUpDisplay' => 'Head-up-Display', 'electricHeatedSeats' => 'Sitzheizung',
        'electricAdjustableSeats' => 'Elektrisch verstellbare Sitze', 'cruiseControl' => 'Tempomat',
        'parkingSensors' => 'Einparkhilfe', 'rearCamera' => 'Rückfahrkamera',
        'alloyWheels' => 'Leichtmetallfelgen', 'xenonHeadlights' => 'Xenonscheinwerfer',
        'ledHeadlights' => 'LED-Scheinwerfer', 'bluetooth' => 'Bluetooth',
        'carplay' => 'Apple CarPlay', 'androidAuto' => 'Android Auto',
        'sportPackage' => 'Sportpaket', 'sportSeats' => 'Sportsitze',
        'fullServiceHistory' => 'Scheckheftgepflegt', 'nonSmokerVehicle' => 'Nichtraucherfahrzeug',
        'warranty' => 'Garantie', 'leatherSteeringWheel' => 'Lederlenkrad',
        'climateControl' => 'Klimaautomatik', 'airConditioning' => 'Klimaanlage',
        'soundSystem' => 'Soundsystem', 'keylessEntry' => 'Keyless Entry',
    ];

    /** @param array<string, mixed> $ad */
    public static function normalisiere(array $ad): array
    {
        $id = self::text($ad['mobileAdId'] ?? $ad['id'] ?? null);
        if ($id === null || $id === '') {
            throw new RuntimeException('Inserat ohne mobileAdId');
        }

        $preis = $ad['price'] ?? [];
        $brutto = self::zahl($preis['consumerPriceGross'] ?? $preis['consumerPrice']['amount'] ?? $preis['amount'] ?? null);
        $mwst = self::zahl($preis['vatRate'] ?? null);

        $ausstattung = [];
        foreach (self::AUSSTATTUNG as $feld => $bezeichnung) {
            if (!empty($ad[$feld]) && $ad[$feld] !== 'false') {
                $ausstattung[] = $bezeichnung;
            }
        }
        foreach ((array) ($ad['features'] ?? []) as $merkmal) {
            $t = self::text($merkmal);
            if ($t) {
                $ausstattung[] = $t;
            }
        }
        foreach ((array) ($ad['highlights'] ?? []) as $merkmal) {
            $t = self::text($merkmal);
            if ($t) {
                $ausstattung[] = $t;
            }
        }

        $verbrauch = array_filter([
            'kombiniert' => self::zahl($ad['consumptions']['combined']['value'] ?? $ad['consumptionCombined'] ?? null),
            'innerorts' => self::zahl($ad['consumptionInner'] ?? null),
            'ausserorts' => self::zahl($ad['consumptionOuter'] ?? null),
            'einheit' => self::text($ad['consumptionUnit'] ?? null),
            'co2' => self::zahl($ad['co2'] ?? $ad['emissions']['combined']['value'] ?? null),
            'co2_klasse' => self::text($ad['co2Class'] ?? $ad['energyEfficiencyClass'] ?? null),
            'schadstoffklasse' => self::text($ad['emissionClass'] ?? null),
            'plakette' => self::text($ad['emissionSticker'] ?? null),
            'envkv_konform' => isset($ad['envkvCompliant']) ? (bool) $ad['envkvCompliant'] : null,
            'wltp' => $ad['wltpValues'] ?? null,
        ], fn($w) => $w !== null && $w !== '' && $w !== []);

        return [
            'mobile_id' => $id,
            'interne_nummer' => self::text($ad['internalNumber'] ?? null),
            'marke' => self::schoen(self::text($ad['make'] ?? '') ?? ''),
            'modell' => self::text($ad['model'] ?? '') ?? '',
            'modellbeschreibung' => trim(self::text($ad['modelDescription'] ?? '') ?? ''),
            'zustand' => self::ZUSTAND[self::schluessel($ad['condition'] ?? null)] ?? self::text($ad['condition'] ?? null),
            'kategorie' => self::text($ad['category'] ?? null),
            'erstzulassung' => self::monat(self::text($ad['firstRegistration'] ?? null)),
            'kilometer' => self::ganz($ad['mileage'] ?? null),
            'leistung_kw' => self::ganz($ad['power'] ?? null),
            'hubraum' => self::ganz($ad['cubicCapacity'] ?? null),
            'kraftstoff' => self::KRAFTSTOFF[self::schluessel($ad['fuel'] ?? null)] ?? self::text($ad['fuel'] ?? null),
            'getriebe' => self::GETRIEBE[self::schluessel($ad['gearbox'] ?? null)] ?? self::text($ad['gearbox'] ?? null),
            'farbe' => self::text($ad['exteriorColor'] ?? null),
            'herstellerfarbe' => self::text($ad['manufacturerColorName'] ?? null),
            'innenausstattung' => trim(implode(', ', array_filter([
                self::text($ad['interiorType'] ?? null), self::text($ad['interiorColor'] ?? null),
            ]))) ?: null,
            'tueren' => self::text($ad['doors'] ?? null),
            'sitze' => self::ganz($ad['numSeats'] ?? null),
            'vorbesitzer' => self::ganz($ad['numberOfPreviousOwners'] ?? null),
            'preis_brutto' => $brutto !== null ? (int) round($brutto) : null,
            'mwst_satz' => $mwst ?: null,
            'beschreibung' => self::text($ad['plainTextDescription'] ?? $ad['description'] ?? null),
            'ausstattung' => array_values(array_unique($ausstattung)),
            'verbrauch' => $verbrauch,
            'quelle_geaendert' => self::text($ad['modificationDate'] ?? null),
            'bilder' => self::bilder($ad['images'] ?? []),
            'rohdaten' => $ad,
        ];
    }

    /** @return array<int, array{schluessel:string,url:string}> */
    private static function bilder(mixed $bilder): array
    {
        $ergebnis = [];
        foreach ((array) $bilder as $bild) {
            if (!is_array($bild)) {
                continue;
            }
            // Neues Format: hash + sizes{xxxl,xxl,...}; altes Format: representation[{size,url}]
            $url = null;
            foreach (['xxxl', 'xxl', 'xl', 'l', 'm'] as $groesse) {
                if (!empty($bild['sizes'][$groesse])) {
                    $url = $bild['sizes'][$groesse];
                    break;
                }
            }
            if ($url === null && !empty($bild['representation'])) {
                foreach ((array) $bild['representation'] as $r) {
                    if (in_array($r['size'] ?? '', ['XXXL', 'XXL', 'XL'], true)) {
                        $url = $r['url'] ?? null;
                        break;
                    }
                }
            }
            $url ??= $bild['url'] ?? null;
            if (!$url) {
                continue;
            }
            if (str_starts_with($url, '//')) {
                $url = 'https:' . $url;
            }
            $ergebnis[] = ['schluessel' => (string) ($bild['hash'] ?? sha1($url)), 'url' => $url];
        }
        return $ergebnis;
    }

    private static function text(mixed $wert): ?string
    {
        if (is_array($wert)) {
            $wert = $wert['localized'] ?? $wert['value'] ?? $wert['key'] ?? null;
        }
        if ($wert === null || is_bool($wert)) {
            return null;
        }
        return trim((string) $wert);
    }

    private static function schluessel(mixed $wert): ?string
    {
        if (is_array($wert)) {
            $wert = $wert['key'] ?? $wert['value'] ?? null;
        }
        return $wert === null ? null : strtoupper((string) $wert);
    }

    private static function zahl(mixed $wert): ?float
    {
        if (is_array($wert)) {
            $wert = $wert['value'] ?? $wert['amount'] ?? null;
        }
        if ($wert === null || $wert === '') {
            return null;
        }
        return is_numeric($wert) ? (float) $wert : (float) str_replace(',', '.', preg_replace('/[^0-9,.\-]/', '', (string) $wert));
    }

    private static function ganz(mixed $wert): ?int
    {
        $z = self::zahl($wert);
        return $z === null ? null : (int) round($z);
    }

    // '201609' oder '2016-09' -> '2016-09'
    private static function monat(?string $wert): ?string
    {
        if (!$wert) {
            return null;
        }
        if (preg_match('/^(\d{4})-?(\d{2})/', $wert, $m)) {
            return $m[1] . '-' . $m[2];
        }
        return null;
    }

    // 'PORSCHE' -> 'Porsche', 'MERCEDES-BENZ' -> 'Mercedes-Benz', 'BMW' bleibt
    private static function schoen(string $marke): string
    {
        if ($marke === '' || $marke !== strtoupper($marke) || strlen($marke) <= 3) {
            return $marke;
        }
        return implode('-', array_map(fn($t) => mb_convert_case(mb_strtolower($t), MB_CASE_TITLE), explode('-', $marke)));
    }
}
