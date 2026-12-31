#!/bin/sh
# Baut die App. Anleitung: docs/android.md
# Fischland entdecken. Copyright 2026 André Knappik. SPDX-License-Identifier: GPL-3.0-or-later
set -e
cd "$(dirname "$0")"
: "${SCHLUESSEL:?Bitte SCHLUESSEL=/pfad/zum/schluessel.jks setzen}" "${PASSWORT_DATEI:?Bitte PASSWORT_DATEI=/pfad/zum/passwort.txt setzen}"
J="${ANDROID_JAR:-/usr/lib/android-sdk/platforms/android-23/android.jar}"
unset JAVA_TOOL_OPTIONS
python3 inhalt.py
rm -rf o gen; mkdir -p o/k gen ../gebaut
aapt package -f -m -J gen -M AndroidManifest.xml -S res -A assets -I "$J" -F o/a.apk
javac -nowarn -source 8 -target 8 -bootclasspath "$J" -encoding UTF-8 -d o/k $(find src gen -name '*.java')
dalvik-exchange --dex --min-sdk-version=24 --output=o/classes.dex o/k
(cd o && aapt add a.apk classes.dex)
zipalign -f -p 4 o/a.apk o/b.apk
apksigner sign --ks "$SCHLUESSEL" --ks-pass "file:$PASSWORT_DATEI" --out ../gebaut/app.apk o/b.apk
apksigner verify ../gebaut/app.apk && echo "Fertig: gebaut/app.apk"
