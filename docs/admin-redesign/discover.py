"""Read-only source discovery. Does not boot Laravel, read .env, or access a database.

Run from the repository root: python docs/admin-redesign/discover.py
Artifacts contain source contracts and hashes, never employee records.
"""
import hashlib
import json
from pathlib import Path
import re
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[2]
OUT = Path(__file__).resolve().parent

if '--verify-protected' in sys.argv:
    baseline = json.loads((OUT / 'protected-files.sha256.json').read_text(encoding='utf-8'))
    changed = [name for name, digest in baseline['files'].items()
               if not (ROOT / name).is_file()
               or hashlib.sha256((ROOT / name).read_bytes()).hexdigest() != digest]
    print(json.dumps({'checked': len(baseline['files']), 'changed_or_missing': changed}))
    raise SystemExit(1 if changed else 0)

if any((OUT / name).exists() for name in [
    'source-inventory.json', 'dom-contracts.json', 'protected-files.sha256.json'
]):
    raise SystemExit('Baseline already exists; refusing to overwrite. Use --verify-protected to check protected files.')


def relative(path):
    return path.relative_to(ROOT).as_posix()


def matches(pattern, source):
    return sorted(set(re.findall(pattern, source, re.MULTILINE)))


frontend = sorted(p for p in (ROOT / 'resources').rglob('*') if p.is_file())
inventory = {}
contracts = {}
for path in frontend:
    source = path.read_text(encoding='utf-8-sig')
    name = relative(path)
    inventory[name] = {
        'lines': len(source.splitlines()),
        'sha256': hashlib.sha256(path.read_bytes()).hexdigest(),
        'components': matches(r'<x-([\w.:-]+)', source),
        'includes': matches(r"@(?:include|extends)\(['\"]([^'\"]+)", source),
        'imports': matches(r"(?:import\s+(?:[^;]*?\s+from\s+)?|@import\s*)['\"]([^'\"]+)", source),
    }
    contracts[name] = {
        'ids': matches(r'\bid="([^"]+)"', source),
        'data_attributes': matches(r'\b(data-[a-z][\w-]*)', source),
        'form_names': matches(r'\bname="([^"]+)"', source),
        'routes': matches(r"route\(['\"]([^'\"]+)", source),
        'js_dom_calls': [
            {'line': source.count('\n', 0, m.start()) + 1,
             'call': re.sub(r'\s+', ' ', m.group(0))}
            for m in re.finditer(
                r'(?:querySelector(?:All)?|getElementById|closest)\s*\(\s*[^)]*\)', source)
        ],
        'alpine_attributes': matches(r'\b(x-[\w:-]+)', source),
    }

protected = [ROOT / name for name in [
    'resources/views/pages/form.blade.php',
    'resources/views/components/form/form-field.blade.php',
    'resources/views/components/form/personal-fields.blade.php',
    'resources/views/auth/login.blade.php',
]]
for folder in ['resources/views/attendance', 'app/Http/Controllers', 'app/Models', 'database', 'routes']:
    protected.extend(p for p in (ROOT / folder).rglob('*') if p.is_file())
protected_hashes = {relative(p): hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(set(protected))}
head = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=ROOT, text=True).strip()
for filename, data in [
    ('source-inventory.json', {'git_head': head, 'files': inventory}),
    ('dom-contracts.json', {'git_head': head, 'files': contracts}),
    ('protected-files.sha256.json', {'git_head': head, 'files': protected_hashes}),
]:
    (OUT / filename).write_text(json.dumps(data, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
print(f'Inventoried {len(frontend)} frontend files; hashed {len(protected_hashes)} protected files; HEAD {head}')
