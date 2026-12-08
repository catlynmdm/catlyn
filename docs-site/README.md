# Catlyn documentation

The source of [docs.catlyn.io](https://docs.catlyn.io), built with [Docusaurus](https://docusaurus.io/).

## Layout

| Path | What it is |
| --- | --- |
| `docs/` | The guides: getting started, the workspace guide, administration, developers and operations. The order is in `sidebars.ts`. |
| `docs/bundles/README.md` | Bundles overview. The bundle pages are copied from `packages/*/README.md` on every build. |
| `src/pages/index.tsx` | The homepage |
| `src/components/Shot.tsx` | Screenshot frame for doc pages: `<Shot src="product-list" alt="…" />` in an `.mdx` page |
| `static/img/screenshots/` | Workspace screenshots, made by `scripts/screenshots.mjs` |
| `scripts/sync-repo-docs.py` | Copies the bundle READMEs, `SECURITY.md`, `KNOWN_ISSUES.md` and the GitHub releases into the site |

Bundle pages, the security page and the releases page are generated, so edit their source in the repo (`packages/*/README.md`, `SECURITY.md`, `KNOWN_ISSUES.md`).

Pages that show screenshots are `.mdx`. Plain `.md` pages are read as CommonMark, so they can't import components.

## Local preview

```bash
npm ci
npm start          # http://localhost:3000
npm run build      # static site in build/; fails on broken links
```

## Screenshots

The screenshots come from a real workspace with the demo data (`bin/console catlyn:workspace:demo` and `catlyn:workspace:demo:devices`). With an install running, regenerate them all:

```bash
(cd ../packages/workspace-bundle/assets && npm ci)    # Playwright comes from here
WORKSPACE_URL=http://127.0.0.1:8090/app node scripts/screenshots.mjs
```

`WORKSPACE_USER` and `WORKSPACE_PASSWORD` default to admin/admin. Set `CHROME` to a browser binary if Playwright's own Chromium isn't installed, or `PLAYWRIGHT_DIR` to another folder that has Playwright. The script needs `cwebp` to write the WebP files.

## Deployment

`.github/workflows/docs.yaml` builds the site on every push to `main` that touches the docs or the files they are built from, and publishes it to GitHub Pages under `docs.catlyn.io` (see `static/CNAME`).
