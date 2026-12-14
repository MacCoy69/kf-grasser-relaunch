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

    private const FARBEN = [
        'BLACK' => 'Schwarz', 'WHITE' => 'Weiß', 'SILVER' => 'Silber', 'GREY' => 'Grau', 'BLUE' => 'Blau',
        'RED' => 'Rot', 'GREEN' => 'Grün', 'YELLOW' => 'Gelb', 'ORANGE' => 'Orange', 'BROWN' => 'Braun',
        'BEIGE' => 'Beige', 'GOLD' => 'Gold', 'PURPLE' => 'Violett', 'BRONZE' => 'Bronze',
    ];
    private const INNEN = [
        'LEATHER' => 'Vollleder', 'PARTIAL_LEATHER' => 'Teilleder', 'FABRIC' => 'Stoff',
        'VELOUR' => 'Velours', 'ALCANTARA' => 'Alcantara', 'OTHER' => 'Sonstige',
    ];
    private const TUEREN = ['TWO_OR_THREE' => '2/3', 'FOUR_OR_FIVE' => '4/5', 'SIX_OR_SEVEN' => '6/7'];
    private const KATEGORIE = [
        'Cabrio' => 'Cabrio/Roadster', 'SportsCar' => 'Sportwagen/Coupé', 'Limousine' => 'Limousine',
        'EstateCar' => 'Kombi', 'OffRoad' => 'SUV/Geländewagen', 'SmallCar' => 'Kleinwagen', 'Van' => 'Van/Minibus',
    ];
    private const PLAKETTE = [
        'EMISSIONSSTICKER_GREEN' => '4 (Grün)', 'EMISSIONSSTICKER_YELLOW' => '3 (Gelb)',
        'EMISSIONSSTICKER_RED' => '2 (Rot)', 'EMISSIONSSTICKER_NONE' => 'keine',
    ];

    // Ausstattung, die als true kommt. Bewusst nur, was für Käufer eines
    // Sportwagens zählt (ABS, Zentralverriegelung usw. sind selbstverständlich).
    private const AUSSTATTUNG = [
        'navigationSystem' => 'Navigationssystem', 'headUpDisplay' => 'Head-up-Display',
        'electricHeatedSeats' => 'Sitzheizung', 'electricAdjustableSeats' => 'Elektrisch verstellbare Sitze',
        'sportSeats' => 'Sportsitze', 'sportPackage' => 'Sportpaket', 'airSuspension' => 'Luftfederung',
        'dynamicChassisControl' => 'Adaptives Fahrwerk', 'panoramicGlassRoof' => 'Panorama-Dach',
        'sunroof' => 'Schiebedach', 'soundSystem' => 'Soundsystem', 'carplay' => 'Apple CarPlay',
        'androidAuto' => 'Android Auto', 'bluetooth' => 'Bluetooth', 'paddleShifters' => 'Schaltwippen',
        'leatherSteeringWheel' => 'Lederlenkrad', 'multifunctionalWheel' => 'Multifunktionslenkrad',
        'blindSpotMonitor' => 'Totwinkel-Assistent', 'trafficSignRecognition' => 'Verkehrszeichenerkennung',
        'highBeamAssist' => 'Fernlichtassistent', 'automaticRainSensor' => 'Regensensor',
        'ambientLighting' => 'Ambientebeleuchtung', 'alarmSystem' => 'Alarmanlage',
        'tirePressureMonitoring' => 'Reifendruckkontrolle', 'electricTailgate' => 'Elektrische Heckklappe',
        'alloyWheels' => 'Leichtmetallfelgen', 'metallic' => 'Metallic-Lackierung',
        'fullServiceHistory' => 'Scheckheftgepflegt', 'nonSmokerVehicle' => 'Nichtraucherfahrzeug',
        'warranty' => 'Garantie',
    ];
    private const AUSSTATTUNG_WERTE = [
        'headlightType' => ['LED_HEADLIGHTS' => 'LED-Scheinwerfer', 'BI_XENON_HEADLIGHTS' => 'Bi-Xenon-Scheinwerfer',
            'XENON_HEADLIGHTS' => 'Xenon-Scheinwerfer', 'LASER_HEADLIGHTS' => 'Laserscheinwerfer'],
        'climatisation' => ['AUTOMATIC_CLIMATISATION' => 'Klimaautomatik', 'MANUAL_CLIMATISATION' => 'Klimaanlage',
            'AUTOMATIC_CLIMATISATION_2_ZONES' => 'Klimaautomatik (2 Zonen)', 'AUTOMATIC_CLIMATISATION_3_ZONES' => 'Klimaautomatik (3 Zonen)',
            'AUTOMATIC_CLIMATISATION_4_ZONES' => 'Klimaautomatik (4 Zonen)'],
        'speedControl' => ['CRUISE_CONTROL' => 'Tempomat', 'ADAPTIVE_CRUISE_CONTROL' => 'Abstandstempomat'],
        'driveType' => ['ALL_WHEEL' => 'Allradantrieb'],
        'bendingLightsType' => ['BENDING_LIGHTS' => 'Kurvenlicht', 'ADAPTIVE_BENDING_LIGHTS' => 'Adaptives Kurvenlicht'],
    ];
    private const PARKEN = [
        'FRONT_SENSORS' => 'Einparkhilfe vorn', 'REAR_SENSORS' => 'Einparkhilfe hinten',
        'REAR_VIEW_CAM' => 'Rückfahrkamera', 'CAM_360_DEGREES' => '360°-Kamera', 'AUTOMATIC_PARKING' => 'Einparkassistent',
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
        // Highlights von mobile.de zuerst, kommagetrennte Einträge aufteilen.
        foreach ((array) ($ad['highlights'] ?? []) as $merkmal) {
            foreach (explode(',', (string) self::text($merkmal)) as $teil) {
                if (trim($teil) !== '') {
                    $ausstattung[] = trim($teil);
                }
            }
        }
        if (!empty($ad['newHuAu']) && $ad['newHuAu'] !== 'false') {
            $ausstattung[] = 'HU/AU neu';
        } elseif ($hu = self::monat(self::text($ad['generalInspection'] ?? null))) {
            $ausstattung[] = 'HU bis ' . substr($hu, 5, 2) . '/' . substr($hu, 0, 4);
        }
        foreach (self::AUSSTATTUNG_WERTE as $feld => $werte) {
            $schluessel = self::schluessel($ad[$feld] ?? null);
            if ($schluessel !== '' && isset($werte[$schluessel])) {
                $ausstattung[] = $werte[$schluessel];
            }
        }
        foreach ((array) ($ad['parkingAssistants'] ?? []) as $p) {
            if (isset(self::PARKEN[strtoupper((string) $p)])) {
                $ausstattung[] = self::PARKEN[strtoupper((string) $p)];
            }
        }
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

        $verbrauch = array_filter([
            'kombiniert' => self::zahl($ad['consumptions']['fuel']['combined'] ?? $ad['consumptions']['combined']['value'] ?? $ad['consumptionCombined'] ?? null),
            'innerorts' => self::zahl($ad['consumptionInner'] ?? null),
            'ausserorts' => self::zahl($ad['consumptionOuter'] ?? null),
            'einheit' => self::text($ad['consumptionUnit'] ?? null) ?? (isset($ad['consumptions']['fuel']) ? 'l/100 km' : null),
            'co2' => self::zahl($ad['emissions']['combined']['co2'] ?? $ad['co2'] ?? $ad['emissions']['combined']['value'] ?? null),
            'co2_klasse' => self::text($ad['co2Class'] ?? $ad['energyEfficiencyClass'] ?? null),
            'schadstoffklasse' => self::euro(self::text($ad['emissionClass'] ?? null)),
            'plakette' => self::PLAKETTE[self::schluessel($ad['emissionSticker'] ?? null)] ?? self::text($ad['emissionSticker'] ?? null),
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
            'kategorie' => self::KATEGORIE[self::text($ad['category'] ?? null) ?? ''] ?? self::text($ad['category'] ?? null),
            'erstzulassung' => self::monat(self::text($ad['firstRegistration'] ?? null)),
            'kilometer' => self::ganz($ad['mileage'] ?? null),
            'leistung_kw' => self::ganz($ad['power'] ?? null),
            'hubraum' => self::ganz($ad['cubicCapacity'] ?? null),
            'kraftstoff' => self::KRAFTSTOFF[self::schluessel($ad['fuel'] ?? null)] ?? self::text($ad['fuel'] ?? null),
            'getriebe' => self::GETRIEBE[self::schluessel($ad['gearbox'] ?? null)] ?? self::text($ad['gearbox'] ?? null),
            'farbe' => self::FARBEN[self::schluessel($ad['exteriorColor'] ?? null)] ?? self::text($ad['exteriorColor'] ?? null),
            'herstellerfarbe' => self::wortgross(self::text($ad['manufacturerColorName'] ?? null)),
            'innenausstattung' => trim(implode(', ', array_filter([
                self::INNEN[self::schluessel($ad['interiorType'] ?? null)] ?? self::text($ad['interiorType'] ?? null),
                self::FARBEN[self::schluessel($ad['interiorColor'] ?? null)] ?? self::text($ad['interiorColor'] ?? null),
            ]))) ?: null,
            'tueren' => self::TUEREN[self::schluessel($ad['doors'] ?? null)] ?? self::text($ad['doors'] ?? null),
            'sitze' => self::ganz($ad['seats'] ?? $ad['numSeats'] ?? null),
            'vorbesitzer' => self::ganz($ad['numberOfPreviousOwners'] ?? null),
            'preis_brutto' => $brutto !== null ? (int) round($brutto) : null,
            'mwst_satz' => $mwst ?: null,
            'beschreibung' => self::beschreibung($ad),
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
                $kandidat = $bild['sizes'][$groesse] ?? $bild[$groesse] ?? null;
                if (is_string($kandidat) && $kandidat !== '') {
                    $url = $kandidat;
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
            // Bild-ID aus der Adresse (…/images/36/<uuid>?rule=…) ist stabil und
            // gleich zum Startbestand; sonst Hash von mobile.de.
            $schluessel = preg_match('#/images/[0-9a-f]{2}/([0-9a-f\-]{36})#', $url, $m) ? $m[1] : (string) ($bild['hash'] ?? sha1($url));
            $ergebnis[] = ['schluessel' => $schluessel, 'url' => $url];
        }
        return $ergebnis;
    }

    /** mobile.de-Markup: \\ = Zeilenumbruch, doppelt = Absatz, ** = fett. */
    private static function beschreibung(array $ad): ?string
    {
        $roh = self::text($ad['description'] ?? null);
        if ($roh === null || $roh === '') {
            $roh = self::text($ad['plainTextDescription'] ?? null);
            return $roh === '' ? null : $roh;
        }
        // In PHP-Literalen: '\\\\\\\\' = vier echte Backslashes (Absatz), '\\\\' = zwei (Umbruch).
        $text = str_replace(['\\\\\\\\', '\\\\', '**'], ["\n\n", "\n", ''], $roh);
        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    private static function euro(?string $wert): ?string
    {
        return $wert === null ? null : (preg_replace('/^EURO\s?(\d)(.*)$/i', 'Euro $1$2', $wert) ?: $wert);
    }

    // 'INDISCHROT' -> 'Indischrot', 'GT SILBER METALLIC' -> 'GT Silber Metallic'
    private static function wortgross(?string $wert): ?string
    {
        if ($wert === null || $wert === '' || $wert !== mb_strtoupper($wert)) {
            return $wert;
        }
        return implode(' ', array_map(fn($w) => mb_strlen($w) <= 2 ? $w : mb_convert_case(mb_strtolower($w), MB_CASE_TITLE), explode(' ', $wert)));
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

    /** Code in Großbuchstaben, '' wenn nicht vorhanden (sicher als Array-Schlüssel). */
    private static function schluessel(mixed $wert): string
    {
        if (is_array($wert)) {
            $wert = $wert['key'] ?? $wert['value'] ?? null;
        }
        return $wert === null ? '' : strtoupper((string) $wert);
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
