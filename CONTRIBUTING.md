# Contributing to Catlyn

Thanks for helping. This guide takes you from a fresh clone to a merged pull request. If something here is wrong or unclear, that is a bug too: open an issue or fix it in your first PR.

## Ways to help

- **Fix a bug or build a small feature.** Issues labelled [`good first issue`](https://github.com/catlynmdm/catlyn/labels/good%20first%20issue) are scoped for a first contribution and say where to start.
- **Report a bug.** Open an [issue](https://github.com/catlynmdm/catlyn/issues/new/choose) with the steps to reproduce it, what you expected and what happened.
- **Improve the docs.** The documentation site [docs.catlyn.io](https://docs.catlyn.io) is built from [`docs-site/`](docs-site).
- **Translate.** Translations are YAML files in `packages/*/translations/` and `packages/catlyn/bundles/*Bundle/translations/`. The English source is `admin.en.yaml`. To add a language, copy it to `admin.<locale>.yaml` and translate the values.
- **Security issues** never go in a public issue. Report them privately as described in [SECURITY.md](SECURITY.md).

## What you need

- Git, and Docker with Docker Compose v2. Everything else runs in containers.
- Node.js 26 (see [`.nvmrc`](.nvmrc)), only if you change JavaScript or CSS.
- About 8 GB of free memory for the stack and the test containers.

## Set up the project

```bash
git clone https://github.com/catlynmdm/catlyn.git
cd catlyn
bin/dev-setup
```

`bin/dev-setup` builds and starts the Docker stack, installs the PHP dependencies, installs Catlyn with an admin user and loads 200 sample products. Running it again is safe: an installed database is kept.

Open the product workspace at <http://localhost:8090/app> and the classic admin at <http://localhost:8090/admin>, and sign in as `admin` / `catlyn-admin`. The admin opens in the classic theme. `bin/dev-setup --help` lists the options (another port, your own admin login, no sample products), and the [Developer quickstart](https://docs.catlyn.io/docs/getting-started/developer-quickstart/) has the day-to-day commands.

On Linux, `bin/dev-setup` runs the containers as your own user so that files they create stay owned by you. For later `docker compose` commands, set the same once per shell:

```bash
export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
```

## How the repository is organised

| Path | What it is | Package |
| --- | --- | --- |
| `packages/catlyn` | Core framework: data objects, assets, documents, the `Catlyn\` namespace, core bundles in `bundles/` | `catlyn/catlyn` |
| `packages/admin-ui-classic-bundle` | The classic admin UI (ExtJS) at `/admin` | `catlyn/admin-ui-classic-bundle` |
| `packages/workspace-bundle` | The product workspace at `/app`: Symfony API plus a React app in `assets/` | `catlyn/workspace-bundle` |
| `packages/quill-bundle` | The Quill WYSIWYG editor | `catlyn/quill-bundle` |
| `demo/` | The demo computer store | `catlyn/demo` |
| `src/`, `config/`, `templates/`, `tests/` | The application that runs the stack on port 8090 | |
| `docs-site/` | docs.catlyn.io (Docusaurus) | |
| `.docker/` | Docker images and runtime config | |

This is a monorepo. Composer installs `packages/*` as path repositories and symlinks them into `vendor/`, so edits take effect immediately. On every push to `main`, a workflow copies each package to its own read-only repository, and Packagist publishes from those. Always open pull requests here, never in the split repositories.

Catlyn started as a fork of Pimcore 11.5. Code you find upstream usually maps across once you rename `Pimcore\` to `Catlyn\`. Don't copy code from Pimcore releases under the commercial license (POCL); only GPLv3 code can come in.

## Make a change

1. **Find or open an issue first** for anything larger than a typo, so we can agree on the approach before you write code. Comment on the issue to say you are working on it.
2. **Branch from `main`.** Name the branch after what it does, for example `fix/asset-folder-rename` or `feat/workspace-bulk-delete`.
3. **Keep the change focused.** One fix or feature per pull request. Don't reformat code you are not otherwise changing.
4. **Add a test** that fails without your change and passes with it.
5. **Run the checks below** before you push.

### Code style

- PHP 8.4 compatible code, with `declare(strict_types=1);` in new files.
- Formatting follows [`.php-cs-fixer.dist.php`](.php-cs-fixer.dist.php) and [`.editorconfig`](.editorconfig).
- New PHP files get the Catlyn license header (copy it from a neighbouring file).
- Configuration over hard-coding: colours, labels and branding come from configuration or settings, and data shapes come from class definitions. A feature must work for any project's data model, not just the demo's.
- Write user-facing text in plain English, and add it to the English translation file instead of putting it in templates or code.

### Frontend code

- **Workspace (React, TypeScript)** in `packages/workspace-bundle/assets`:

  ```bash
  cd packages/workspace-bundle/assets
  npm ci
  npm run dev       # rebuild into ../public/build on every change
  npm test          # Vitest
  npm run build     # type check and production build
  ```

- **Classic admin** (`packages/admin-ui-classic-bundle`) and **TinyMCE** (`packages/catlyn/bundles/TinymceBundle`) build with Webpack Encore: `npm ci && npx encore production`.

The built files in `public/build` are committed. Rebuild them in the same pull request as the source change, with Node.js 26. CI checks that they match a fresh build.

## Run the checks

Tests use [Codeception](https://codeception.com/) and PHPUnit. They run in the Docker `test` profile against their own database, so they don't touch your development data.

```bash
# core suites: Unit, Model, Cache, Service, Twig
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn

# one suite or one file
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn Model DataObject/ObjectTest

# classic admin
docker compose --profile test run --rm test-php sh -c \
    'vendor/bin/codecept build -c packages/admin-ui-classic-bundle && vendor/bin/codecept run -c packages/admin-ui-classic-bundle'

# product workspace (unit and integration)
docker compose --profile test run --rm test-php vendor/bin/phpunit -c packages/workspace-bundle/phpunit.xml.dist

# application tests in tests/
docker compose --profile test run --rm test-php vendor/bin/codecept run

# static analysis and automated refactoring checks, as CI runs them
docker compose exec php vendor/bin/phpstan analyse -c phpstan.dist.neon --memory-limit=4G
docker compose exec php vendor/bin/rector process --dry-run
```

CI runs all of this on PHP 8.4, 8.5 and 8.6, against MySQL 8.4 and 9.7 and MariaDB 11.4, 11.8 and 12.3. It also runs `composer audit`, `npm audit` and a check for new upstream security advisories. If a job fails only on one database, the job log names it. You can switch your local stack to MySQL with `-f docker-compose.yaml -f docker-compose.mysql.yaml`.

Don't add new PHPStan errors to the baseline. Fix them, or explain in the pull request why one can't be fixed.

## Open a pull request

- Write a short title that says what changes, for example "Workspace: keep filters when switching views".
- In the description, say why, what changed, and how you tested it. Add screenshots for UI changes. Link the issue with `Fixes #123`.
- Note anything that changes behaviour for existing projects. Those changes also need an entry in [UPGRADE.md](UPGRADE.md).
- Keep commits readable. They are kept as they are when merged, so tidy up "fix typo" commits before asking for review.
- A maintainer reviews within a few working days. All CI checks must pass before merging.

## Releases

Catlyn 1.x is a long-term support line with bug and security fixes; the dates are on [Security and support](https://docs.catlyn.io/docs/support/). Every release is stable and tagged on `main` as `vX.Y.Z`, and Packagist picks it up from the split repositories. Patch releases must not break existing projects; behaviour changes need an UPGRADE.md entry. Maintainers handle releases as described in [docs/releasing.md](docs/releasing.md).

## License

Catlyn is licensed under the [GNU General Public License version 3](LICENSE.md). By opening a pull request, you agree that your contribution is released under the same license.

## Getting help

Ask in the [issue tracker](https://github.com/catlynmdm/catlyn/issues) with the `type: question` label. For commercial support, see [catlyn.io](https://catlyn.io/#contact).
