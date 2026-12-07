#!/usr/bin/env python3
"""Copy the docs that live next to the code into the site, so there is one source for each page.

Runs before every build and start. The generated files are git-ignored. Links to
repo files that are not on the site point at GitHub.
"""

import json
import os
import re
import shutil
import urllib.request
from pathlib import Path

SITE = Path(__file__).resolve().parent.parent
REPO = SITE.parent
GITHUB = 'https://github.com/catlynmdm/catlyn'

# repo file -> site file
PAGES = {
    'packages/admin-ui-classic-bundle/README.md': 'docs/bundles/admin-ui/README.md',
    'packages/quill-bundle/README.md': 'docs/bundles/quill/README.md',
    'packages/quill-bundle/doc/00_Installation.md': 'docs/bundles/quill/00_Installation.md',
    'packages/quill-bundle/doc/01_Migration_to_Quill.md': 'docs/bundles/quill/01_Migration_to_Quill.md',
    'packages/pim-workspace-bundle/README.md': 'docs/bundles/pim-workspace/README.md',
}
FILES = {
    'packages/pim-workspace-bundle/docs/openapi.yaml': 'static/bundles/pim-workspace/openapi.yaml',
}
SIDEBAR = {
    'docs/bundles/admin-ui/README.md': ('Admin UI', 1),
    'docs/bundles/quill/README.md': ('Quill Editor', 2),
    'docs/bundles/pim-workspace/README.md': ('Product Workspace', 3),
}

LINK = re.compile(r'(\]\()([^)\s]+)(\))')


def relink(text: str, src: str, dest: str) -> str:
    def sub(m: re.Match) -> str:
        url = m.group(2)
        if re.match(r'^[a-z]+:|^#|^/', url):
            return m.group(0)
        path, _, anchor = url.partition('#')
        target = os.path.normpath(os.path.join(os.path.dirname(src), path))
        anchor = '#' + anchor if anchor else ''
        if target in PAGES:
            rel = os.path.relpath(PAGES[target], os.path.dirname(dest))
            return f'{m.group(1)}{rel}{anchor}{m.group(3)}'
        if target in FILES:
            return f'{m.group(1)}pathname:///{FILES[target].removeprefix("static/")}{m.group(3)}'
        if target == 'README.md' and anchor == '#security-status':
            return f'{m.group(1)}/security#known-issues{m.group(3)}'
        kind = 'tree' if (REPO / target).is_dir() else 'blob'
        return f'{m.group(1)}{GITHUB}/{kind}/main/{target}{anchor}{m.group(3)}'

    return LINK.sub(sub, text)


def front_matter(dest: str, src: str) -> str:
    lines = [f'custom_edit_url: {GITHUB}/edit/main/{src}']
    if dest in SIDEBAR:
        label, position = SIDEBAR[dest]
        lines += [f'sidebar_label: {label}', f'sidebar_position: {position}']
    return '---\n' + '\n'.join(lines) + '\n---\n\n'


def write(dest: str, text: str) -> None:
    out = SITE / dest
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(text, encoding='utf-8')


def security_page() -> str:
    policy = (REPO / 'SECURITY.md').read_text(encoding='utf-8')
    issues = (REPO / 'KNOWN_ISSUES.md').read_text(encoding='utf-8')
    # drop the file's own title and nest its sections under "Known issues"
    issues = re.sub(r'^(#{2,3}) ', r'#\1 ', issues.split('\n', 1)[1], flags=re.M)
    # the policy's short "Known Issues" note points at the README; the full list replaces it
    policy = re.split(r'^## Known Issues\s*$', policy, flags=re.M | re.I)[0]
    text = policy.rstrip() + '\n\n## Known issues\n' + issues
    return '---\ntitle: Security\n---\n\n' + relink(text, 'SECURITY.md', 'src/pages/security.md')


def releases_page() -> str:
    head = '---\ntitle: Releases\n---\n\n# Releases\n\n'
    request = urllib.request.Request(f'https://api.github.com/repos/catlynmdm/catlyn/releases?per_page=50',
                                     headers={'Accept': 'application/vnd.github+json'})
    if os.environ.get('GITHUB_TOKEN'):
        request.add_header('Authorization', 'Bearer ' + os.environ['GITHUB_TOKEN'])
    try:
        with urllib.request.urlopen(request, timeout=20) as response:
            releases = json.load(response)
    except OSError as error:
        print(f'releases: {error}; writing a link instead')
        return head + f'See the [releases on GitHub]({GITHUB}/releases).\n'
    out = [head]
    for release in releases:
        if release.get('draft'):
            continue
        tag = release['tag_name']
        badge = ' (pre-release)' if release.get('prerelease') else ''
        date = (release.get('published_at') or '')[:10]
        body = re.sub(r'^(#{1,4}) ', r'#\1 ', release.get('body') or '', flags=re.M).strip()
        out.append(f'## {release.get("name") or tag}{badge}\n\n`{tag}` · {date} · [on GitHub]({release["html_url"]})\n\n{body}\n\n')
    if len(out) == 1:
        out.append('No releases yet.\n')
    return ''.join(out)


def main() -> None:
    for src, dest in PAGES.items():
        text = (REPO / src).read_text(encoding='utf-8')
        write(dest, front_matter(dest, src) + relink(text, src, dest))
    for src, dest in FILES.items():
        (SITE / dest).parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(REPO / src, SITE / dest)
    write('src/pages/security.md', security_page())
    write('src/pages/releases.md', releases_page())
    print(f'{len(PAGES)} pages, {len(FILES)} files, security, releases')


if __name__ == '__main__':
    main()
