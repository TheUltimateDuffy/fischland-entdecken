# Auf dem eigenen Server installieren

Du brauchst WordPress ab 6.0 mit PHP ab 7.4 und einen Apache-Server mit `.htaccess`.
Auf dem eigenen Rechner brauchst du Python 3.9 oder neuer und Node.js.

## 1. Eigene Angaben eintragen

```sh
cp betreiber.beispiel.json betreiber.json
```

Trage in `betreiber.json` Name, Anschrift, Telefon, E-Mail und deinen Hoster ein. Daraus entstehen Impressum und Datenschutzerklärung.
Die Datei wird nicht mit hochgeladen, sie steht in `.gitignore`.

**Wichtig:** Lies beide Texte selbst durch und passe sie an. Sie beschreiben die Originalseite und sind keine Rechtsberatung.

## 2. Name, Logo und Adresse austauschen

- Name „Fischland entdecken“ in `webseite/vorlage.html`, `webseite/bauen.py`, im Plugin und in `android/`
- Logo und Symbole in `wordpress-plugin/fischland-entdecken/assets/`
- Bilder `strand.jpg` (2000 × 1124) und `teilen.jpg` (1200 × 630)
- Adresse `fischland-entdecken.de` in `webseite/`, im Plugin und in `android/`

## 3. Bauen

```sh
python3 webseite/bauen.py
```

Danach liegt das fertige Plugin in `gebaut/fischland-entdecken.zip`.

## 4. Hochladen

1. In WordPress unter „Plugins“, „Neues Plugin hinzufügen“, „Plugin hochladen“ die ZIP-Datei wählen und aktivieren.
2. Im Menü „Fischland“ öffnen. Dort steht ein geheimer Vorschau-Link.
3. Alles anschauen. Erst wenn du auf „online“ stellst, sehen andere die Seite.

Liegt WordPress in einem Unterordner wie `/blog`, zeigt das Plugin die Seite trotzdem unter der Hauptadresse. Dafür schreibt es eine `index.php` und einen Abschnitt in die `.htaccess` im Hauptordner. Mach vorher eine Sicherung.
