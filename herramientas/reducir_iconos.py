# herramientas/reducir_iconos.py -- vuelve a generar css/fonts/material-symbols-outlined.woff2 con solo los iconos
# que aparecen en el codigo. Uso (desde la carpeta del proyecto):  pip install fonttools brotli
#                                                                  python herramientas/reducir_iconos.py
import glob, re
from fontTools.ttLib import TTFont
from fontTools import subset
from fontTools.varLib import instancer

f = TTFont('css/fonts/material-symbols-completa.woff2')
cmap = f.getBestCmap(); letra = {g: chr(c) for c, g in cmap.items()}
iconos = {}  # nombre del icono -> glifo (los iconos son ligaduras: "home" se dibuja como la casa)
for lookup in f['GSUB'].table.LookupList.Lookup:
    for st in lookup.SubTable:
        st = getattr(st, 'ExtSubTable', st)
        for primero, ligs in getattr(st, 'ligatures', {}).items():
            for L in ligs:
                if primero in letra and all(c in letra for c in L.Component):
                    iconos[letra[primero] + ''.join(letra[c] for c in L.Component)] = L.LigGlyph
palabras = set()
for ruta in glob.glob('**/*.*', recursive=True):
    if ruta.endswith(('.php', '.js', '.css', '.sql', '.html')) and not ruta.startswith(('vendor', 'css/fonts')):
        palabras |= set(re.findall(r'[a-z0-9_]+', open(ruta, encoding='utf-8', errors='ignore').read()))
usados = sorted(p for p in palabras if p in iconos)
glifos = {iconos[u] for u in usados} | {cmap[ord(c)] for c in 'abcdefghijklmnopqrstuvwxyz0123456789_ '} | {'.notdef'}
op = subset.Options(); op.layout_features = ['liga', 'rlig', 'calt', 'ccmp']; op.layout_closure = False; op.name_IDs = ['*']
s = subset.Subsetter(op); s.populate(glyphs=sorted(glifos)); s.subset(f)
f = instancer.instantiateVariableFont(f, {'wght': 400, 'GRAD': 0, 'opsz': 24})  # solo se varia el relleno (FILL)
f.flavor = 'woff2'; f.save('css/fonts/material-symbols-outlined.woff2')
print(len(usados), 'iconos guardados')
