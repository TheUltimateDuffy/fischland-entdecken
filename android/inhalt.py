"""Legt Seite, Schriften und Symbole fuer die App ab. Fischland entdecken. Copyright 2026 André Knappik. SPDX-License-Identifier: GPL-3.0-or-later"""
import re,json,glob,shutil,os
W=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))+'/'
os.chdir(W+'android');os.makedirs('assets',exist_ok=True)
from playwright.sync_api import sync_playwright as S
Z=W+'wordpress-plugin/fischland-entdecken/start/';Q=W+'wordpress-plugin/fischland-entdecken/assets/'
A='/blog/wp-content/plugins/fischland-entdecken/assets/';L=lambda n:json.load(open(Z+n+'.txt'))
s=open(W+'gebaut/seite.html',encoding='utf-8').read();J=lambda x:json.dumps(x,ensure_ascii=False,separators=(',',':')).replace('<','\\u003C')
ev=sorted((e for f in glob.glob(Z+'termine-*.txt') for e in json.load(open(f))),key=lambda e:e['d']+e.get('z',''));k=L('kino')
for a,b in {'{{TITEL}}':'Fischland entdecken','{{BESCHR}}':'Fischland entdecken','{{URL}}':'https://www.fischland-entdecken.de/','{{WURZEL}}':'https://www.fischland-entdecken.de','{{ROBOTS}}':'','{{MANIFEST}}':'','{{A}}':A,'{{FDZ}}':'{"zahl":null,"start":null,"sw":"","test":false}','/*EV*/':J(ev),'/*NOTDIENST*/':J(L('notdienst')),'/*KINO*/':f'const KSTAND={J(k["stand"])},K={J(k["k"])},KW={J(k["kw"])};'}.items():s=s.replace(a,b)
assert '{{' not in s.split('<script>')[1][:200]
open('assets/seite.html','w').write(s)
for f in glob.glob(Q+'*'):
    if f.endswith(('.woff2','logo.svg','strand.jpg','icon-192.png','icon-180.png')):shutil.copy(f,'assets/')
sv=open(Q+'logo.svg').read();ohne=re.sub(r'<rect[^>]*/>','',sv)
with S() as p:
    b=p.chromium.launch(executable_path=os.environ.get('CHROME') or None,args=['--no-sandbox'])
    def bild(n,innen,svg,ziel):
        os.makedirs(os.path.dirname(ziel),exist_ok=True);g=b.new_page(viewport={'width':n,'height':n})
        g.set_content(f'<style>body{{margin:0;height:{n}px;display:grid;place-items:center}}svg{{width:{innen}px;display:block}}</style>'+svg);g.screenshot(path=ziel,omit_background=True);g.close()
    bild(432,330,ohne,'res/drawable-nodpi/ic_vorn.png')
    for d,n in(('mdpi',48),('hdpi',72),('xhdpi',96),('xxhdpi',144),('xxxhdpi',192)):bild(n,n,sv,f'res/mipmap-{d}/ic.png')
    bild(360,360,sv,'res/drawable-xxhdpi/startbild.png');b.close()
