# Fischland entdecken

Website und Android-App für Fischland, Darß und Zingst, dazu Ribnitz-Damgarten, Graal-Müritz, Barth und Marlow.
Sie zeigt Strände, Termine, Restaurants, Museen, Kino, Parkplätze, Apothekennotdienst, Abfallkalender und Wetter.
Kostenlos, ohne Werbung, ohne Benutzerkonto und ohne bezahlte Plätze.

Im Netz: <https://www.fischland-entdecken.de>

Ein Projekt von André Knappik aus Ribnitz-Damgarten.

## Was drin ist

| Ordner | Inhalt |
| --- | --- |
| `webseite/` | Die Seite selbst: eine einzige HTML-Datei ohne fremde Bibliotheken, dazu das Bauprogramm |
| `daten/` | Termine, Kinoprogramm und Notdienste als **Beispiele** |
| `karte/` | Umriss der Region und das Programm, das ihn erzeugt |
| `wordpress-plugin/` | Das Plugin, das die Seite ausliefert, Inhalte prüft, Tipps annimmt und das Wetter holt |
| `android/` | Die Android-App, eine schlanke Hülle um die Website |
| `flyer/` | Vorlagen der Flyer |
| `tests/` | Automatischer Test im Browser |
| `docs/` | Anleitungen |

## Schnell ausprobieren

Du brauchst Python 3.9 oder neuer und Node.js.

```sh
python3 webseite/bauen.py
python3 -m http.server 8000
```

Dann im Browser <http://localhost:8000/gebaut/vorschau.html> öffnen.

## Anleitungen

- [Auf dem eigenen Server installieren](docs/installation.md)
- [Inhalte pflegen](docs/inhalte.md)
- [Android-App bauen](docs/android.md)
- [So ist alles aufgebaut](docs/aufbau.md)

## Mitmachen

Ein Termin fehlt, eine Telefonnummer stimmt nicht oder etwas geht nicht? Schreib ein Issue oder nutze „Tipp geben“ auf der Website.
Änderungen am Code sind als Pull Request willkommen. Bitte vorher `python3 tests/test_seite.py` laufen lassen.

## Lizenz

Der Code steht unter der **GNU General Public License, Version 3 oder neuer** ([LICENSE](LICENSE)).
Du darfst ihn nutzen, ändern und weitergeben. Gibst du eine geänderte Fassung weiter, muss auch deren Quellcode offen sein.

**Nicht frei** sind der Name „Fischland entdecken“, das Logo und die Flyer. Für eine eigene Seite nimm bitte einen eigenen Namen und ein eigenes Logo.
Einzelheiten und alle fremden Bestandteile stehen in [LIZENZEN.md](LIZENZEN.md).

Alle Angaben ohne Gewähr. Dies ist keine amtliche Seite der Gemeinden.
