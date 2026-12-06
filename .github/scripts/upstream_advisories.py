#!/usr/bin/env python3
"""Check Packagist security advisories for the upstream packages Catlyn is based on.

composer audit cannot see these, because our packages are named catlyn/*.
Fails when an advisory affects our upstream base and is not listed in
.github/upstream-advisories.txt (each listed advisory is tracked in KNOWN_ISSUES.md).
"""
import json
import re
import sys
import urllib.parse
import urllib.request
from pathlib import Path

# upstream package -> version our fork is based on (see NOTICE.md)
BASE = {
    'pimcore/pimcore': '11.5.14.1',
    'pimcore/admin-ui-classic-bundle': '1.7.16',
    'pimcore/quill-bundle': '1.0.3',
}
KNOWN_FILE = Path(__file__).resolve().parents[1] / 'upstream-advisories.txt'


def version_key(v):
    return [int(p) for p in re.findall(r'\d+', v)]


def matches(version, constraint):
    """Packagist format: '>=1.0,<1.5|>=2.0,<2.1'."""
    v = version_key(version)
    for group in constraint.split('|'):
        ok = True
        for part in filter(None, (p.strip() for p in group.split(','))):
            m = re.match(r'(>=|<=|>|<|==|=)?\s*v?([\d.]+)', part)
            if not m:
                continue
            op, ref = m.group(1) or '=', version_key(m.group(2))
            n = max(len(v), len(ref))
            a, b = v + [0] * (n - len(v)), ref + [0] * (n - len(ref))
            ok &= {'>=': a >= b, '<=': a <= b, '>': a > b, '<': a < b, '=': a == b, '==': a == b}[op]
        if ok:
            return True
    return False


def main():
    query = urllib.parse.urlencode([('packages[]', p) for p in BASE])
    req = urllib.request.Request(
        'https://packagist.org/api/security-advisories/?' + query,
        headers={'User-Agent': 'catlyn-ci'},
    )
    data = json.load(urllib.request.urlopen(req, timeout=30))['advisories']

    known = set()
    if KNOWN_FILE.exists():
        known = {line.split('#')[0].strip() for line in KNOWN_FILE.read_text().splitlines()} - {''}

    affecting = []
    for package, advisories in data.items():
        for adv in advisories:
            if matches(BASE[package], adv['affectedVersions']):
                affecting.append((adv['advisoryId'], package, adv.get('cve') or '-', adv['title']))

    new = [a for a in affecting if a[0] not in known]
    for adv_id, package, cve, title in sorted(affecting):
        print(f"{'NEW  ' if adv_id not in known else 'known'} {adv_id} {package} {cve} {title}")
    print(f'\n{len(affecting)} advisories affect our upstream base, {len(new)} not yet tracked.')
    if '--list-ids' in sys.argv:
        for a in sorted(affecting):
            print(f'{a[0]}  # {a[1]} {a[2]} {a[3]}')
    return 1 if new else 0


if __name__ == '__main__':
    sys.exit(main())
