#!/usr/bin/env python3
"""Build the Catlyn logo kit and install it into the admin UI.

Requirements: python3 with fontTools, rsvg-convert (librsvg) and Pillow.
Run from the repository root:  python3 branding/build.py

The mark geometry follows the master artwork (hexagonal "C" with a node),
the wordmark is set in Outfit (SIL Open Font License, see fonts/OFL.txt)
and converted to outlines, so no font is needed to display the logos.
"""
import base64
import os
import shutil
import subprocess
from io import BytesIO

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'branding', 'dist')
FONT = os.path.join(ROOT, 'branding', 'fonts', 'Outfit-Variable.ttf')
ADMIN = os.path.join(ROOT, 'packages', 'admin-ui-classic-bundle')
ADMIN_IMG = os.path.join(ADMIN, 'public', 'img')
CORE = os.path.join(ROOT, 'packages', 'catlyn')

# ---------------------------------------------------------------- palette
C = {
    'primary': '#00D4FF',
    'primary_hover': '#00B8E6',
    'secondary': '#3B82F6',
    'accent': '#8B5CF6',
    'navy': '#0B1F44',
    'surface': '#111827',
    'border': '#2D3748',
    'text': '#F8FAFC',
    'muted': '#94A3B8',
}
TAGLINE = 'ONE PLATFORM. EVERY PRODUCT.'

# ---------------------------------------------------------------- mark
# Master geometry, 644 x 744 units.
MARK_W, MARK_H = 644, 744
OUTER = [(322, 0), (644, 186), (604, 209), (322, 46), (40, 209), (40, 535),
         (322, 697), (604, 535), (644, 558), (322, 744), (0, 558), (0, 186)]
INNER = [(322, 94), (562, 233), (520, 257), (322, 143), (124, 257), (124, 486),
         (322, 600), (520, 486), (562, 510), (322, 650), (81, 510), (81, 233)]
DOT = (322, 380, 65)
BAR = (322, 358, 520, 402)  # x1, y1, x2, y2


def poly(points):
    return 'M' + ' L'.join(f'{x} {y}' for x, y in points) + ' Z'


def mark_defs(uid):
    return (
        f'<linearGradient id="{uid}o" x1="0" y1="1" x2="1" y2="0">'
        f'<stop offset="0" stop-color="#0090F0"/><stop offset="1" stop-color="{C["primary"]}"/></linearGradient>'
        f'<linearGradient id="{uid}i" x1="0" y1="1" x2="1" y2="0">'
        f'<stop offset="0" stop-color="#14E0FC"/><stop offset="1" stop-color="#3FF3FF"/></linearGradient>'
        f'<linearGradient id="{uid}d" x1="0" y1="0" x2="1" y2="0">'
        f'<stop offset="0" stop-color="#00A6F4"/><stop offset="1" stop-color="#00C9F8"/></linearGradient>'
    )


def mark_body(uid, mono=None):
    o = mono or f'url(#{uid}o)'
    i = mono or f'url(#{uid}i)'
    d = mono or f'url(#{uid}d)'
    x1, y1, x2, y2 = BAR
    cx, cy, r = DOT
    return (f'<path d="{poly(OUTER)}" fill="{o}"/>'
            f'<path d="{poly(INNER)}" fill="{i}"/>'
            f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{d}"/>'
            f'<rect x="{x1}" y="{y1}" width="{x2 - x1}" height="{y2 - y1}" fill="{d}"/>')


def svg(w, h, body, defs=''):
    d = f'<defs>{defs}</defs>' if defs else ''
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:g} {h:g}" '
            f'width="{w:g}" height="{h:g}">{d}{body}</svg>\n')


# ---------------------------------------------------------------- type
class Typesetter:
    def __init__(self, weight):
        font = TTFont(FONT)
        self.font = instantiateVariableFont(font, {'wght': weight})
        self.gs = self.font.getGlyphSet()
        self.cmap = self.font.getBestCmap()
        self.hmtx = self.font['hmtx']
        self.kern = self._load_kerning()

    def _load_kerning(self):
        pairs = {}
        if 'GPOS' not in self.font:
            return pairs
        gpos = self.font['GPOS'].table
        for lookup in gpos.LookupList.Lookup:
            for st in lookup.SubTable:
                if lookup.LookupType == 9:
                    st = st.ExtSubTable
                if getattr(st, 'LookupType', 2) != 2:
                    continue
                if st.Format == 1:
                    for first, ps in zip(st.Coverage.glyphs, st.PairSet):
                        for rec in ps.PairValueRecord:
                            v = getattr(rec.Value1, 'XAdvance', 0) or 0
                            pairs.setdefault((first, rec.SecondGlyph), v)
                elif st.Format == 2:
                    cd1, cd2 = st.ClassDef1.classDefs, st.ClassDef2.classDefs
                    for first in st.Coverage.glyphs:
                        c1 = cd1.get(first, 0)
                        row = st.Class1Record[c1]
                        for second in self.cmap.values():
                            c2 = cd2.get(second, 0)
                            v = getattr(row.Class2Record[c2].Value1, 'XAdvance', 0) or 0
                            if v:
                                pairs.setdefault((first, second), v)
        return pairs

    def path(self, text, size, x, baseline, tracking=0.0):
        """Return (svg path data, advance width) for text at font size `size`."""
        s = size / self.font['head'].unitsPerEm
        pen = SVGPathPen(self.gs)
        cursor = 0.0
        names = [self.cmap[ord(ch)] for ch in text]
        for idx, name in enumerate(names):
            tp = TransformPen(pen, (s, 0, 0, -s, x + cursor * s, baseline))
            self.gs[name].draw(tp)
            cursor += self.hmtx[name][0]
            if idx + 1 < len(names):
                cursor += self.kern.get((name, names[idx + 1]), 0)
                cursor += tracking * self.font['head'].unitsPerEm
        return pen.getCommands(), cursor * s

    def cap_height(self, size):
        return self.font['OS/2'].sCapHeight * size / self.font['head'].unitsPerEm


WORD = Typesetter(500)
TAG = Typesetter(400)


# ---------------------------------------------------------------- compositions
def horizontal(text_fill, tag_fill=None, mono=None, uid='h'):
    """Mark left, wordmark right (optionally with tagline)."""
    H = MARK_H
    size = 0.50 * H / (WORD.cap_height(1))  # cap height = 50% of mark height
    gap = 0.20 * H
    tx = MARK_W + gap
    if tag_fill:
        baseline = H * 0.60
    else:
        baseline = H / 2 + WORD.cap_height(size) / 2
    d, adv = WORD.path('Catlyn', size, tx, baseline)
    body = mark_body(uid, mono) + f'<path d="{d}" fill="{text_fill}"/>'
    width = tx + adv
    if tag_fill:
        tsize = size * 0.20
        td, tadv = TAG.path(TAGLINE, tsize, tx + size * 0.03, baseline + size * 0.42, tracking=0.22)
        body += f'<path d="{td}" fill="{tag_fill}"/>'
        width = max(width, tx + tadv)
    pad = 0.05 * H
    return svg(width + pad, H, body, '' if mono else mark_defs(uid))


def stacked(text_fill, mono=None, uid='s'):
    """Mark above wordmark, centred."""
    size = 0.42 * MARK_H / WORD.cap_height(1)
    d0, adv = WORD.path('Catlyn', size, 0, 0)
    width = max(adv, MARK_W) + 16
    mx = (width - MARK_W) / 2
    baseline = MARK_H + 0.16 * MARK_H + WORD.cap_height(size)
    d, _ = WORD.path('Catlyn', size, (width - adv) / 2, baseline)
    height = baseline + size * 0.26  # room for the descender of "y"
    body = f'<g transform="translate({mx:.1f} 0)">{mark_body(uid, mono)}</g><path d="{d}" fill="{text_fill}"/>'
    return svg(width, height, body, '' if mono else mark_defs(uid))


def mark_only(mono=None, uid='m', pad=0):
    w, h = MARK_W + 2 * pad, MARK_H + 2 * pad
    body = f'<g transform="translate({pad} {pad})">{mark_body(uid, mono)}</g>'
    return svg(w, h, body, '' if mono else mark_defs(uid))


def app_icon(uid='a'):
    """Rounded square, brand gradient, white mark."""
    S = 1024
    scale = 0.56 * S / MARK_H
    mx = (S - MARK_W * scale) / 2
    my = (S - MARK_H * scale) / 2
    defs = (f'<linearGradient id="{uid}bg" x1="0" y1="0" x2="1" y2="1">'
            f'<stop offset="0" stop-color="{C["primary"]}"/><stop offset="1" stop-color="{C["secondary"]}"/></linearGradient>')
    body = (f'<rect width="{S}" height="{S}" rx="{S * 0.22:.0f}" fill="url(#{uid}bg)"/>'
            f'<g transform="translate({mx:.1f} {my:.1f}) scale({scale:.4f})">{mark_body(uid, "#FFFFFF")}</g>')
    return svg(S, S, body, defs)


def dark_icon(uid='k'):
    """Navy rounded square with the gradient mark (favicon)."""
    S = 1024
    scale = 0.66 * S / MARK_H
    mx = (S - MARK_W * scale) / 2
    my = (S - MARK_H * scale) / 2
    body = (f'<rect width="{S}" height="{S}" rx="{S * 0.2:.0f}" fill="{C["navy"]}"/>'
            f'<g transform="translate({mx:.1f} {my:.1f}) scale({scale:.4f})">{mark_body(uid)}</g>')
    return svg(S, S, body, mark_defs(uid))


def avatar():
    """Default user avatar in brand colours."""
    return svg(120, 120,
        '<circle cx="60" cy="60" r="56" fill="#E6F9FF" stroke="#3B82F6" stroke-width="6"/>'
        '<circle cx="60" cy="47" r="12" fill="none" stroke="#3B82F6" stroke-width="7"/>'
        '<path d="M33 86 v-4 c0 -9 11 -15 27 -15 s27 6 27 15 v4 Z" fill="#3B82F6"/>')


def login_background():
    """Navy backdrop with soft brand glows and a large outlined mark."""
    W, H = 2400, 1600
    s = 1.55
    mx, my = W * 0.52, H * 0.5 - MARK_H * s / 2
    defs = (
        '<radialGradient id="g1" cx="0.85" cy="0.1" r="0.7"><stop offset="0" stop-color="#1D6FE8" stop-opacity="0.55"/>'
        '<stop offset="1" stop-color="#0B1F44" stop-opacity="0"/></radialGradient>'
        '<radialGradient id="g2" cx="0.15" cy="0.95" r="0.6"><stop offset="0" stop-color="#00D4FF" stop-opacity="0.25"/>'
        '<stop offset="1" stop-color="#0B1F44" stop-opacity="0"/></radialGradient>'
        '<radialGradient id="g3" cx="0.62" cy="0.5" r="0.35"><stop offset="0" stop-color="#3B82F6" stop-opacity="0.22"/>'
        '<stop offset="1" stop-color="#0B1F44" stop-opacity="0"/></radialGradient>'
        '<linearGradient id="wave" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#00D4FF" stop-opacity="0"/>'
        '<stop offset="0.6" stop-color="#3B82F6" stop-opacity="0.35"/><stop offset="1" stop-color="#8B5CF6" stop-opacity="0.15"/></linearGradient>'
        + mark_defs('lb')
    )
    body = (
        f'<rect width="{W}" height="{H}" fill="#071631"/>'
        f'<rect width="{W}" height="{H}" fill="url(#g1)"/>'
        f'<rect width="{W}" height="{H}" fill="url(#g2)"/>'
        f'<rect width="{W}" height="{H}" fill="url(#g3)"/>'
        f'<path d="M0 1250 C 700 1050, 1300 1500, 2400 950 L2400 1600 L0 1600 Z" fill="url(#wave)" opacity="0.35"/>'
        f'<path d="M0 1380 C 800 1200, 1500 1600, 2400 1150" fill="none" stroke="url(#wave)" stroke-width="3" opacity="0.8"/>'
        f'<g transform="translate({mx:.0f} {my:.0f}) scale({s})" opacity="0.18">{mark_body("lb")}</g>'
    )
    return svg(W, H, body, defs)


# ---------------------------------------------------------------- output
def write(path, content):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'w') as f:
        f.write(content)


def png(src, dst, w=None, h=None, bg=None):
    cmd = ['rsvg-convert', src, '-o', dst]
    if w:
        cmd += ['-w', str(w)]
    if h:
        cmd += ['-h', str(h)]
    if bg:
        cmd += ['-b', bg]
    if w and h:
        cmd += ['-a']
    subprocess.run(cmd, check=True)


def main():
    if os.path.isdir(OUT):
        shutil.rmtree(OUT)
    files = {
        'catlyn-mark.svg': mark_only(),
        'catlyn-mark-white.svg': mark_only(mono='#FFFFFF', uid='mw'),
        'catlyn-mark-navy.svg': mark_only(mono=C['navy'], uid='mn'),
        'catlyn-logo-light-bg.svg': horizontal(C['navy'], uid='hl'),
        'catlyn-logo-dark-bg.svg': horizontal('#FFFFFF', uid='hd'),
        'catlyn-logo-white.svg': horizontal('#FFFFFF', mono='#FFFFFF', uid='hw'),
        'catlyn-logo-tagline-light-bg.svg': horizontal(C['navy'], tag_fill='#475569', uid='tl'),
        'catlyn-logo-tagline-dark-bg.svg': horizontal('#FFFFFF', tag_fill=C['muted'], uid='td'),
        'catlyn-logo-stacked-light-bg.svg': stacked(C['navy'], uid='sl'),
        'catlyn-logo-stacked-dark-bg.svg': stacked('#FFFFFF', uid='sd'),
        'catlyn-app-icon.svg': app_icon(),
        'catlyn-icon-dark.svg': dark_icon(),
        'catlyn-login-background.svg': login_background(),
        'catlyn-avatar.svg': avatar(),
    }
    for name, content in files.items():
        write(os.path.join(OUT, name), content)

    d = lambda n: os.path.join(OUT, n)
    png(d('catlyn-app-icon.svg'), d('catlyn-app-icon-512.png'), 512, 512)
    png(d('catlyn-app-icon.svg'), d('apple-touch-icon-180.png'), 180, 180)
    for px in (16, 32, 48, 64, 128):
        png(d('catlyn-icon-dark.svg'), d(f'favicon-{px}.png'), px, px)
    png(d('catlyn-logo-light-bg.svg'), d('catlyn-logo-light-bg.png'), w=1200)
    png(d('catlyn-avatar.svg'), d('catlyn-avatar.png'), 120, 120)
    png(d('catlyn-logo-dark-bg.svg'), d('catlyn-logo-dark-bg.png'), w=1200)

    # login background as JPEG
    from PIL import Image
    png(d('catlyn-login-background.svg'), d('catlyn-login-background.png'), 2400, 1600)
    Image.open(d('catlyn-login-background.png')).convert('RGB').save(
        d('catlyn-login-background.jpg'), quality=88, optimize=True, progressive=True)
    os.remove(d('catlyn-login-background.png'))

    # favicon.ico (16/32/48)
    Image.open(d('favicon-48.png')).save(d('favicon.ico'), sizes=[(16, 16), (32, 32), (48, 48)])

    install()
    print('logo kit written to', OUT)


def install():
    """Copy the kit into the admin UI / core bundle file names."""
    d = lambda n: os.path.join(OUT, n)
    cp = lambda src, dst: shutil.copyfile(d(src), dst)
    img = ADMIN_IMG
    cp('catlyn-logo-light-bg.svg', f'{img}/logo.svg')
    cp('catlyn-logo-dark-bg.svg', f'{img}/logo-white.svg')
    cp('catlyn-logo-light-bg.svg', f'{img}/logo-gray.svg')
    cp('catlyn-logo-tagline-dark-bg.svg', f'{img}/logo-claim-white.svg')
    cp('catlyn-logo-tagline-light-bg.svg', f'{img}/logo-claim-gray.svg')
    cp('catlyn-logo-light-bg.png', f'{img}/logo.png')
    cp('catlyn-mark.svg', f'{img}/flat-color-icons/catlyn-sign.svg')
    cp('catlyn-mark-white.svg', f'{img}/flat-white-icons/catlyn-sign.svg')
    cp('favicon-16.png', f'{img}/icon/catlyn.png')
    cp('favicon-32.png', f'{img}/favicon/favicon-32x32.png')
    cp('apple-touch-icon-180.png', f'{img}/favicon/apple-touch-icon.png')
    cp('catlyn-login-background.jpg', f'{img}/login/catlyn-login.jpg')
    cp('catlyn-avatar.png', f'{img}/avatar.png')
    cp('catlyn-mark.svg', os.path.join(CORE, 'bundles/CoreBundle/templates/Profiler/logo.svg.twig'))
    cp('favicon.ico', os.path.join(ROOT, 'public', 'favicon.ico'))

    # sidebar signet: white mark embedded as data URI in admin.css
    css = os.path.join(ADMIN, 'public', 'css', 'admin.css')
    with open(css) as f:
        text = f.read()
    with open(d('catlyn-mark-white.svg'), 'rb') as f:
        b64 = base64.b64encode(f.read()).decode()
    start = text.index('#catlyn_signet {')
    a = text.index('background-image: url(data:image/svg+xml;base64,', start)
    b = text.index(');', a)
    text = text[:a] + 'background-image: url(data:image/svg+xml;base64,' + b64 + text[b:]
    with open(css, 'w') as f:
        f.write(text)


if __name__ == '__main__':
    main()
