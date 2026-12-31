"""Umriss der Region aus GSHHG 2.3.x (LGPL-3.0-or-later).

Quelle: Paket basemap-data-hires (PyPI), Dateien gshhs_f.dat und gshhsmeta_f.dat.
  pip download --no-deps basemap-data-hires && unzip -j basemap_data_hires-*.whl '*gshhs*_f.dat' -d gshhg
  python3 land.py gshhg ../land.txt
"""
import sys
import numpy as np
from shapely.geometry import Polygon, box
from shapely.ops import unary_union

quelle, ziel = sys.argv[1:3]
rahmen = box(11.95, 53.95, 13.3, 54.8)
land, wasser = [], []
with open(quelle + '/gshhs_f.dat', 'rb') as f:
    for zeile in open(quelle + '/gshhsmeta_f.dat'):
        typ, flaeche, n, sued, nord, start, laenge = zeile.split()[:7]
        if float(nord) < 53.95 or float(sued) > 54.8:
            continue
        f.seek(int(start))
        p = np.frombuffer(f.read(int(laenge)), '<f4').reshape(-1, 2)
        if p[:, 0].max() < 11.95 or p[:, 0].min() > 13.3:
            continue
        s = Polygon(p).buffer(0).intersection(rahmen)
        if not s.is_empty:
            (land if int(typ) in (1, 3) else wasser).append(s)
u = unary_union(land)
if wasser:
    u = u.difference(unary_union(wasser))
u = u.buffer(0.0004).buffer(-0.0008).buffer(0.0004).simplify(0.0005)
d = ''
for p in getattr(u, 'geoms', [u]):
    if p.area < 2e-6:
        continue
    for r in [p.exterior, *p.interiors]:
        if Polygon(r).area < 2e-6:
            continue
        d += 'M' + 'L'.join(f'{(x - 12.26) * 1000:.1f} {(54.5 - y) * 1720:.1f}' for x, y in r.coords[:-1]) + 'Z'
open(ziel, 'w').write(d)
print(len(d), 'Zeichen,', d.count('M'), 'Flächen')
