"""Baut aus vorlage.html die Website, die Vorschau und das WordPress-Plugin. Anleitung: docs/installation.md

Fischland entdecken. Copyright 2026 André Knappik. SPDX-License-Identifier: GPL-3.0-or-later
"""
import re,json,csv,hashlib,os,glob,zipfile
W=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))+'/'
PL=W+'wordpress-plugin/fischland-entdecken/';Z=PL+'start/';G0=W+'gebaut/'
for d in (Z,G0):os.makedirs(d,exist_ok=True)
b=W+'betreiber.json'
if not os.path.isfile(b):
    b=W+'betreiber.beispiel.json';print('Hinweis: betreiber.json fehlt, es stehen Beispielangaben im Impressum.')
BETREIBER=json.load(open(b,encoding='utf-8'))
VER='2.83'  # Stand der Seite, unabhaengig vom Plugin
t=open(W+'webseite/vorlage.html',encoding='utf-8').read()
def r(a,b,n=1):
    global t
    assert t.count(a)==n,(a[:80],t.count(a));t=t.replace(a,b)
# --- Kopf
i=t.index('<title>');j=t.index('<style>')
t=t[:i]+'''<title>{{TITEL}}</title>
<meta name="description" content="{{BESCHR}}">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
{{ROBOTS}}<link rel="canonical" href="{{URL}}">
<meta property="og:title" content="{{TITEL}}"><meta property="og:description" content="{{BESCHR}}"><meta property="og:type" content="website"><meta property="og:url" content="{{URL}}"><meta property="og:image" content="{{WURZEL}}{{A}}teilen.jpg"><meta property="og:locale" content="de_DE">
<link rel="icon" href="{{A}}logo.svg" type="image/svg+xml"><link rel="icon" href="{{A}}icon-192.png" sizes="192x192" type="image/png"><link rel="apple-touch-icon" href="{{A}}icon-180.png">
{{MANIFEST}}<meta name="theme-color" content="#0f5673">
<script>if(location.protocol=='http:'&&location.hostname.endsWith('fischland-entdecken.de'))location.replace('https:'+location.href.slice(5));window.FDZ={{FDZ}}</script>
<style>
@font-face{font-family:'Familjen Grotesk';font-weight:600;font-display:swap;src:url({{A}}familjen-600.woff2) format('woff2')}@font-face{font-family:'Familjen Grotesk';font-weight:700;font-display:swap;src:url({{A}}familjen-700.woff2) format('woff2')}
@font-face{font-family:Figtree;font-weight:400;font-display:swap;src:url({{A}}figtree-400.woff2) format('woff2')}@font-face{font-family:Figtree;font-weight:500;font-display:swap;src:url({{A}}figtree-500.woff2) format('woff2')}@font-face{font-family:Figtree;font-weight:600;font-display:swap;src:url({{A}}figtree-600.woff2) format('woff2')}@font-face{font-family:Figtree;font-weight:700;font-display:swap;src:url({{A}}figtree-700.woff2) format('woff2')}
'''+t[j+len('<style>'):].lstrip('\n')
# --- Vorschau-Leiste weg, volle Breite
r('''<div id="sw" role="group" aria-label="Art der Vorschau"><span>Vorschau:</span><button data-sw="web">Website</button><button data-sw="app">App</button></div>\n''','<noscript><p style="padding:20px">Diese Seite braucht JavaScript. Bitte schalte es im Browser ein. Kontakt: [[NAME]], [[STRASSE]], [[ORT]].</p></noscript>\n')
t,n=re.subn(r'@media\(min-width:560px\)\{#app\{.*?\}\}\n','',t);assert n==1
t,n=re.subn(r'@media\(min-width:640px\)\{body\{grid-template:.*?#122b3b\}\}\n','',t);assert n==1
r('#sw,#wh{display:none}','#wh{display:none}')
r("let art='web';try{art=localStorage.getItem('fdz-art')||'web'}catch(e){}\n","")
r("web=()=>breit.matches&&art=='web'","web=()=>breit.matches")
r("document.querySelectorAll('[data-sw]').forEach(x=>x.setAttribute('aria-pressed',x.dataset.sw==art));","")
t,n=re.subn(r"document\.getElementById\('sw'\)\.addEventListener.*?\n","",t);assert n==1
i=t.index('const hot=window.claude');j=t.index('}</script></body>')
t=t[:i]+'''if(FDZ.start)st.s=[FDZ.start];draw();wstart();
if(!FDZ.test&&!nz())try{navigator.sendBeacon('?fdz=zaehlen')}catch(e){}
if(FDZ.sw&&'serviceWorker'in navigator)addEventListener('load',()=>navigator.serviceWorker.register(FDZ.sw).catch(()=>{}));
'''+t[j:]
# --- Texte
r('src="strand.jpg"','src="{{A}}strand.jpg"',t.count('src="strand.jpg"')) if t.count('src="strand.jpg"')!=1 else r('src="strand.jpg"','src="{{A}}strand.jpg"')
t=re.sub(r'(?<!\{\{A\}\})strand\.jpg','{{A}}strand.jpg',t)
r('Vorschau mit recherchierten Daten, noch nicht vor Ort geprüft.<br>Version 2.66 vom 30. Dezember 2026','Alle Angaben ohne Gewähr.<br>Version '+VER+' vom 31. Dezember 2026')
r('Vorschau, noch nicht online. Version 2.66 vom 30. Dezember 2026.','Alle Angaben ohne Gewähr. Version '+VER+' vom 31. Dezember 2026.')
r('Version 2.66','Version '+VER)
r('<p class="s">Das ist die Vorschau. Unterstützen geht erst in der fertigen App.</p>','<div class="box"><p><b>Das richten wir gerade ein.</b></p><p>Bald kannst du hier auf einem sicheren Weg unterstützen. Bis dahin hilfst du uns am meisten, wenn du die Seite weitererzählst.</p></div>')
r('<p class="s">Das ist die Vorschau. Die Adresse funktioniert erst, wenn die Website online ist.</p>','')
r('''<p class="s">Das ist die Vorschau, dein Tipp wird noch nicht verschickt. In der fertigen App landet er bei uns und wird geprüft, bevor wir etwas ändern.</p>''','''<p class="s">${st.mf?'Das hat leider nicht geklappt. Prüfe deine Verbindung und versuch es später noch einmal, oder schreib an [[MAIL]].':'Dein Tipp ist unterwegs zu uns. Wir prüfen ihn, bevor wir etwas ändern.'}</p>''')
r('<b>Danke für deinen Tipp!</b>',"<b>${st.mf?'Nicht angekommen':'Danke für deinen Tipp!'}</b>")
r("else if('mg'in d){st.mg=d.mg;draw()}","else if('mg'in d){tipp(d.mg)}")
r("if(x){st.mg=x;draw()}else $('#mn').focus()","if(x)tipp(x);else $('#mn').focus()")
r("const CR='","async function tipp(x){const p=P.find(q=>q.id==cur()[1]);st.mg=x;st.mf=0;draw();try{const a=await fetch('?fdz=tipp',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({t:x,n:p?p.n:'',o:p?p.o:''})});if(!a.ok)throw 0}catch(e){st.mf=1;if(cur()[0]=='meld')draw()}}\nconst CR='")
r('<input id="mn" type="text"','<input id="mn" type="text" maxlength="500"')
r('ZAHL=null','ZAHL=FDZ.zahl')
r("Ribnitz-Damgarten, Graal-Müritz und Barth: für Gäste","Ribnitz-Damgarten, Graal-Müritz, Barth und Marlow: für Gäste")
r('''<div class="box"><p><b>[[NAME]]</b></p><p>[[STRASSE]]<br>[[ORT]]</p></div><p class="s">Entwurf: Inhaber, Telefon, E-Mail und weitere Pflichtangaben werden vor dem Start ergänzt.</p>''',
'''<p>Angaben gemäß § 5 DDG</p><div class="box"><p><b>[[NAME]]</b></p><p>[[STRASSE]]<br>[[ORT]]</p><p>Telefon: <a href="tel:[[TELLINK]]">[[TELEFON]]</a><br>E-Mail: <a href="mailto:[[MAIL]]">[[MAIL]]</a></p></div><p><b>Verantwortlich für den Inhalt</b><br>[[NAME]], Anschrift wie oben</p><p><b>Angaben ohne Gewähr</b><br>Wir stellen Termine, Öffnungszeiten, Preise und Adressen sorgfältig zusammen. Sie können sich trotzdem ändern. Bitte frag im Zweifel beim Veranstalter oder vor Ort nach.</p><p><b>Links zu anderen Seiten</b><br>Für die Inhalte verlinkter Seiten sind deren Betreiber verantwortlich.</p><p><b>Keine Seite der Gemeinden</b><br>Fischland entdecken ist ein privates Angebot und keine amtliche Seite der Gemeinden, Ämter oder Kurverwaltungen.</p>''')
i=t.index("dat:['Datenschutz',`")+len("dat:['Datenschutz',`");j=t.index('`',i)
K=lambda a,b:f'<div class="box"><p><b>{a}</b></p><p>{b}</p></div>'
t=t[:i]+K('Wer verantwortlich ist','[[NAME]], [[STRASSE]], [[ORT]], Telefon [[TELEFON]], [[MAIL]]')+K('Kurz gesagt','Keine Werbung, keine Cookies zum Verfolgen, kein Benutzerkonto, keine Analyse durch fremde Firmen. Schriften und Bilder kommen von unserem eigenen Server.')+K('Beim Aufruf der Seite','Unsere Website liegt bei der [[HOSTER]]. Der Server verarbeitet beim Aufruf technisch nötige Daten, zum Beispiel deine IP-Adresse, die Uhrzeit, die aufgerufene Seite und den Browser. Das ist nötig, um die Seite auszuliefern und Angriffe abzuwehren. Grundlage ist unser berechtigtes Interesse an einem sicheren Betrieb, Artikel 6 Absatz 1 Buchstabe f DSGVO.')+K('Besucherzähler','Wir zählen nur, wie oft die Seite am Tag geöffnet wird. Dabei speichern wir keine IP-Adresse und erkennen niemanden wieder. Unter „Über die App“ kannst du dein Gerät ganz vom Zählen ausnehmen. Das merkt sich nur dein Gerät.')+K('Standort','Die App fragt nur in Bereichen danach, die ihn brauchen, zum Beispiel bei Restaurants, Notdiensten und Wetter, und nur mit deiner Erlaubnis. Er bleibt auf deinem Gerät. Hast du ihn einmal erlaubt, nutzt ihn die Startseite für das Wetter in deiner Nähe.')+K('Wetter','Unser Server holt die Werte für alle Orte beim freien Dienst Bright Sky, die Daten stammen vom Deutschen Wetterdienst. Deine IP-Adresse und dein Standort werden dorthin nicht übertragen.')+K('Auf deinem Gerät gespeichert','Gemerkte Orte und Termine, deine Auswahl beim Abfallkalender, ob du den Standort erlaubt hast, helles oder dunkles Aussehen und ob du den Willkommenshinweis gesehen hast. Dazu kommt eine Kopie der Seite, damit sie auch ohne Netz öffnet. Diese Daten bekommen wir nicht. Du löschst sie in den Einstellungen deines Browsers.')+K('Wenn du uns einen Tipp gibst','Wir bekommen den Text, den du eingibst, und löschen ihn, wenn er erledigt ist. Schreib bitte keine persönlichen Daten hinein. Zum Schutz vor Missbrauch merkt sich der Server für höchstens eine Stunde eine verschlüsselte Kennung deiner IP-Adresse. Grundlage ist unser berechtigtes Interesse, die Angaben aktuell zu halten.')+K('Links zu anderen Seiten','Karten von Google, Webcams, Gemeinden und Restaurants öffnen sich erst, wenn du darauf tippst. Dann gelten deren Datenschutzregeln.')+K('Deine Rechte','Du kannst Auskunft, Berichtigung, Löschung, Einschränkung und Übertragung deiner Daten verlangen und der Verarbeitung widersprechen. Du kannst dich auch beim Landesbeauftragten für Datenschutz und Informationsfreiheit Mecklenburg-Vorpommern in Schwerin beschweren.')+t[j:]
# --- Daten heraus
D={'kino':json.load(open(W+'daten/kino.json',encoding='utf-8')),'an':json.load(open(W+'daten/notdienst.json',encoding='utf-8'))}
t=t.replace('<!-- Fischland entdecken. Copyright 2026 André Knappik. SPDX-License-Identifier: GPL-3.0-or-later -->\n','')
for k,v in BETREIBER.items():t=t.replace('[['+k+']]',v)
t=t.replace('/*LAND*/',open(W+'karte/land.txt').read())
assert t.count('/*EV*/')==1 and t.count('/*KINO*/')==1 and t.count('/*NOTDIENST*/')==1
assert 'Vorschau' not in re.sub(r'<style>.*?</style>','',t,flags=re.S),re.findall('.{60}Vorschau.{60}',t)
for f in glob.glob(Z+'*'):os.remove(f)
def zeilen(l):return '[\n'+',\n'.join(json.dumps(x,ensure_ascii=False) for x in l)+'\n]'
open(Z+'notdienst.txt','w',encoding='utf-8').write(zeilen(D['an']))
open(Z+'kino.txt','w',encoding='utf-8').write('{"stand":"'+D['kino']['stand']+'",\n"k":'+zeilen(D['kino']['k'])+',\n"kw":'+zeilen(D['kino']['kw'])+'}')
M={}
for x in csv.DictReader(open(W+'daten/veranstaltungen.csv',encoding='utf-8')):
    e={k:v for k,v in dict(d=x['Datum'],z=x['Beginn'],o=x['Ort'],n=x['Veranstaltung'],b=x['Bis'],s=x['Spielort'],h=x['Hinweis'],t=x['Meine Beschreibung'],u=x['Quelle']).items() if v or k=='s'}
    M.setdefault(x['Datum'][:7],[]).append(e)
for m,l in M.items():open(Z+f'termine-{m}.txt','w',encoding='utf-8').write(zeilen(l))
# Feste Schnittstellen: Teil 2 (Ortsdaten) soll bei Aenderungen am Aussehen gleich bleiben
S=json.load(open(W+'webseite/schnitte.json',encoding='utf-8'));z=t.rstrip('\n').split('\n');G=[0]
for q in S:
    p=[k for k,l in enumerate(z) if l.startswith(q)];assert len(p)==1,(q,len(p));G.append(p[0])
G.append(len(z));assert G==sorted(G);teile=['\n'.join(z[a:b]) for a,b in zip(G,G[1:])]
assert max(len(x.encode()) for x in teile)<63000
for n,x in enumerate(teile,1):open(Z+f'seite-{n:02d}.txt','w',encoding='utf-8').write(x)
g='\n'.join(teile);open(Z+'seite-freigabe.txt','w',encoding='utf-8').write(hashlib.sha256(g.encode()).hexdigest())
open(G0+'seite.html','w',encoding='utf-8').write(g)
# --- Vorschau: dieselbe Seite mit eingesetzten Daten, ohne WordPress
J=lambda x:json.dumps(x,ensure_ascii=False,separators=(',',':')).replace('<','\\u003C')
ev=sorted((e for l in M.values() for e in l),key=lambda e:e['d']+e.get('z',''));k=D['kino'];v=g
for a,b in {'{{TITEL}}':'Fischland entdecken','{{BESCHR}}':'Vorschau','{{URL}}':'','{{WURZEL}}':'','{{ROBOTS}}':'<meta name="robots" content="noindex">','{{MANIFEST}}':'','{{A}}':'../wordpress-plugin/fischland-entdecken/assets/','{{FDZ}}':'{"zahl":null,"start":null,"sw":"","test":true}','/*EV*/':J(ev),'/*NOTDIENST*/':J(D['an']),'/*KINO*/':f'const KSTAND={J(k["stand"])},K={J(k["k"])},KW={J(k["kw"])};'}.items():v=v.replace(a,b)
open(G0+'vorschau.html','w',encoding='utf-8').write(v)
# --- Plugin als ZIP
with zipfile.ZipFile(G0+'fischland-entdecken.zip','w',zipfile.ZIP_DEFLATED) as z:
    for d,_,n in os.walk(PL):
        for f in sorted(n):
            if not f.startswith('.'):z.write(os.path.join(d,f),os.path.relpath(os.path.join(d,f),os.path.dirname(PL.rstrip('/'))))
print('Fertig:',sum(map(len,M.values())),'Termine, Version',VER,'\n  gebaut/vorschau.html\n  gebaut/fischland-entdecken.zip')
