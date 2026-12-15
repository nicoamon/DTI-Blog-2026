#!/usr/bin/env python3
"""Mechanical gate for pilot humanizer rewrites of live posts (asli.html vs baru.html).
Usage: pilot-cek.py <dir-with-asli.html-and-baru.html> ...   exit 1 if any check fails."""
import re, sys, html
if sys.version_info < (3, 11):  # the possessive ++ in _ATTRS below needs Python 3.11+; older re.compile dies at import
    sys.exit('pilot-cek.py butuh Python 3.11+ (regex possessive ++); versi ini ' + sys.version.split()[0] + ' — tidak ada yang diperiksa, bukan lulus')
def tags(s):  return re.findall(r'<(?!!--)[^>]+>', s)                    # every tag incl. attributes, in order
def blocks(s): return re.findall(r'<!--.*?-->', s, re.S)                  # Gutenberg block comments (incl. FAQ JSON)
def heads(s): return [re.sub(r'\s+', ' ', h).strip() for h in re.findall(r'<h[1-6][^>]*>(.*?)</h[1-6]>', s, re.S)]
def links(s): return re.findall(r'<a\b[^>]*>(.*?)</a>', s, re.S)
def cells(s): return re.findall(r'<t[hd]\b[^>]*>(.*?)</t[hd]>', s, re.S)
# Protected boxes: dfig diagrams are <figure class="dfig …">, the other boxes <div>/<p>.
# Same approach as the PHP lead-magnet scripts: walk the tag attribute by attribute, so a class='…' text inside ANOTHER
# attribute's value (title="… class='dfig'") never counts. Attributes are separated by whitespace or a stray '/', or by
# nothing right after a quoted value. The class must hold the whole token, bounded by whitespace or its own quote
# (not dti-leadmagnet-cta-wrap, not data-class=, not a="x'dfig"). Case-insensitive, like the browser.
# Unquoted values are possessive (++, Python 3.11+): a/b=c/b=c… splits one way only, so no runaway backtracking.
_TOK = r'(?:dti-snippet-answer|dti-product-cta|dti-leadmagnet-cta|dti-related-links|dti-related-lp|dti-legacy-cluster-links|dfig)'
# Same pattern as $attrs/$cls in the PHP box scripts: after changing it, run python3 cek-pola-box.py (fails on drift).
_ATTRS = r'(?:(?:[\s/]+|(?<=["\'])(?=[^\s>]))(?!class\s*=)[^\s=>"\'/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]++))?)*'
_CLS = (r'(?:[\s/]+|(?<=["\']))class\s*=\s*(?:"(?:[^"]*\s)?' + _TOK + r'(?=[\s"])[^"]*"'
        r'|\'(?:[^\']*\s)?' + _TOK + r'(?=[\s\'])[^\']*\')')
_KEEP = re.compile(r'<(div|p|figure)' + _ATTRS + _CLS + _ATTRS + r'[\s/]*>.*?</\1\s*>', re.S | re.I)
def keep(s):  # the WHOLE protected box (tags and text), not just its tag/class pair
    return [m.group(0) for m in _KEEP.finditer(s)]
def nested(s):  # a box that contains its own tag is cut at the first inner close tag, so the rest would go unchecked
    return [k for k in keep(s) if re.search(r'<' + re.match(r'<(\w+)', k).group(1) + r'\b', k[1:], re.I)]
def text(s):  return html.unescape(re.sub(r'<[^>]+>', ' ', re.sub(r'<!--.*?-->|<style.*?</style>', '', s, flags=re.S)))
sys.stdout.reconfigure(encoding='utf-8')  # output has '±', '–': never depend on the locale
if len(sys.argv) < 2: sys.exit('Usage: pilot-cek.py <dir-with-asli.html-and-baru.html> ...  (tanpa direktori = tidak ada yang diperiksa, bukan lulus)')
bad = 0
for d in sys.argv[1:]:
    a = open(d + '/asli.html', encoding='utf-8').read(); b = open(d + '/baru.html', encoding='utf-8').read(); ok = []
    chk = lambda name, cond: ok.append((name, cond))
    chk('tag+atribut identik', tags(a) == tags(b))
    chk('blok komentar identik', blocks(a) == blocks(b))
    chk('heading identik', heads(a) == heads(b))
    chk('tautan (href+anchor) identik', links(a) == links(b))
    chk('sel tabel identik', cells(a) == cells(b))
    chk('kotak terlindung identik (isi)', keep(a) == keep(b))
    chk('kotak terlindung tanpa tag bersarang (bila gagal: periksa manual)', not nested(a) and not nested(b))
    wa, wb = len(text(a).split()), len(text(b).split())
    chk(f'panjang ±10% ({wa}→{wb})', abs(wb - wa) <= 0.10 * wa)
    new_dash = len(re.findall('[—–]', text(b))) - len(re.findall('[—–]', text(a)))
    chk('tanpa tanda pisah baru', new_dash <= 0 and len(re.findall('[—–]', text(b))) <= len(re.findall('[—–]', text(a))))
    chk('prosa berubah', text(a) != text(b))
    fails = [n for n, c in ok if not c]; bad += bool(fails)
    print(d.rstrip('/').split('/')[-1], 'LULUS' if not fails else 'GAGAL: ' + '; '.join(fails), '|', ' · '.join(n for n, c in ok if c and n.startswith('panjang')))
sys.exit(1 if bad else 0)
