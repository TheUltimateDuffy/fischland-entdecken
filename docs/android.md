# Android-App bauen

Die App zeigt die Website in einem Fenster (WebView). Beim Start holt sie den neuesten Stand. Ohne Netz zeigt sie den zuletzt geladenen oder den mitgelieferten.
Deshalb braucht eine Änderung an der Website keine neue App.

## Das brauchst du

Unter Debian oder Ubuntu:

```sh
sudo apt install aapt dalvik-exchange apksigner zipalign default-jdk-headless libandroid-23-java
pip install playwright && playwright install chromium
```

Die App ist für Android ab 7.0 (API 24) gebaut. Für den Play Store sind ein höheres `targetSdkVersion` und das App-Bundle-Format nötig, das leistet dieses kleine Bauprogramm nicht.

## Eigener Schlüssel

Jede App muss unterschrieben sein. Lege einmal einen eigenen Schlüssel an und bewahre ihn sicher auf. Ohne ihn kannst du deine App später nicht mehr aktualisieren.

```sh
keytool -genkeypair -keystore ~/meine-app.jks -alias app -keyalg RSA -keysize 4096 -validity 10000
```

**Lade den Schlüssel und das Passwort nie auf GitHub hoch.**

## Bauen

Ändere vorher `package`, Name und `versionCode` in `android/AndroidManifest.xml`, dazu Paketname und Adresse in `Start.java`.

```sh
python3 webseite/bauen.py
SCHLUESSEL=~/meine-app.jks PASSWORT_DATEI=~/passwort.txt sh android/bauen.sh
```

Die fertige App liegt in `gebaut/app.apk`. Kopierst du sie nach `wordpress-plugin/fischland-entdecken/app/fischland-entdecken.apk` und baust das Plugin neu, bietet das Plugin sie zum Herunterladen an.
