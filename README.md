# Catlyn

Catlyn is an open source PIM / MDM platform (product information and master data management, with digital asset management and a CMS).

Catlyn is a fork of [Pimcore](https://github.com/pimcore/pimcore) 11.5 Community Edition, released under the GNU GPLv3. See [NOTICE.md](NOTICE.md) for attribution and the list of changes.

Repository: <https://github.com/catlynmdm/catlyn>

## Repository layout

| Path | What it is |
| --- | --- |
| `packages/catlyn` | Core framework: `catlyn/catlyn`, `Catlyn\` namespace |
| `packages/admin-ui-classic-bundle` | Admin UI (ExtJS): `catlyn/admin-ui-classic-bundle` |
| `packages/quill-bundle` | Quill WYSIWYG editor: `catlyn/quill-bundle` |
| `src/`, `config/`, `templates/` | Application code (your project) |
| `.docker/` | Docker images and runtime config |

Composer loads the packages from `packages/*` as path repositories and symlinks them into `vendor/catlyn/`. Edits under `packages/` take effect immediately, with no `composer update` needed.

## Running locally (Docker)

Requirements: Docker with Docker Compose.

```bash
# 1. build images and start the stack
docker compose up -d --build

# 2. install PHP dependencies
docker compose exec php composer install

# 3. install Catlyn (creates the database schema and an admin user)
docker compose exec php vendor/bin/catlyn-install
```

Then open:

- Admin UI: <http://localhost:8090/admin>
- Frontend: <http://localhost:8090>

On Linux, run the containers as your own user so that files created in the project stay owned by you:

```bash
export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
```

### Services

| Service | Purpose |
| --- | --- |
| `nginx` | Web server, bound to `127.0.0.1:8090` |
| `php` | PHP-FPM 8.3 (`catlyn/php:8.3`, built from `.docker/php/Dockerfile`) |
| `supervisord` | Queue consumers and maintenance |
| `db` | MariaDB 10.11 |
| `redis` | Cache |
| `rabbitmq` | Message queue |

### Useful commands

```bash
docker compose exec php bin/console                # Symfony / Catlyn console
docker compose exec php bin/console catlyn:maintenance
docker compose logs -f php supervisord
```

## Naming conventions

All of these were renamed from their upstream names:

| Upstream | Catlyn |
| --- | --- |
| `Pimcore\…` PHP namespace | `Catlyn\…` |
| `pimcore/*` Composer packages | `catlyn/*` |
| `PIMCORE_*` env vars / constants | `CATLYN_*` |
| `pimcore:` config root, `pimcore_*` services, routes, Twig functions | `catlyn:`, `catlyn_*` |
| `pimcore.*` admin JS namespace | `catlyn.*` |
| `bin/pimcore-install` | `bin/catlyn-install` |

## Security

Catlyn starts from Pimcore 11.5.14.1, the last public 11.5 release. Several security advisories were published against Pimcore 11.5 after that release. Their fixes were not released as open source for the 11.x line, so **this codebase is still affected by them**. Fixing them in Catlyn is tracked work. Until then, do not expose an instance to the internet or to untrusted users.

The advisories, all affecting `pimcore/pimcore` ≤ 11.5.14.1, are listed at <https://packagist.org/security-advisories/>. The affected areas are:

- Custom Reports (SQL injection, share bypass). The bundle is not installed by default.
- Word Export (authorization bypass). The bundle is not installed by default.
- DataObject class definitions and composite indices (SQL injection)
- Dependency DAO filter (SQL injection)
- Twig sandbox policy bypass
- Unsafe `unserialize()` calls
- WebDAV asset move authorization
- Environment and cookie data in the HTTP error log

To report a vulnerability, see [SECURITY.md](SECURITY.md).

## License

GNU General Public License v3.0 or later. See [LICENSE.md](LICENSE.md) and [gpl-3.0.txt](gpl-3.0.txt).
