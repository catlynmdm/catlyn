# Catlyn documentation

The source of [docs.catlyn.io](https://docs.catlyn.io), built with [Docusaurus](https://docusaurus.io/).

## Layout

| Path | What it is |
| --- | --- |
| `docs/platform/` | Core framework docs, imported from upstream (see below). Edit them here. |
| `overlay/platform/` | Catlyn pages that replace imported ones, e.g. the installation guides |
| `docs/bundles/README.md` | Bundles overview. The bundle pages are copied from `packages/*` on every build. |
| `versioned_docs/` | Released versions. `docs/` is "Next". |
| `scripts/sync-repo-docs.py` | Copies bundle READMEs, `SECURITY.md`, `KNOWN_ISSUES.md` and the GitHub releases into the site |
| `scripts/import-upstream.py` | Imports the upstream `doc/` folder and renames Pimcore to Catlyn |

Bundle pages, the security page and the releases page are generated, so edit their source in the repo (`packages/*/README.md`, `SECURITY.md`, `KNOWN_ISSUES.md`).

## Local preview

Images of the platform docs come from upstream and are not kept in git. Fetch them once:

```bash
git clone --depth 1 --filter=blob:none --sparse --branch v11.5.14.1 https://github.com/pimcore/pimcore.git /tmp/upstream
git -C /tmp/upstream sparse-checkout set doc
python3 scripts/import-upstream.py --assets-only /tmp/upstream/doc
```

Then:

```bash
npm ci
npm start          # http://localhost:3000
npm run build      # static site in build/
```

## Re-importing the upstream docs

`python3 scripts/import-upstream.py /tmp/upstream/doc` rewrites `docs/platform/` from scratch and then applies `overlay/platform/`. Local edits to imported pages are lost, so move them into `overlay/` first.

## Releasing a version

When a release is tagged, snapshot the docs: `npx docusaurus docs:version 1.1`, then set `lastVersion` in `docusaurus.config.ts`.

## Deployment

`.github/workflows/docs.yaml` builds the site on every push to `main` that touches the docs or the files they are built from, and publishes it to GitHub Pages under `docs.catlyn.io` (see `static/CNAME`).
