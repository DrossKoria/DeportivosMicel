"""Genera acercamientos de detalle de las fotos de productos (logo, textura, costuras...).

Uso:  python3 herramientas/vistas_detalle.py [carpeta_salida]
Cada recorte se define a mano: (centro x, centro y, lado) en pixeles de la foto ORIGINAL, y una etiqueta.
Salida: <carpeta>/<nombre-foto>_d1.jpg, _d2.jpg ... cuadrados de 800 px (fondo blanco si la foto es transparente).
"""
import os
import sys
from PIL import Image, ImageFilter

RAIZ = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
LADO = 800

RECORTES = {
    '39338827082cd57c8450e688.png': [(420, 200, 240, 'logo del pecho'), (330, 150, 260, 'capucha y cordones'), (470, 600, 250, 'puño y bolsillo')],
    '4c4d9eac5b5a0a9080eec612.png': [(330, 140, 300, 'cuello y logo'), (600, 300, 280, 'textura de la manga'), (130, 330, 280, 'textura de la otra manga')],
    '588987b046d1e67da64d66bb.png': [(210, 330, 240, 'logo'), (400, 420, 240, 'emblema'), (300, 610, 240, 'nombre del balón')],
    '694a6be72ca9552dcffa1241.png': [(370, 300, 300, 'logo'), (300, 140, 260, 'costuras'), (520, 430, 260, 'acabado del panel')],
    '6fc0c12b4fff4679cb575fb4.png': [(130, 150, 220, 'logo'), (360, 260, 220, 'franjas'), (130, 400, 220, 'parte inferior')],
    '895c13bb7a804aacbac86a83.png': [(380, 110, 280, 'logo y cuello'), (560, 380, 280, 'costado con ribete'), (420, 830, 300, 'pantaloneta')],
    'a5fd9d5f9456321e0b67e0fd.jpg': [(2000, 2850, 1700, 'logo'), (1900, 3850, 1200, 'escudo NBA'), (2900, 4300, 1000, 'textura y costura')],
    'aed308cb3d07acd03c1c3cab.png': [(170, 330, 260, 'palma de agarre'), (560, 260, 260, 'dorso con logo'), (560, 620, 220, 'muñequera')],
    'bdcd26fd0c015896bec77235.png': [(360, 500, 240, 'logo lateral'), (250, 600, 200, 'taches de la suela'), (620, 440, 230, 'talón')],
    'bf5311e5150cb2f45c85aacc.png': [(370, 290, 330, 'logo'), (350, 120, 240, 'capucha y cordones'), (600, 650, 200, 'puño')],
    'e28be09185f6a865eaa1d0ac.png': [(200, 190, 360, 'nombre y número'), (470, 260, 260, 'escudo'), (300, 600, 270, 'pantaloneta')],
    'ea6de44a755f7cc0fd7a03ad.png': [(360, 330, 280, 'unión de los paneles'), (300, 130, 240, 'panel superior'), (430, 560, 240, 'panel inferior')],
    'f2fd1691720d9ea7678be9e7.png': [(350, 200, 200, 'cuello y escudo'), (530, 290, 220, 'manga'), (360, 880, 240, 'pantaloneta')],
}


def recortar(im, cx, cy, lado):
    """Recorte cuadrado centrado en (cx, cy), corrido hacia adentro si se sale de la foto."""
    lado = min(lado, im.width, im.height)
    x = min(max(0, cx - lado // 2), im.width - lado)
    y = min(max(0, cy - lado // 2), im.height - lado)
    return im.crop((x, y, x + lado, y + lado))


def main(salida):
    os.makedirs(salida, exist_ok=True)
    hechos = []
    for archivo, cortes in RECORTES.items():
        ruta = os.path.join(RAIZ, 'img', 'productos', archivo)
        if not os.path.isfile(ruta):
            print('no está:', archivo)
            continue
        im = Image.open(ruta).convert('RGBA')
        fondo = Image.new('RGBA', im.size, (255, 255, 255, 255))
        fondo.alpha_composite(im)
        im = fondo.convert('RGB')
        base = os.path.splitext(archivo)[0]
        for k, (cx, cy, lado, etiqueta) in enumerate(cortes, 1):
            d = recortar(im, cx, cy, lado).resize((LADO, LADO), Image.LANCZOS)
            if lado < LADO:  # al ampliar, un enfoque suave devuelve nitidez a los bordes
                d = d.filter(ImageFilter.UnsharpMask(radius=1.6, percent=70, threshold=2))
            nombre = f'{base}_d{k}.jpg'
            d.save(os.path.join(salida, nombre), quality=90, optimize=True)
            hechos.append((archivo, nombre, etiqueta))
    return hechos


if __name__ == '__main__':
    for fila in main(sys.argv[1] if len(sys.argv) > 1 else os.path.join(RAIZ, 'img', 'productos')):
        print(*fila, sep='\t')
