# So ist alles aufgebaut

```
webseite/vorlage.html ─┐
karte/land.txt ────────┼─ webseite/bauen.py ─┬─ gebaut/vorschau.html      (zum Anschauen)
daten/ ────────────────┤                     ├─ gebaut/fischland-entdecken.zip (Plugin)
betreiber.json ────────┘                     └─ gebaut/seite.html ─ android/bauen.sh ─ gebaut/app.apk
```

## Die Seite

Alles steckt in einer HTML-Datei: Gestaltung, Programm und feste Daten. Es gibt keine fremden Bibliotheken, keine Cookies und keine Aufrufe bei anderen Firmen.
Gemerktes, Ort und Hell oder Dunkel speichert der Browser nur auf dem Gerät.

Wichtige Stellen in `webseite/vorlage.html`:

| Name | Inhalt |
| --- | --- |
| `P` | Alle Ziele: Restaurants, Museen, Sehenswürdigkeiten und mehr |
| `O` | Die elf Orte mit Länge, Breite, Bild und Kurztext |
| `S` | Strände |
| `SK` | Strandkorbvermieter |
| `B` | Ärzte, Ämter, Müllabfuhr und andere Anlaufstellen |
| `V` | Die Ansichten. Jede Funktion darin gibt den HTML-Text einer Seite zurück |
| `draw()` | Zeichnet die aktuelle Ansicht |

## Das Plugin

Eine PHP-Datei. Sie liefert die Seite unter lesbaren Adressen wie `/termine` oder `/ort/zingst` aus und setzt die aktuellen Daten ein.

- **Prüfung:** Fehlerhafte Inhalte gehen nie online.
- **Wetter:** Der Server fragt höchstens alle 25 Minuten nach. Der Browser der Besucher spricht nur mit dem eigenen Server.
- **Zähler:** Zählt Aufrufe pro Tag, ohne IP-Adressen zu speichern.
- **Tipps:** Landen als private Beiträge in WordPress und kommen zusätzlich per E-Mail.

## Der Kartenumriss

`karte/land.py` schneidet die Küstenlinie aus GSHHG aus und vereinfacht sie. Umrechnung auf der Karte: `x = (Länge − 12,26) × 1000`, `y = (54,5 − Breite) × 1720`.
