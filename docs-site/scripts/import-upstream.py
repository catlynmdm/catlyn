#!/usr/bin/env python3
"""Import the upstream core docs (doc/ of pimcore/pimcore at our base tag) as the Platform section.

Usage: python3 scripts/import-upstream.py [--assets-only] /path/to/pimcore/doc

The build runs it with --assets-only, so only the markdown is kept in git.

Markdown goes to docs/platform/, everything else to static/platform/, so a
versioned snapshot only copies the text. Names are renamed the same way the
code was (Pimcore -> Catlyn), except URLs, Pimcore's own products and bundles,
upstream version numbers and the company name.
"""

import os
import re
import shutil
import sys
from pathlib import Path

SITE = Path(__file__).resolve().parent.parent
DOCS = SITE / 'docs' / 'platform'
STATIC = SITE / 'static' / 'platform'

# packages Catlyn ships under its own name; any other pimcore/* package stays as is
OWN_PACKAGES = {'pimcore', 'admin-ui-classic-bundle', 'quill-bundle'}
EXTERNAL_PACKAGES = re.compile(
    r'pimcore/(?!(?:' + '|'.join(OWN_PACKAGES) + r')\b)'
    r'(?:skeleton|demo|data-hub|perspective-editor|frontend-permission-toolkit|system-file-explorer'
    r'|compatibility-bridge-v10|personalization|object-merger|[a-z0-9-]+-bundle)\b'
)
KEEP = [
    re.compile(r'<?https?://[^\s)>\]"\'`]+'),
    re.compile(r'\b[\w.-]+@[\w.-]*pimcore[\w.-]*'),
    EXTERNAL_PACKAGES,
    re.compile(r'Pimcore (?:GmbH|Enterprise|Studio|Academy|Data ?Hub|Portal Engine|Direct Edit|Copilot'
               r'|Customer Data Framework|PaaS|Experience Portal|Commerce Experience)'),
    re.compile(r'Pimcore (?:v?\d+(?:\.\d+|\.x)*)'),
    re.compile(r'Pimcore (?:X|Platform Version)\b'),
    re.compile(r"Enterprise CMS Using Pimcore"),
]


# upstream repos that live in our monorepo; links into them point at our copy
OWN_REPOS = re.compile(
    r'https://github\.com/pimcore/(pimcore|admin-ui-classic-bundle|quill-bundle)/(blob|tree)/[\w.-]+/([^\s)>\]"\'`#]*)'
)
REPO_PATHS = {'pimcore': 'catlyn', 'admin-ui-classic-bundle': 'admin-ui-classic-bundle', 'quill-bundle': 'quill-bundle'}


def own_repo_link(m: re.Match) -> str:
    path = rename_path(Path(m.group(3))).as_posix() if m.group(3) else ''
    return f'https://github.com/catlynmdm/catlyn/{m.group(2)}/main/packages/{REPO_PATHS[m.group(1)]}/{path}'


def rename(text: str) -> str:
    text = OWN_REPOS.sub(own_repo_link, text)
    text = re.sub(r'https://github\.com/pimcore/pimcore/(security|issues)\b', r'https://github.com/catlynmdm/catlyn/\1', text)
    kept: list[str] = []

    def stash(m: re.Match) -> str:
        kept.append(m.group(0))
        return f'\x00{len(kept) - 1}\x00'

    for pattern in KEEP:
        text = pattern.sub(stash, text)
    text = text.replace('PIMCORE', 'CATLYN').replace('Pimcore', 'Catlyn').replace('pimcore', 'catlyn')
    return re.sub(r'\x00(\d+)\x00', lambda m: kept[int(m.group(1))], text)


def rename_path(rel: Path) -> Path:
    return Path(*(rename(part) for part in rel.parts))


LINK = re.compile(r'(!?\[[^\]]*\]\()(<?)([^)\s>]+)(>?)((?:\s+"[^"]*")?\))|(<(?:img|video|source|a)\b[^>]*?\b(?:src|href)=")([^"]+)(")')


def fix_links(text: str, src_dir: Path, doc_root: Path) -> str:
    """Point links at non-markdown files to /platform/... in static/."""

    def target(url: str) -> str | None:
        if re.match(r'^[a-z]+:|^#|^/', url) or '{{' in url:
            return None
        path, _, anchor = url.partition('#')
        if not path or path.endswith('.md'):
            return None
        resolved = (src_dir / path).resolve()
        try:
            rel = resolved.relative_to(doc_root)
        except ValueError:
            return None
        if not resolved.is_file():
            return None
        return '/platform/' + rename_path(rel).as_posix() + ('#' + anchor if anchor else '')

    def sub(m: re.Match) -> str:
        if m.group(1):
            new = target(m.group(3))
            if new is None:
                return m.group(0)
            if not m.group(1).startswith('!'):
                new = 'pathname://' + new
            return f'{m.group(1)}{m.group(2)}{new}{m.group(4)}{m.group(5)}'
        new = target(m.group(7))
        return m.group(0) if new is None else f'{m.group(6)}{new}{m.group(8)}'

    return LINK.sub(sub, text)


INTRO = """
:::note[About this documentation]

Catlyn is a fork of the Pimcore® Community Edition 11.5.14.1. The Platform section is based on the upstream
documentation of that release (© Pimcore GmbH, GPLv3), adapted to Catlyn's names. Pimcore bundles and services
mentioned here are not part of Catlyn and may not work with it. Pimcore® is a trademark of Pimcore GmbH.

:::
"""


def main() -> None:
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    assets_only = '--assets-only' in sys.argv
    if len(args) != 1:
        sys.exit(__doc__)
    doc_root = Path(args[0]).resolve()
    shutil.rmtree(STATIC, ignore_errors=True)
    if not assets_only:
        shutil.rmtree(DOCS, ignore_errors=True)

    pages = files = 0
    for src in sorted(doc_root.rglob('*')):
        if not src.is_file():
            continue
        rel = src.relative_to(doc_root)
        if src.suffix != '.md':
            dest = STATIC / rename_path(rel)
            dest.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(src, dest)
            files += 1
        elif not assets_only:
            dest = DOCS / rename_path(rel)
            # links are fixed against the original names, then renamed with the text
            text = rename(fix_links(src.read_text(encoding='utf-8'), src.parent, doc_root))
            dest.parent.mkdir(parents=True, exist_ok=True)
            dest.write_text(text, encoding='utf-8')
            pages += 1

    if not assets_only:
        index = DOCS / 'README.md'
        text = index.read_text(encoding='utf-8')
        # the upstream demo and academy are Pimcore services, not Catlyn ones
        text = text.split('## Additional resources')[0].rstrip() + '\n'
        text = text.replace('title: Core Framework\n', 'title: Core Framework\nsidebar_label: Overview\nsidebar_position: 0\nslug: /platform\n', 1)
        index.write_text(re.sub(r'^(# .*\n)', lambda m: m.group(1) + INTRO, text, count=1, flags=re.M), encoding='utf-8')
        # Catlyn's own pages go on top of the import
        overlay = SITE / 'overlay' / 'platform'
        if overlay.is_dir():
            shutil.copytree(overlay, DOCS, dirs_exist_ok=True)
    print(f'{pages} pages, {files} files')


if __name__ == '__main__':
    main()
