"""Klickt sich im Browser durch die gebaute Vorschau und meldet Fehler.

    pip install playwright && playwright install chromium
    python3 webseite/bauen.py && python3 tests/test_seite.py

Ein eigener Chrome lässt sich mit CHROME=/pfad/zu/chrome angeben.
"""
import functools
import http.server
import os
import sys
import threading

from playwright.sync_api import sync_playwright

WURZEL = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ORTE = ['Graal-Müritz', 'Ribnitz-Damgarten', 'Marlow', 'Dierhagen', 'Wustrow', 'Ahrenshoop', 'Born', 'Wieck', 'Prerow', 'Zingst', 'Barth']
MENUE = ['[data-go=str]', '[data-go=park]', '[data-go=kino]', '[data-go=muell]', '[data-go=einw]', '[data-go=kurt]']


class Still(http.server.SimpleHTTPRequestHandler):
    def log_message(self, *a):
        pass


server = http.server.ThreadingHTTPServer(('127.0.0.1', 0), functools.partial(Still, directory=WURZEL))
threading.Thread(target=server.serve_forever, daemon=True).start()
adresse = f'http://127.0.0.1:{server.server_port}/gebaut/vorschau.html'
fehler, schritte = [], 0


def pruefe(ok, was):
    global schritte
    schritte += 1
    if not ok:
        fehler.append(was)


with sync_playwright() as p:
    b = p.chromium.launch(executable_path=os.environ.get('CHROME') or None, args=['--no-sandbox'])
    for breite in (360, 1280):
        c = b.new_context(viewport={'width': breite, 'height': 850}, locale='de-DE', timezone_id='Europe/Berlin')
        s = c.new_page()
        s.set_default_timeout(5000)
        s.on('pageerror', lambda e: fehler.append(f'JavaScript: {e}'))
        s.add_init_script("try{localStorage.setItem('fdz-hallo','1')}catch(e){}")

        def gleich_breit(wo):
            ueber = s.evaluate('document.documentElement.scrollWidth - innerWidth')
            pruefe(ueber <= 0, f'{wo} bei {breite}: {ueber} Pixel zu breit')

        def oeffne(art):
            s.goto(adresse)
            s.locator(f'nav [data-tab={art}]:visible, #wh [data-go={art}]:visible, #wh [data-tab={art}]:visible').first.click()

        s.goto(adresse)
        gleich_breit('Start')
        for ort in ORTE:
            oeffne('orte')
            s.evaluate('o => document.querySelector(`#v [data-a="${o}"]`).click()', ort)
            pruefe(ort in s.inner_text('#v'), f'Ort {ort} fehlt')
            gleich_breit(ort)
        for ziel in MENUE:
            s.goto(adresse)
            s.locator('[data-menu]:visible').first.click()
            s.locator('#me ' + ziel).first.click()
            pruefe(len(s.inner_text('#v')) > 60, f'{ziel} ist leer')
            gleich_breit(ziel)
        s.goto(adresse)
        s.locator('#v [data-go=str]:visible').first.click()
        s.click('[data-sf=m]')
        pruefe(s.locator('.ak').count() >= 10, 'Strandkorbvermieter fehlen')
        s.click('[data-sf=""]')
        pruefe(s.locator('.sc').count() == 10, 'Strände fehlen')
        for i in range(10):
            s.locator('.sc').nth(i).click()
            pruefe('Navigieren' in s.inner_text('#v'), f'Strand {i} ist leer')
            gleich_breit(f'Strand {i}')
            s.locator('[data-back]:visible').first.click()
        oeffne('cal')
        pruefe('Beispiel' in s.inner_text('#v') or s.locator('.tr').count() > 0, 'Keine Termine')
        c.close()
    b.close()

for f in fehler:
    print('FEHLER', f)
print(f'{schritte} Prüfungen, {len(fehler)} Fehler')
sys.exit(bool(fehler))
