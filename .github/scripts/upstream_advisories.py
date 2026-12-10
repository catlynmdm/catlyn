#!/usr/bin/env python3
"""Check Packagist security advisories for the upstream packages Catlyn is based on.

composer audit cannot see these, because our packages are named catlyn/*.
Fails when an advisory affects our upstream base and is not listed in
.github/upstream-advisories.txt (each listed advisory is tracked in KNOWN_ISSUES.md)
or in .github/upstream-advisories-not-affected.txt (checked against our code, fixed).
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
NOT_AFFECTED_FILE = Path(__file__).resolve().parents[1] / 'upstream-advisories-not-affected.txt'


def version_key(v):
    return [int(p) for p in re.findall(r'\d+', v)]


def split_groups(constraint):
    """Some advisories glue ranges together without a separator, e.g. '<=12.3<=11.5.13'.
    Each glued comparison is read as its own alternative, so a range is never missed."""
    groups = []
    for group in constraint.split('|'):
        parts = [p.strip() for p in group.split(',') if p.strip()]
        if len(parts) == 1 and len(re.findall(r'(?:>=|<=|>|<|==)', parts[0])) > 1:
            groups += re.findall(r'(?:>=|<=|>|<|==)\s*v?[\d.]+', parts[0])
        else:
            groups.append(group)
    return groups


def matches(version, constraint):
    """Packagist format: '>=1.0,<1.5|>=2.0,<2.1'."""
    v = version_key(version)
    for group in split_groups(constraint):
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

    def ids(path):
        if not path.exists():
            return set()
        return {line.split('#')[0].strip() for line in path.read_text().splitlines()} - {''}

    known, not_affected = ids(KNOWN_FILE), ids(NOT_AFFECTED_FILE)

    affecting = []
    for package, advisories in data.items():
        for adv in advisories:
            if matches(BASE[package], adv['affectedVersions']):
                affecting.append((adv['advisoryId'], package, adv.get('cve') or '-', adv['title']))

    new = [a for a in affecting if a[0] not in known | not_affected]
    for adv_id, package, cve, title in sorted(affecting):
        status = 'n/a  ' if adv_id in not_affected else 'known' if adv_id in known else 'NEW  '
        print(f'{status} {adv_id} {package} {cve} {title}')
    open_count = len([a for a in affecting if a[0] not in not_affected])
    print(f'\n{open_count} advisories affect our upstream base, {len(new)} not yet triaged. '
          f'{len(affecting) - open_count} more match by version but are fixed in our code.')
    stale = known - {a[0] for a in affecting}
    if stale:
        print(f'Listed as known but no longer matched, check them: {", ".join(sorted(stale))}')
    if '--list-ids' in sys.argv:
        for a in sorted(affecting):
            print(f'{a[0]}  # {a[1]} {a[2]} {a[3]}')
    return 1 if new else 0


if __name__ == '__main__':
    sys.exit(main())
