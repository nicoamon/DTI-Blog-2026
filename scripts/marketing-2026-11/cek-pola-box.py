#!/usr/bin/env python3
"""Night Shift 7b795fbe49: the protected-box regex ($attrs / $cls / tag closers) is copied into every script that
looks for the CTA boxes, because each PHP script is copied alone into the container and run with `wp eval-file`
(a shared `require` file would have to be copied along every time, and a forgotten copy fails only at run time).
The copies must not drift apart: a07abef350 was one copy that missed the fix the others got. This check reads
every copy and fails when one differs. Run it after touching any of them:

    python3 scripts/marketing-2026-11/cek-pola-box.py      (exit 0 = all copies match; 1 = drift, listed)

Compared: $attrs byte for byte (PHP) and against pilot-cek.py's _ATTRS ('\\/' in PHP = '/' in Python);
$cls with the class token(s) replaced by TOKEN; the opening-tag closer [\\s\\/]*> and a close tag that allows
whitespace (<\\/div\\s*> or <\\/\\1\\s*>) in every $marker / $markerRb / $boxes / _KEEP."""
import ast, pathlib, re, sys

here = pathlib.Path(__file__).resolve().parent
PHP = sorted(p for p in here.glob('*.php') if re.search(r"^\$attrs = '", p.read_text(), re.M))
bad = []

def php_str(src, name):
    """Value of `$name = '…' [. $x . '…']*;` with PHP single-quote escapes undone; a variable becomes TOKEN."""
    m = re.search(r'^\$' + name + r" = ((?:'(?:[^'\\]|\\.)*'|\s*\.\s*\$\w+\s*\.\s*)+);$", src, re.M)
    if not m:
        return None
    out = ''
    for lit, var in re.findall(r"'((?:[^'\\]|\\.)*)'|\$(\w+)", m.group(1)):
        out += 'TOKEN' if var else re.sub(r"\\([\\'])", r'\1', lit)
    return out

def php_lines(src, names):
    return [l for l in src.splitlines() if re.match(r'^\$(?:' + names + r') = ', l)]

ref_attrs = ref_cls = None
for p in PHP:
    s = p.read_text()
    a = php_str(s, 'attrs')
    c = php_str(s, 'cls')
    c = c and re.sub(r'dti-leadmagnet-cta', 'TOKEN', c)
    if ref_attrs is None:
        ref_attrs, ref_cls, ref_name = a, c, p.name
    if a != ref_attrs:
        bad.append(f'{p.name}: $attrs differs from {ref_name}')
    if c != ref_cls:
        bad.append(f'{p.name}: $cls differs from {ref_name} (token aside)')
    pats = php_lines(s, 'marker|markerRb|boxes')
    if not pats:
        bad.append(f'{p.name}: no $marker / $boxes line found')
    for l in pats:
        if r"'[\s\/]*>" not in l:
            bad.append(f'{p.name}: opening-tag closer is not [\\s\\/]*> in: {l.strip()}')
        if not re.search(r'<\\/(?:div|\\1)\\s\*>', l):
            bad.append(f'{p.name}: close tag does not allow whitespace (<\\/div\\s*>) in: {l.strip()}')

# pilot-cek.py runs on import, so evaluate only its pattern assignments.
py = here / 'pilot-cek.py'
if not py.is_file():
    sys.exit('pilot-cek.py not found next to this script: nothing checked, not a pass')
tree = ast.parse(py.read_text())
ns = {}
for node in tree.body:
    if isinstance(node, ast.Assign) and isinstance(node.targets[0], ast.Name) and node.targets[0].id in ('_TOK', '_ATTRS', '_CLS'):
        exec(compile(ast.Module([node], []), str(py), 'exec'), ns)
    if isinstance(node, ast.Assign) and isinstance(node.targets[0], ast.Name) and node.targets[0].id == '_KEEP':
        ns['_KEEP_SRC'] = eval(compile(ast.Expression(node.value.args[0]), str(py), 'eval'), ns)
# Same regex, two spellings: PHP writes '/' as '\/', Python's raw strings write "'" as "\'".
norm = lambda r: r.replace('\\/', '/').replace("\\'", "'")
if ref_attrs is not None and norm(ns.get('_ATTRS', '')) != norm(ref_attrs):
    bad.append(f'pilot-cek.py: _ATTRS differs from $attrs in {ref_name}')
if ref_cls is not None and norm(ns.get('_CLS', '').replace(ns.get('_TOK', '\0'), 'TOKEN')) != norm(ref_cls):
    bad.append(f'pilot-cek.py: _CLS differs from $cls in {ref_name} (token aside)')
k = ns.get('_KEEP_SRC', '')
if r'[\s/]*>' not in k or r'</\1\s*>' not in k:
    bad.append('pilot-cek.py: _KEEP closers are not [\\s/]*> … </\\1\\s*>')

print(f'checked {len(PHP)} PHP scripts + pilot-cek.py: ' + ', '.join(p.name for p in PHP))
for b in bad:
    print('DRIFT', b)
if not PHP:
    sys.exit('no PHP script with $attrs found: nothing checked, not a pass')
sys.exit(1 if bad else 0)
