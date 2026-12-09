#!/usr/bin/env python3
"""Startbestand aus Fabians öffentlicher mobile.de-Händlerseite erzeugen.

Überbrückung, bis die Zugangsdaten zur Search-API vorliegen. Liest die
Fahrzeugliste aus der Händlerseite (eingebettete Daten der Seite) und schreibt
sie im JSON-Format der Search-API nach fahrzeugmodul/startbestand/inserate.json.
Beschreibung, Ausstattung und Verbrauch fehlen dort; die kommen über die API.

Aufruf:  python3 fahrzeugmodul/werkzeuge/startbestand.py <gespeicherte-haendlerseite.html>
"""
import json, re, sys, datetime, pathlib

FARBEN = {"Black": "Schwarz", "White": "Weiß", "Silver": "Silber", "Grey": "Grau", "Gray": "Grau",
          "Red": "Rot", "Blue": "Blau", "Green": "Grün", "Yellow": "Gelb", "Orange": "Orange",
          "Brown": "Braun", "Beige": "Beige", "Gold": "Gold", "Purple": "Violett", "Violet": "Violett"}
KRAFTSTOFF = {"Petrol": "PETROL", "Diesel": "DIESEL", "Electric": "ELECTRICITY", "Hybrid (petrol/electric)": "HYBRID",
              "Hybrid (diesel/electric)": "HYBRID_DIESEL", "LPG": "LPG", "Natural Gas": "CNG"}
GETRIEBE = {"Manual gearbox": "MANUAL_GEAR", "Automatic": "AUTOMATIC_GEAR", "Semi-automatic": "SEMIAUTOMATIC_GEAR"}
KATEGORIE = {"SportsCar": "Sportwagen/Coupé", "Cabrio": "Cabrio/Roadster", "Limousine": "Limousine",
             "OffRoad": "SUV/Geländewagen", "EstateCar": "Kombi", "SmallCar": "Kleinwagen", "Van": "Van/Minibus"}


def zahl(text):
    m = re.match(r"\s*([\d.,]+)", text or "")
    return int(re.sub(r"[.,]", "", m.group(1))) if m else None


def lies_listings(html):
    teile = re.findall(r'self\.__next_f\.push\(\[1,"(.*?)"\]\)', html, re.S)
    payload = "".join(json.loads('"' + t + '"') for t in teile)
    for zeile in re.finditer(r"(?m)^[0-9a-f]+:(\[.*)$", payload):
        if '"searchResults"' not in zeile.group(1):
            continue
        def finde(o):
            if isinstance(o, dict):
                if "searchResults" in o:
                    return o["searchResults"]
                o = list(o.values())
            if isinstance(o, list):
                for w in o:
                    r = finde(w)
                    if r:
                        return r
        sr = finde(json.loads(zeile.group(1)))
        if sr:
            return sr["listings"]
    raise SystemExit("Keine Fahrzeugliste in der Seite gefunden.")


def umrechnen(l):
    a = l.get("attr", {})
    fr = re.match(r"(\d{2})/(\d{4})", a.get("fr", ""))
    hu = a.get("gi")
    merkmale = [m.strip() for h in (l.get("highlights") or []) for m in h.split(",") if m.strip()]
    if hu:
        merkmale.append("HU neu" if hu == "New" else f"HU bis {hu}")
    ad = {
        "mobileAdId": str(l["id"]),
        "make": {"key": l["make"]["localized"].upper(), "localized": l["make"]["localized"]},
        "model": l["model"]["localized"],
        "modelDescription": l.get("subTitle", ""),
        "condition": "USED",
        "category": KATEGORIE.get(a.get("c"), a.get("c")),
        "firstRegistration": f"{fr.group(2)}{fr.group(1)}" if fr else None,
        "mileage": zahl(a.get("ml")),
        "power": zahl(a.get("pw")),
        "cubicCapacity": zahl(a.get("cc")),
        "fuel": KRAFTSTOFF.get(a.get("ft"), a.get("ft")),
        "gearbox": GETRIEBE.get(a.get("tr"), a.get("tr")),
        "exteriorColor": FARBEN.get(a.get("ecol"), a.get("ecol")),
        "doors": a.get("door"),
        "numSeats": zahl(a.get("sc")),
        "emissionClass": re.sub(r"Euro\s?(\d)", r"Euro \1", a.get("emc", "")) or None,
        "price": {"consumerPriceGross": l.get("price", {}).get("grs", {}).get("amount"), "currency": "EUR"},
        "features": merkmale,
        "modificationDate": datetime.datetime.fromtimestamp(l.get("modified", 0)).isoformat(),
        "images": [{"hash": i["uri"].rsplit("/", 1)[-1], "sizes": {"xxxl": "https://" + i["uri"] + "?rule=mo-1600.jpg"}}
                   for i in l.get("images", [])],
    }
    return {k: v for k, v in ad.items() if v not in (None, "", [])}


if __name__ == "__main__":
    html = pathlib.Path(sys.argv[1]).read_text(encoding="utf-8", errors="replace")
    ads = [umrechnen(l) for l in lies_listings(html)]
    ziel = pathlib.Path(__file__).resolve().parent.parent / "startbestand" / "inserate.json"
    ziel.parent.mkdir(exist_ok=True)
    ziel.write_text(json.dumps({
        "_hinweis": "Startbestand von home.mobile.de/KFZTECHNIKGRASSER, Stand " + datetime.date.today().strftime("%d.%m.%Y")
                    + ". Wird durch den Abgleich über die Search-API ersetzt.",
        "ads": ads}, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"{len(ads)} Fahrzeuge -> {ziel}")
