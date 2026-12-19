#!/usr/bin/env python3
"""Night Shift 7b795fbe49: the protected-box regex ($attrs / $cls / the $marker-$boxes lines) is copied into every
script that looks for the CTA boxes, because each PHP script is copied alone into the container and run with
`wp eval-file` (a shared `require` file would have to be copied along every time, and a forgotten copy fails only
at run time). The copies must not drift apart: a07abef350 was one copy that missed the fix the others got.
Run this after touching any of them:

    python3 scripts/marketing-2026-11/cek-pola-box.py
    exit 0 = every copy matches · 1 = drift (listed) · 2 = a copy could not be found or read (nothing passed)

Checked, strictly (a line that changes shape fails instead of being skipped):
- every script in EXPECTED exists and every PHP script here that mentions $attrs / dti-leadmagnet-cta is in it;
- $attrs: the same in every PHP copy and equal to pilot-cek.py's _ATTRS;
- $cls: the same in every copy with the class token replaced by TOKEN (the lead-magnet scripts spell the token,
  the apply-tautan scripts use $tok exactly twice);
- $tok in each link script holds exactly its class set (TAUTAN), and every one of those classes is in pilot-cek.py's _TOK;
- the whole $marker / $markerRb / $boxes line and the whole _KEEP line equal the canonical text below.
- the // shared-defs and // shared-guards blocks ($siteRe, $hidden, $outsideBoxes and the in-box / hidden / in-tag /
  in-link guards) appear once in each link script and are byte-identical across them.
  Only the text is compared: code outside the blocks ($bodyLinks, the [$from, $to] line, anything added after a
  block) and a block commented out in both copies are not checked.
When you change a pattern on purpose, change every copy AND the canonical text here in the same commit."""
import ast, collections, pathlib, re, sys

here = pathlib.Path(__file__).resolve().parent
LEAD = ['apply-leadmagnet-cta.php', 'apply-leadmagnet-cta-5233.php', 'apply-leadmagnet-cta-5527.php', 'apply-leadmagnet-cta-5697.php', 'apply-leadmagnet-cta-5663-pindah.php']
TOKENS = {'dti-product-cta', 'dti-related-links', 'dti-leadmagnet-cta', 'dti-snippet-answer'}  # the box classes pilot-cek.py must protect too
TAUTAN = {'apply-tautan-dhealth-simrs.php': TOKENS | {'dti-related-lp', 'dti-legacy-cluster-links'},  # link scripts: $tok = exactly this set
          'apply-tautan-kueri-11-20.php': TOKENS | {'dti-related-lp', 'dti-legacy-cluster-links'}}
EXPECTED = LEAD + list(TAUTAN)
CANON = {  # whole lines, as written in the files
    'marker': r"""$marker = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>(.*?)<\/div\s*>/si';""",
    'markerRb': r"""$markerRb = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>.*?<\/div\s*>(?:\n\n)?/si';""",
    'boxes': r"""$boxes = '/<(div|p|figure)' . $attrs . $cls . $attrs . '[\s\/]*>(.*?)<\/\1\s*>/si';""",
    '_KEEP': r"""_KEEP = re.compile(r'<(div|p|figure)' + _ATTRS + _CLS + _ATTRS + r'[\s/]*>.*?</\1\s*>', re.S | re.I)""",
}
SHARED = ('shared-defs', 'shared-guards')  # marked blocks that must be byte-identical in every TAUTAN script
drift, broken = [], []
shared = {}  # block name -> {script: text}

def php_str(src, name):
    """(value, None) for the single line `$name = '…' [. $x . '…']*;` with PHP single-quote escapes undone ($x becomes
    TOKEN); (None, why) when the line is missing, appears twice, or has another shape. Indentation and spaces around
    `=` and `;` are allowed here exactly as the line search allows them, so a formatter cannot turn a found line
    into "not found"."""
    lines = [l for l in src.splitlines() if re.match(r'\s*\$' + name + r'\s*=', l)]
    if len(lines) != 1:
        return None, f'${name} line found {len(lines)} times (need exactly 1)'
    m = re.fullmatch(r'\s*\$' + name + r"\s*=\s*((?:'(?:[^'\\]|\\.)*'|\s*\.\s*\$\w+\s*\.\s*)+)\s*;\s*", lines[0])
    if not m:
        return None, f'${name} line has an unexpected shape (not quoted strings joined with . $var .): {lines[0].strip()[:80]}'
    out = ''
    for lit, var in re.findall(r"'((?:[^'\\]|\\.)*)'|\$(\w+)", m.group(1)):
        out += 'TOKEN' if var else re.sub(r"\\([\\'])", r'\1', lit)
    return out, None

def read(p):
    """Text of p, or None after noting it as broken: an unreadable copy (permissions, bytes that are not UTF-8) must give
    exit 2, not a traceback (Python exits 1 on a traceback, which here would read as "drift")."""
    try:
        return p.read_text(encoding='utf-8')  # explicit: the files hold …, — and →, so the container locale must not matter
    except (OSError, UnicodeDecodeError) as e:
        broken.append(f'{p.name}: cannot be read ({type(e).__name__}: {e})')
        return None

def line_is(src, fname, key):
    lines = [l for l in src.splitlines() if re.match(r'\s*' + re.escape(key if key.startswith('_') else '$' + key) + r'\s*=', l)]
    if lines != [CANON[key]]:
        drift.append(f'{fname}: {key} line is not the canonical one: {lines or "(missing)"}')

others = sorted(p.name for p in here.glob('*.php') if p.name not in EXPECTED and re.search(r'\$attrs\b|dti-leadmagnet-cta', read(p) or ''))
if others:
    drift.append('scripts with a box pattern that this check does not know (add them to EXPECTED): ' + ', '.join(others))

attrs, cls = {}, {}
for name in EXPECTED:
    p = here / name
    if not p.is_file():
        broken.append(f'{name}: missing'); continue
    s = read(p)
    if s is None:
        continue
    aug = re.findall(r'^\s*(\$(?:attrs|cls|tok|marker|markerRb|boxes))\s*\.=', s, re.M)
    if aug:
        broken.append(f'{name}: ' + ', '.join(sorted(set(aug))) + ' changed with .= after its line: not checked, refused')
    (a, wa), (c, wc) = php_str(s, 'attrs'), php_str(s, 'cls')
    if a is None or c is None:
        broken.append(f'{name}: ' + '; '.join(w for w in (wa, wc) if w)); continue
    attrs[name] = a
    cls[name] = c if name in TAUTAN else c.replace('dti-leadmagnet-cta', 'TOKEN')
    for key in (['boxes'] if name in TAUTAN else ['marker', 'markerRb']):
        line_is(s, name, key)
    if name in TAUTAN:
        for blk in SHARED:  # the guard code itself, not only the patterns, must stay the same in both link scripts
            b = re.findall(r'^[ \t]*// ' + blk + r':begin\b.*?^[ \t]*// ' + blk + r':end[ \t]*$', s, re.S | re.M)
            if len(b) != 1 or s.count(blk + ':begin') != 1 or s.count(blk + ':end') != 1:
                drift.append(f'{name}: needs exactly one // {blk}:begin … // {blk}:end block'); continue
            shared.setdefault(blk, {})[name] = b[0]
        if c.count('TOKEN') != 2 or 'dti-' in c:
            drift.append(f'{name}: $cls must use $tok twice and spell no class itself')
        t, wt = php_str(s, 'tok')
        if t is None or set(re.findall(r'[\w-]+', t.replace('?:', ''))) != TAUTAN[name]:
            drift.append(f'{name}: $tok is not exactly {sorted(TAUTAN[name])}: {t if t is not None else wt}')
    elif c.count('dti-leadmagnet-cta') != 2:
        drift.append(f'{name}: $cls must name dti-leadmagnet-cta twice')

def odd_ones(values, what):
    """Report the copies that differ from the most common value (not from whichever file came first)."""
    if not values:
        return None
    common, n = collections.Counter(values.values()).most_common(1)[0]
    if n * 2 <= len(values):
        drift.append(f'{what}: no majority version: ' + ', '.join(sorted(values)))
    for f, v in sorted(values.items()):
        if v != common:
            drift.append(f'{f}: {what} differs from the {n} matching copies')
    return common

for blk, got in shared.items():
    if len(set(got.values())) > 1:
        drift.append(f'// {blk} block differs between ' + ', '.join(sorted(got)) + ' (diff them; change both in the same commit)')

ref_attrs = odd_ones(attrs, '$attrs')
ref_cls = odd_ones(cls, '$cls (token aside)')

# pilot-cek.py runs on import, so evaluate only its pattern assignments.
py = here / 'pilot-cek.py'
ns = {}
if not py.is_file():
    broken.append('pilot-cek.py: missing')
elif (src := read(py)) is not None:
    def str_expr(node):
        """Value of a string literal, a name already read here, or `+` of those; anything else (a call, another name)
        is refused instead of run, so a changed pilot-cek.py can neither execute code here nor crash into exit 1."""
        if isinstance(node, ast.Constant) and isinstance(node.value, str):
            return node.value
        if isinstance(node, ast.Name) and node.id in ns:
            return ns[node.id]
        if isinstance(node, ast.BinOp) and isinstance(node.op, ast.Add):
            return str_expr(node.left) + str_expr(node.right)
        raise ValueError(ast.dump(node)[:80])
    try:
        body = ast.parse(src).body
    except (SyntaxError, ValueError, RecursionError, MemoryError) as e:  # syntax error, NUL byte, absurd nesting: exit 2, not a traceback (exit 1)
        broken.append(f'pilot-cek.py: cannot be parsed ({type(e).__name__}: {e})'); body = []
    # The value checked must be the value the script runs with: an assignment to these names anywhere below the top
    # level (inside if / try / for / def / class) could replace it at run time, so it is refused instead of ignored.
    top = {id(n) for n in body}
    TypeAlias = getattr(ast, 'TypeAlias', None)  # absent before Python 3.12, where `type X = …` does not parse anyway
    for node in (n for t in body for n in ast.walk(t)):
        if id(node) in top and (isinstance(node, ast.AugAssign) or
                                isinstance(node, ast.Assign) and len(node.targets) == 1 and isinstance(node.targets[0], ast.Name)):
            continue  # one top-level `name = …` and += are handled below; chained (a = b = …) and tuple targets are not
        # Out of scope (not a syntax form, so ast cannot see it): globals()[...] = …, exec/eval, setattr on the module.
        if isinstance(node, ast.alias) and node.name == '*':  # `from m import *` may bind any of the three names
            broken.append(f'pilot-cek.py:{getattr(node, "lineno", "?")}: star import may rebind _TOK / _ATTRS / _CLS: not checked, refused'); continue
        named = (getattr(node, 'name', None) if isinstance(node, (ast.FunctionDef, ast.AsyncFunctionDef, ast.ClassDef, ast.ExceptHandler, ast.MatchAs, ast.MatchStar)) else
                 node.rest if isinstance(node, ast.MatchMapping) else None)  # case {**_TOK}
        tgts = ([ast.Name(named)] if isinstance(named, str) else
                [node.name] if TypeAlias is not None and isinstance(node, TypeAlias) else  # type _TOK = … (Python 3.12+)
                node.targets if isinstance(node, (ast.Assign, ast.Delete)) else
                [node.target] if isinstance(node, (ast.AugAssign, ast.AnnAssign, ast.NamedExpr, ast.For, ast.AsyncFor, ast.comprehension)) else
                [node.optional_vars] if isinstance(node, ast.withitem) and node.optional_vars else
                [ast.Name(node.asname or node.name.split('.')[0])] if isinstance(node, ast.alias) else [])
        for t in tgts:
            for n in ast.walk(t):
                if isinstance(n, ast.Name) and n.id in ('_TOK', '_ATTRS', '_CLS'):
                    broken.append(f'pilot-cek.py:{getattr(node, "lineno", "?")}: {n.id} assigned other than by one top-level `=`: not checked, refused')
    for node in body:
        if isinstance(node, ast.AugAssign) and isinstance(node.target, ast.Name) and node.target.id in ('_TOK', '_ATTRS', '_CLS'):
            broken.append(f'pilot-cek.py:{node.lineno}: {node.target.id} is changed with an augmented assignment (+= …): not checked, refused')
        if isinstance(node, ast.Assign) and len(node.targets) == 1 and isinstance(node.targets[0], ast.Name) and node.targets[0].id in ('_TOK', '_ATTRS', '_CLS'):
            try:
                ns[node.targets[0].id] = str_expr(node.value)
            except (RecursionError, MemoryError) as e:
                broken.append(f'pilot-cek.py:{node.lineno}: {node.targets[0].id} expression too deep to read ({type(e).__name__})')
            except ValueError as e:
                broken.append(f'pilot-cek.py:{node.lineno}: {node.targets[0].id} is not plain string literals joined with + ({e})')
    line_is(src, 'pilot-cek.py', '_KEEP')
    if not all(k in ns for k in ('_TOK', '_ATTRS', '_CLS')):
        broken.append('pilot-cek.py: _TOK / _ATTRS / _CLS not found as plain assignments')
    else:
        # Same regex, two spellings: PHP writes '/' as '\/', Python's raw strings write "'" as "\'".
        norm = lambda r: r.replace('\\/', '/').replace("\\'", "'")
        if ref_attrs is not None and norm(ns['_ATTRS']) != norm(ref_attrs):
            drift.append('pilot-cek.py: _ATTRS differs from $attrs in the PHP scripts')
        if ref_cls is not None and norm(ns['_CLS'].replace(ns['_TOK'], 'TOKEN')) != norm(ref_cls):
            drift.append('pilot-cek.py: _CLS differs from $cls in the PHP scripts (token aside)')
        # every class a link script protects is protected by pilot-cek.py too (a humanizer rewrite must not alter those boxes)
        missing = set().union(TOKENS, *TAUTAN.values()) - set(re.findall(r'[\w-]+', ns['_TOK'].replace('?:', '')))
        if missing:
            drift.append(f'pilot-cek.py: _TOK lacks {sorted(missing)}')

print(f'checked {len(attrs)}/{len(EXPECTED)} PHP scripts + pilot-cek.py')
for b in broken:
    print('BROKEN', b)
for d in drift:
    print('DRIFT', d)
sys.exit(2 if broken else 1 if drift else 0)
