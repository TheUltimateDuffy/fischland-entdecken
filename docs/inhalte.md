# Inhalte pflegen

## Im laufenden Betrieb

Alle Inhalte sind in WordPress Beiträge vom Typ „Bausteine“ im Menü „Fischland“. Das Plugin prüft jeden Baustein beim Speichern.
Ist etwas falsch, bleibt der letzte gute Stand auf der Seite. Was die Prüfung ergeben hat, steht auf der Seite „Fischland“.

| Baustein | Inhalt |
| --- | --- |
| `termine-JJJJ-MM` | Termine eines Monats |
| `kino` | Kinoprogramm |
| `notdienst` | Apothekennotdienst |
| `seite-01` bis `seite-06` | Die Seite selbst, in Teilen |
| `seite-freigabe` | Prüfsumme (SHA-256) der ganzen Seite. Erst wenn sie stimmt, geht eine neue Fassung online |

### Termine

Eine JSON-Liste, je Zeile ein Termin:

```json
{"d":"2027-07-03","z":"11:00","o":"Born","n":"Hafenfest","b":"2027-07-04","s":"Hafen","h":"Eintritt frei","t":"Eigene Beschreibung","u":"https://example.org"}
```

`d` Datum, `z` Beginn, `o` Ort, `n` Name, `b` letzter Tag, `s` Spielort, `h` Hinweis, `t` Beschreibung, `u` Quelle.
Pflicht sind `d`, `o`, `n` und `s`. `s` darf leer sein.

### Kino

```json
{"stand":"2027-07-01","k":[["ck","2027-07-03","20:00","Beispielfilm","Zusatz"]],"kw":[["fc","2027-07-03","Beispielfilm",["17:00","20:00"]]]}
```

`k` sind die Kinos in der Region, `kw` die Kinos in Rostock und Stralsund.

### Notdienst

Je Zeile: Beginn, Ende, Apotheke, Anschrift, Telefon, Breite, Länge.

```json
[["2027-07-03T08:00","2027-07-04T08:00","Beispiel-Apotheke","Musterstraße 1, 18311 Ribnitz-Damgarten","03821 000000",54.245,12.431]]
```

## In diesem Ordner

- Termine: `daten/veranstaltungen.csv`
- Kino und Notdienst: `daten/kino.json` und `daten/notdienst.json`
- Strände, Restaurants, Ärzte, Parkplätze und alle Texte: in `webseite/vorlage.html`

Nach jeder Änderung `python3 webseite/bauen.py` starten.
