<picture>
  <source srcset="./branding/dist/catlyn-logo-tagline-dark-bg.svg" media="(prefers-color-scheme: dark)" />
  <img src="./branding/dist/catlyn-logo-tagline-light-bg.svg" alt="Catlyn" width="50%" />
</picture>

**Open Source Product Information & Master Data Management Platform**

[![Software License](https://img.shields.io/badge/license-GPLv3-brightgreen.svg?style=flat)](LICENSE.md)
[![PHP](https://img.shields.io/badge/PHP-8.4%20|%208.5-777BB4.svg?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![Symfony](https://img.shields.io/badge/Symfony-7.4-000000.svg?style=flat&logo=symfony)](https://symfony.com/)

***

<h3>One Platform. Every Product. PIM · MDM · DAM · Headless CMS</h3>

API-first, built on Symfony. 100% open source, with no commercial license tier.

<table>
  <tr>
    <td valign="top" width="33%">
      <h4>Core Framework</h4>
      <p>Data objects, assets, documents, the installer and the Symfony bundles that power the platform.</p>
      <a href="packages/catlyn">packages/catlyn →</a>
    </td>
    <td valign="top" width="33%">
      <h4>Admin UI</h4>
      <p>The administration interface: class editor, data editing, assets, documents, users and settings.</p>
      <a href="packages/admin-ui-classic-bundle">packages/admin-ui-classic-bundle →</a>
    </td>
    <td valign="top" width="33%">
      <h4>Product Workspace</h4>
      <p>A modern, configurable workspace for product managers, content editors and reviewers.</p>
      <a href="packages/workspace-bundle">packages/workspace-bundle →</a>
    </td>
  </tr>
</table>

---

## Core Features and Highlights

### Model your data and your editing UI together
Define structured data (products, suppliers, categories, any master data) in a graphical class editor, and the editing interface comes with it. No separate admin to build.

### PIM, MDM, DAM and CMS in one codebase
Product data, digital assets and web content live in the same system. Fewer integrations, fewer imports and exports, no synchronization jobs between tools.

### Built on Symfony, open for extension
Extend Catlyn with Symfony bundles and components. APIs let you feed any frontend, channel or marketplace.

### Truly open source
Licensed under GPLv3 only. Every feature is in the open-source codebase, with no enterprise edition and no license audits.

---

## Getting Started

### Try it online

- <https://demo.catlyn.io/app>: the workspace with the demo data, one click to sign in.
- <https://store.catlyn.io>: a demo shop built with the [Catlyn Ecommerce Bundle](https://github.com/catlynmdm/ecommerce-bundle). Orders are demos.

Both reset every morning. See [Live demos](https://docs.catlyn.io/docs/getting-started/live-demos/).

### Start a new project

Requirements: Docker with Docker Compose.

Try it with the demo store (99 products, photos, team users, data quality and a review workflow):

```bash
docker run -u "$(id -u):$(id -g)" --rm -v "$PWD":/var/www/html catlynmdm/php:8.5 \
    composer create-project catlyn/demo my-project
cd my-project
docker compose up -d
docker compose exec php vendor/bin/catlyn-install    # database schema and your admin user
```

Then open <http://localhost/app>. For an empty project, use `catlyn/skeleton` instead of `catlyn/demo`.
Step by step: [Install in 5 minutes](https://docs.catlyn.io/docs/getting-started/install-docker/).

### Work on Catlyn itself

Clone this repository. The packages in `packages/` are installed from the working tree, and the stack runs on port 8090.

```bash
docker compose up -d --build                         # build images and start the stack
docker compose exec php composer install             # install PHP dependencies
docker compose exec php vendor/bin/catlyn-install    # create the database schema and an admin user
```

Then open the admin UI at <http://localhost:8090/admin> and the frontend at <http://localhost:8090>.

On Linux, run the containers as your own user so that files created in the project stay owned by you:

```bash
export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
```

<details>
<summary>Services and useful commands</summary>

| Service | Purpose |
| --- | --- |
| `nginx` | Web server, bound to `127.0.0.1:8090` |
| `php` | PHP-FPM 8.5 on Debian 13 (`catlynmdm/php:8.5`, built from `.docker/php/Dockerfile`). Set `CATLYN_PHP_VERSION=8.4` to build and run on PHP 8.4. |
| `supervisord` | Queue consumers and maintenance |
| `db` | MariaDB 12.3. For MySQL 9.7, add `-f docker-compose.yaml -f docker-compose.mysql.yaml` to the compose commands. |
| `redis` | Cache |
| `rabbitmq` | Message queue |

```bash
docker compose exec php bin/console                # Symfony / Catlyn console
docker compose exec php bin/console catlyn:maintenance
docker compose logs -f php supervisord
```

</details>

### Running tests

Tests use [Codeception](https://codeception.com/) and run in the Docker `test` profile, against their own database:

```bash
# core suites: Unit, Model, Cache, Service, Twig
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn

# application tests in tests/
docker compose --profile test run --rm test-php vendor/bin/codecept run
```

### Repository layout

| Path | What it is |
| --- | --- |
| `packages/catlyn` | Core framework: `catlyn/catlyn`, `Catlyn\` namespace |
| `packages/admin-ui-classic-bundle` | Admin UI (ExtJS): `catlyn/admin-ui-classic-bundle` |
| `packages/quill-bundle` | Quill WYSIWYG editor: `catlyn/quill-bundle` |
| `packages/workspace-bundle` | Product workspace |
| `demo/` | Demo computer store, published as `catlyn/demo` |
| `src/`, `config/`, `templates/` | Application code (your project) |
| `.docker/` | Docker images and runtime config |
| `branding/` | Logos, colours and typeface |

Composer loads the packages from `packages/*` as path repositories and symlinks them into `vendor/`. Edits under `packages/` take effect immediately, with no `composer update` needed.

---

## Resources

| | |
| --- | --- |
| [Issue Tracker](https://github.com/catlynmdm/catlyn/issues) | Report bugs or request features |
| [Security Policy](SECURITY.md) | Report a vulnerability privately |
| [Brand Kit](branding/README.md) | Logos, colours and typeface |
| [Notice](NOTICE.md) | Upstream origin and list of modifications |

## Contributing

**Bug fixes:** open a pull request with a step-by-step description of how to reproduce the problem.  
**Security vulnerabilities:** never open a public issue; see the [security policy](SECURITY.md).

### Translations
Translation files are YAML files in `packages/*/translations/` and `packages/catlyn/bundles/*Bundle/translations/`.

- The English source file is `admin.en.yaml`
- Each language has its own file, e.g. `admin.de.yaml`, `admin.fr.yaml`
- To improve a translation, edit the file and open a pull request
- To add a language, copy `admin.en.yaml` to `admin.<locale>.yaml`, translate the values, and open a pull request

---

## Security Status

Catlyn starts from the last public release of the 11.5 upstream line. Several security advisories were published against that line afterwards, and their fixes were not released as open source, so **this codebase is still affected by them**. Fixing them in Catlyn is tracked work. Until then, do not expose an instance to the internet or to untrusted users.

The affected areas are:

- Custom Reports (SQL injection, share bypass). The bundle is not installed by default.
- Word Export (authorization bypass). The bundle is not installed by default.
- DataObject class definitions and composite indices (SQL injection)
- Dependency DAO filter (SQL injection)
- Twig sandbox policy bypass
- Unsafe `unserialize()` calls
- WebDAV asset move authorization
- Server-side request forgery when an email with external stylesheets is sent, for example from the test-send dialog
- DataObject class-definition field names (remote code execution)
- Class definition UID handling in blocks (SQL injection)
- Hotspot image data (unsafe `unserialize()`)
- Translation grid date filter in the admin UI (SQL injection)

The full list, with CVE numbers, is in [KNOWN_ISSUES.md](KNOWN_ISSUES.md).

***

## Upstream Origin & Version Transparency
This project is a fork of the [Pimcore® Community Edition](https://github.com/pimcore/pimcore) v11.5.14.1, together with `pimcore/admin-ui-classic-bundle` 1.7.16, `pimcore/quill-bundle` 1.0.3 and `pimcore/skeleton` 2024.4.2. The original work is © Pimcore GmbH and licensed under GPLv3. See [NOTICE.md](NOTICE.md) for the full list of modifications.

## License
Licensed under the GNU General Public License v3.0 (GPLv3). For details, see [LICENSE.md](LICENSE.md).

## Copyright
© Pimcore GmbH  
© 2026 Catlyn Contributors (GPLv3)

## Trademarks
Pimcore® is a trademark of Pimcore GmbH.  
Any use of the Pimcore® name in this repository is purely descriptive, to identify the original upstream project.

***

## About
Catlyn is an independent project maintained by its contributors. It is not affiliated with Pimcore GmbH.

For questions, suggestions or contributions, open an issue at <https://github.com/catlynmdm/catlyn/issues>.
