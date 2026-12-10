# Platform upgrade plan

**Status:** Steps 0 and 1 are done (2026-12-06). Step 2 is next.

**Goal:** move Catlyn from PHP 8.3, Symfony 6.4, DBAL 3 and MariaDB 10.11 to PHP 8.5, Symfony 7.4 LTS, DBAL 4, MySQL 9.7 and MariaDB 12.3, with the code free of deprecations. Target versions and their support dates are in [platform-support.md](platform-support.md).

## 1. Where we are today

| Area | Current state |
| --- | --- |
| PHP | 8.3 in Docker (`catlyn/php:8.3`). Every package's `composer.json` allows `~8.1 \|\| ~8.2 \|\| ~8.3` only. |
| Symfony | 6.4.51 |
| Doctrine | DBAL 3.10.7, ORM 3.8, doctrine-bundle 2.19.4, migrations-bundle 3.7.1 |
| Database | MariaDB 10.11 in Docker, `server_version` pinned in `config/local/database.yaml` |
| Node | Asset builds use Webpack Encore 4 (admin UI, TinyMCE) and Vite 5 (workspace bundle) |
| Tests | Codeception: 77 test classes in `packages/catlyn/tests` (Model 46, Unit 23, Cache 3, Service 2, Twig 2, Support 1) and 3 in `tests/`. Nothing tests the admin UI or the REST endpoints. Whether the suite currently passes is unknown and gets checked in Step 1. |
| CI | None (no `.github/workflows`) |
| Static analysis | PHPStan 1.12 is listed in require-dev but has no config or baseline. No Rector. |

### How much code is affected

Measured on 1,812 PHP files in `packages/` and `src/`:

| Finding | Size | Kind of fix |
| --- | --- | --- |
| Implicit nullable parameters (deprecated since PHP 8.4) | 758 in 294 files | Mechanical, done with Rector |
| Optional parameter declared before a required one | 6 | Manual |
| `$request->get()` (deprecated in Symfony 7.4) | 939 calls in 39 files, nearly all admin controllers | Semi-mechanical. Each call has to read from the right place: query, request body or route attributes. |
| Docblock annotations such as `@Route` and `@ParamConverter` | 461 in 49 files | Rector, then a manual check |
| `ContainerAwareInterface` / `ContainerAwareTrait` (removed in Symfony 7) | 25 in 12 files | Manual: inject the services instead |
| `symfony/templating` (no Symfony 7 release) | 7 in 5 files | Manual: move to Twig only |
| `Connection::PARAM_*` (removed in DBAL 4) | 4 in 3 files | Mechanical |
| Raw SQL through DBAL | 654 calls in 193 files | Review for MySQL 9 / MariaDB 12 compatibility |
| `quote()` / `quoteIdentifier()` | 341 in 88 files | Check the signature changes in DBAL 4 |
| `utf8` (3-byte) collations in install SQL and migrations | 36, mostly `InstallBundle/dump/install.sql` | Move to `utf8mb4` and add a conversion migration |
| `serialize()` / `unserialize()` | 122 in 73 files | Not an upgrade blocker. Overlaps with a known security advisory. |

## 2. Dependency inventory

### PHP: direct dependencies that need a major upgrade

"Latest" is the newest stable release on Packagist as of 2026-12-06.

| Package | Installed | Latest | Constraints of latest | Notes |
| --- | --- | --- | --- | --- |
| symfony/* (about 50 packages) | 6.4.51 | 7.4.25 (target), 8.2.0 | 7.4: PHP ≥ 8.2 | Main upgrade, Step 3 |
| doctrine/dbal | 3.10.7 | 4.6.0 | PHP ^8.2 | Step 4. See the breaking changes below. |
| doctrine/doctrine-bundle | 2.19.4 | 3.4.2 | PHP ^8.4, DBAL ^4 only, Symfony ^6.4/^7/^8 | Step 4 |
| doctrine/doctrine-migrations-bundle | 3.7.1 | 4.0.1 | PHP ^8.4, doctrine-bundle ^3 | Step 4. Also drop the old `conflict: 3.4.0` entry. |
| doctrine/persistence | 3.4.5 | 4.2.1 | PHP ^8.1 | Step 4 |
| doctrine/collections | 2.6.0 | 3.1.1 | | Transitive. Follows ORM. |
| nesbot/carbon | 2.73.0 | 3.15.2 | PHP ^8.1 | Carbon 3 changes `diffIn*` return types (float and signed). Needs care. |
| guzzlehttp/guzzle (+ psr7, promises) | 7.17.2 | 8.6.2 | PHP ^7.4 \|\| ^8.0 | New major. Check how `http-interop/http-factory-guzzle` is used. |
| phpoffice/phpspreadsheet | 3.10.10 | 5.12.0 | PHP ^8.2 | Two majors. Used by admin CSV/XLSX export. |
| endroid/qr-code | 5.1.0 | 6.2.0 | 6.2 needs PHP ^8.5; 6.1 needs ^8.4 | Pin `^6.1` while PHP 8.4 is supported |
| scheb/2fa-bundle (+ google-authenticator) | 7.16.0 | 8.9.0 | PHP 8.4–8.6, Symfony ^7.4/^8 | Install together with Symfony 7.4 |
| symfony/monolog-bundle | 3.11.2 | 4.1.0 | Symfony ^7.3/^8 | Step 3 |
| cbschuld/browser.php | 1.9.6 | 2.0.0 | PHP ≥ 8.0 | Admin bundle only |
| phpstan/phpstan | 1.12.29 | 2.4.0 | | Remove the `phpstan/phpdoc-parser >=2.0` conflict |
| phpunit/phpunit | 12.5 (root), ^9 / 10.2.7 in packages | 13.5.1 | 13 needs PHP ≥ 8.4.1 | Use one constraint across all packages |

### PHP: dependencies already on their latest major

These need no change, or a patch update only. Each one supports Symfony 7.4 where relevant:

twig/twig 3.31, twig/extra-bundle, twig/string-extra, monolog/monolog 3.13, league/flysystem 3.36, league/flysystem-bundle 3.7, league/csv 9.30, sabre/dav 4.7.1, presta/sitemap-bundle 4.3, symfony-cmf/routing-bundle 3.2, friendsofsymfony/jsrouting-bundle 3.6, knplabs/knp-paginator-bundle 6.12, symfony/webpack-encore-bundle 2.4, spatie/image-optimizer 1.10, egulias/email-validator 4.0, mpratt/embera 2.0, matthiasmullie/minify 1.3, doctrine/orm 3.8, doctrine/inflector 2.1, tijsverkoyen/css-to-inline-styles 2.4, myclabs/deep-copy 1.14, composer/ca-bundle 1.6, pear/net_url2 2.2.

`sabre/dav` 4.7 keeps `sabre/http`, `sabre/xml`, `sabre/uri`, `sabre/event` and `sabre/vobject` on their current majors. These look outdated in `composer outdated`, but sabre/dav itself caps them. Leave them where they are.

### Abandoned or unmaintained packages

| Package | Status | Proposed replacement |
| --- | --- | --- |
| doctrine/annotations | Abandoned | Remove after the docblock annotations move to PHP attributes (Step 3) |
| symfony/templating | No release after 6.4. Removed in Symfony 7. | Twig directly (5 files) |
| codeception/phpunit-wrapper | Abandoned (dev only, admin bundle) | Dropped (Step 5). It was never installed: only the root `require-dev` is. The packages' dev requirements now match the root lock. |
| neitanod/forceutf8 | Last release 2019 | Replaced by `Text::toUtf8()` (Step 5). Same output wherever ForceUTF8 produced valid UTF-8 (200k random strings), and always valid. |
| onnov/detect-encoding | Last release 2021 | Kept. It tells Cyrillic code pages apart (Windows-1251, KOI8-R), which `mb_detect_encoding()` cannot. Works on PHP 8.5 without deprecations. |
| umpirsky/country-list | Last release 2020 | Replaced by `symfony/intl` `Countries` (Step 5). Same 249 codes in every locale; some names follow newer CLDR (Turkey is now Türkiye). |
| defuse/php-encryption | Last release 2023, stable, no known issues | Keep for now. Moving to `sodium` would mean re-encrypting stored data, which is a feature change, not an upgrade. |

### PHP extensions

Required by the platform: `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `gd`, `iconv`, `intl`, `json`, `mbstring`, `pdo_mysql`, `SimpleXML`, `zip`, `zlib`. Installed in our image: `amqp`, `apcu`, `bcmath`, `imagick`, `opcache`, `pcntl`, `redis`, `sockets`.

| Extension | PHP 8.4 | PHP 8.5 | PHP 8.6 |
| --- | --- | --- | --- |
| Core and bundled (gd, intl, zip, exif, pdo_mysql, bcmath, pcntl, sockets and so on) | Yes | Yes | Yes |
| opcache | Yes | Built into PHP from 8.5 | Built in |
| amqp, apcu, imagick, redis (PECL) | Yes | Yes | **Not yet** |

On 8.6, the missing PECL extensions are why 8.6 stays allowed-to-fail in CI. The source is [docker-php-extension-installer](https://github.com/mlocati/docker-php-extension-installer).

### JavaScript

| Package | Where | Installed | Latest | Notes |
| --- | --- | --- | --- | --- |
| @symfony/webpack-encore | admin UI, TinyMCE bundle | ^4.2 / ^4.5 | 7.2.1 | Three majors. Needs Node 26 and webpack 5. |
| tinymce | TinyMCE bundle | ^6.8 | 8.11.1 | TinyMCE 6 no longer gets updates. TinyMCE 7 and 8 are GPLv2-or-later, which is compatible with Catlyn's GPLv3, but need `license_key: 'gpl'` in the config. |
| ace-builds | admin UI | ^1.14 | 1.45.2 | Minor update |
| chart.js | admin UI | ^4.2 | 4.6.2 | Minor update |
| leaflet | admin UI | ^1.9.3 | 1.9.4 | Patch update |
| leaflet-draw | admin UI | ^1.0.4 | 1.0.4 | Unmaintained since 2022. Keep it unless an audit finding forces a change. Replacement: Leaflet-Geoman (MIT edition). |
| file-loader, webpack-notifier | admin UI, TinyMCE bundle | 6.2, 1.15 | 6.2, 1.17 | file-loader is obsolete in webpack 5 (asset modules). Remove it with the Encore upgrade. |
| ExtJS | admin UI (vendored) | as is | n/a | Stays as is, as you asked |
| react, react-dom | workspace bundle | ^18.3 | 19.3.1 | New major |
| react-router-dom | workspace bundle | ^6.27 | 7.18.7 | New major |
| vite, @vitejs/plugin-react | workspace bundle | ^5.4, ^4.3 | 8.4.1, 6.3.1 | New majors |
| typescript | workspace bundle | ^5.6 | 7.0.2 | New major |
| @tanstack/react-query, react-table | workspace bundle | ^5.59, ^8.20 | 5.108, 9.3 | react-table 9 is a new major |

Only the workspace bundle has a lockfile. The admin UI and TinyMCE bundle builds need lockfiles before `npm audit` can give reliable results.

## 3. Security note: `composer audit` misses upstream advisories

`composer audit` reports no advisories, but that result is misleading. Our packages are named `catlyn/*`, so the advisories published against `pimcore/pimcore` ≤ 11.5.14.1 don't match them. The README lists these as known issues.

Proposal:
1. In Step 1, add a CI check that compares against the upstream advisory list for `pimcore/pimcore` and `pimcore/admin-ui-classic-bundle`.
2. Track each open advisory in `KNOWN_ISSUES.md`.
3. Fix them in a separate security track, not mixed into upgrade commits (per your rule). We shouldn't make a written LTS promise to customers while those advisories are open.

## 4. Steps

Each step lands as a series of small commits on its own branch (`upgrade/step-N-…`). Every commit builds and passes tests.

| Step | What | Risk | Main risk | Rollback |
| --- | --- | --- | --- | --- |
| **1. Safety net** | Get the existing suite green on PHP 8.3 / MariaDB 10.11. Add smoke and integration tests for: install, class definitions, DataObject save/load (localized fields, bricks, field collections, classification store, relations), assets and thumbnails, versions, workflows, listings, REST endpoints, admin login and main screens. Add the GitHub Actions matrix: PHP 8.4 / 8.5 / 8.6 (allowed to fail) × MySQL 8.4 / 9.7 × MariaDB 11.4 / 11.8 / 12.3. Add PHPStan with a baseline, Rector (dry run in CI), `composer audit` and the upstream advisory check. | Low | The matrix fails on PHP 8.4+ straight away, because `composer.json` caps PHP at 8.3. | No production code changes. Revert the branch. |
| **2. PHP 8.5** | Widen the PHP constraint to `~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0`. Run Rector PHP sets up to 8.5: dry run, review, apply in small commits. Fix the 758 implicit nullables, the 6 optional-before-required parameters, dynamic properties and any runtime 8.4/8.5 deprecations found by tests. Drop PHP 8.1–8.3. Update the Docker image to 8.5. | Medium | Rector changes signatures that third-party bundles override, so their method signatures no longer match. | Revert by commit. The Docker image keeps its `8.3` tag until this step is merged. |
| **3. Symfony 7.4** | On 6.4: drive the deprecation log to zero. Then move to 7.4: Symfony, scheb 2FA 8, monolog-bundle 4. Remove `symfony/templating` and `ContainerAware*`. Move docblock annotations to attributes and remove `doctrine/annotations`. Replace `$request->get()` with explicit `query` / `request` / `attributes` reads (939 calls). Recheck the security config, services, routes and Twig extensions in every first-party bundle. | **High** | The `$request->get()` rewrite: reading the wrong parameter bag silently breaks admin actions. Admin UI tests from Step 1 must cover these. | Each sub-step is its own commit. The 6.4 → 7.4 constraint bump is a single commit and can be reverted. |
| **4. Doctrine and databases** | DBAL 4, doctrine-bundle 3, migrations-bundle 4, persistence 4. Fix `PARAM_*` constants, schema manager calls, `quote()` usage and the removed types. Review the raw SQL for MySQL 9.7 / MariaDB 12.3 (reserved words, `GROUP BY` strictness, SQL modes, collations). Move `install.sql` and the bundle install SQL to `utf8mb4`. Add a migration that converts existing tables to the target charset and collation, table by table so it can resume, with a dry-run option. Docker uses `caching_sha2_password`. Benchmark listing and save on 100k objects before and after, and report any regression above 10%. | **High** | The collation migration on large customer databases: long locks and mismatched joins. | Code: revert the commits. Data: the conversion migration has a `down()` back to the previous collation, and the upgrade guide says to take a backup first. Expected downtime is documented per table size. |
| **5. Other PHP packages** | One package or tightly coupled group per commit: Carbon 3, Guzzle 8, PhpSpreadsheet 5, endroid/qr-code 6.1, browser.php 2, PHPUnit 13, PHPStan 2, plus the replacements for the unmaintained packages listed above. Each commit message has one line on the breaking changes handled. | Medium | Carbon 3 `diffIn*` return types in date fields and reports | Revert the single commit |
| **6. Frontend** | Node 26 in the build image. Webpack Encore 4 → 7 and remove file-loader. TinyMCE 6 → 8. Minor updates for ace, chart.js and leaflet. Workspace bundle: React 19, Router 7, Vite 8, TypeScript 7, react-table 9. Add lockfiles everywhere. Fix high and critical `npm audit` findings. ExtJS core stays as is. | Medium | TinyMCE 8 plugin and API changes in the WYSIWYG editable | Built assets are committed per bundle. Revert the commit. |
| **7. Release** | Docker images for PHP 8.5-fpm with MySQL 9.7 / MariaDB 12.3 options. Update `docker-compose.yaml`, install docs and the system requirements page. Write `UPGRADE.md` for existing Pimcore 11 / Catlyn 1.0 users (steps, config changes, database migration, rollback). Finalize `platform-support.md`. | Low | Missing steps in `UPGRADE.md` | Docs only |
| **8. Product workspace** | The workspace (`/pim`) gets its own login, user management with roles and permissions, becomes the default entry point, and gets a collapsible left toolbar. Details in section 14. | Medium | The login and permission screens are security surfaces: a mistake lets a user see or grant more than allowed. | Feature commits on their own branch, never mixed with upgrade commits. Each part can be reverted alone. |

## 5. Reuse from OpenDXP

OpenDXP (open-dxp/opendxp and open-dxp/admin-bundle, GPL-3.0-or-later, latest release v1.5.8 on 2026-12-02) already runs on PHP 8.3–8.5 and Symfony 7.4. Its code is based on Pimcore 11.5.12; ours is on 11.5.14.1. I found no Pimcore 12, Studio or POCL code in either repository, but I didn't compare file contents line by line against Pimcore 12.

| Their work | Where | How we use it |
| --- | --- | --- |
| Removing `symfony/templating` and the `TwigDefaultDelegatingEngine` / base `Controller` | opendxp `fe2cf45` (17 files) | Port it. This is a real refactor. |
| Controllers moved to attributes, `AnnotatedRouteControllerLoader` replaced by `AttributeRouteControllerLoader` | opendxp `bf7b0a8`, admin-bundle#3 | Port it |
| Dropping Symfony 6.x/7.x deprecations | opendxp#4 (`23b1177`, `306bb53`, `d528dd3`), opendxp#42, admin-bundle#30 | Use as a checklist. Port where our code matches. |
| `AbstractAreabrick` no longer implements `ContainerAwareInterface` | opendxp#4 | Port it |
| Twig extensions moved to `#[AsTwigFunction]` | opendxp `66714c5` (14 files) | Port it in Step 3 |
| `doctrine/annotations` removed | opendxp#200 | Port it |
| `eraseCredentials` deprecation | opendxp `2c4fb54` | Port it |
| PHP 8.5 fixes (`SplObjectStorage::contains()` and others) | opendxp `53bd266`, `e7c5c89`, `5a628f4` | Port it in Step 2 |
| DBAL 4 preparation: `Db\Helper` deprecations, DAO query refactors, `getNativeConnection` | opendxp `4c36b51`, `c354ea7`, `588ad47`, `90a5a8b` | Port it at the start of Step 4 |
| Explicit nullable types and the Rector sweep | opendxp `96fe365`, opendxp#47 | **Don't cherry-pick.** Rerunning Rector on our tree is cleaner, because the code bases have drifted apart. |
| CI matrix, PHPStan level 6 with baseline, `rector.dist.php` | [workflows-collection-public](https://github.com/open-dxp/workflows-collection-public), opendxp `phpstan.neon`, `rector.dist.php` | Use as the starting point for Step 1 |

**What OpenDXP has not done:**
- **DBAL 4.** Their [issue #44](https://github.com/open-dxp/opendxp/issues/44) is planned for their 2.0. They stay on DBAL 3 with doctrine-bundle 2.x, so Step 4 is our own work.
- **New dependency majors.** They still use Guzzle 7, scheb 2FA 7, endroid 5 and PhpSpreadsheet 3.

**Ported code keeps its copyright.** It keeps OpenDXP's copyright line in the file header, and `NOTICE.md` gets a section listing each ported commit. Their `OpenDxp` names are changed to `Catlyn` while porting.

### A bug found during the review (not part of the upgrade)

OpenDXP's migration guide points out that Pimcore hashes passwords with a hardcoded string, `pimcore`. Our rename changed that string to `catlyn` in `packages/catlyn/lib/Tool/Authentication.php:216`. New Catlyn installs work, but **users migrated from an existing Pimcore 11 database can't log in**. OpenDXP solved this with a config option (`security.password.salt`), which we would set to `pimcore` for migrated installs. I propose fixing it as its own commit before Step 1, because the upgrade guide depends on it. I haven't checked other places where the rename might have changed a value stored in the database, such as serialized class names; that check is part of Step 1.

## 6. Decisions (approved 2026-12-06)

1. **PHP minimum:** 8.4. Production target is 8.5. 8.6 runs in CI, allowed to fail.
2. **LTS promise:** states the end date for each database.
3. **Upstream security advisories:** fixed in a separate security track. Changed on 2026-12-10: 1.x is published as LTS until 31 December 2030 without waiting for these fixes; they ship as 1.x patch releases.
4. **Doctrine:** DBAL 4 with doctrine-bundle 3 and migrations-bundle 4, in Step 4.
5. **Tests:** stay on Codeception.
6. **Editors:** keep both Quill and TinyMCE for now.
7. **Password salt:** fixed before Step 1. It's now the `catlyn.security.password.salt` option. The default is `catlyn`; databases migrated from Pimcore must set it to `pimcore`. `UPGRADE.md` must say so.
8. **Workspace bundle frontend:** upgraded in Step 6.

## 7. Step 1 results (2026-12-06)

| Item | Result |
| --- | --- |
| Existing tests | Green on PHP 8.3 / MariaDB 10.11: 607 core tests (2 skipped upstream) and 4 application tests. Fixing them needed the upstream CI test config ported over, PHPUnit 12 API updates and two fixes for rename side effects. |
| New tests | Admin HTTP suite (19 tests: login, main screens and trees, search, folder create actions with and without CSRF). Workflow tests (4). |
| Already covered upstream | Class definitions, DataObject save/load (localized fields, bricks, field collections, classification store, relations), assets and thumbnails, versions, listings, permissions. The schema install runs at the start of every DB suite. |
| Not covered yet | REST endpoints: Datahub is not installed, and the workspace API is still changing. Add workspace API smoke tests once it settles. |
| CI | `.github/workflows/ci.yaml`. Required: PHP 8.3 × MariaDB 10.11. Allowed to fail until Step 2: PHP 8.4 / 8.5 / 8.6 × MySQL 8.4 / 9.7 and MariaDB 11.4 / 11.8 / 12.3. Each cell runs a fresh `catlyn-install`, then the core, admin and application suites. |
| Static analysis | PHPStan level 6 with a baseline of 329 findings, excluding docblock-only `missingType.iterableValue`. Rector limited to PHP 8.4/8.5 deprecation rules: 291 files to change in Step 2 (290 explicit nullable, 1 CSV escape argument). |
| Audits | `composer audit` passes but cannot see upstream advisories. The new upstream check finds 13 that affect our base; all are listed in `KNOWN_ISSUES.md`. |
| Deprecations | 67 unique deprecation messages in the test run on Symfony 6.4: 45 annotation routes, 12 deprecated services, 6 `symfony/templating`, 4 others. This is the baseline Step 3 brings to zero. Runtime paths without tests may add more. |

Step 2 must also switch the PHP 8.4 and 8.5 cells in CI from allowed-to-fail to required.

## 8. Step 2 results (2026-12-06)

| Item | Result |
| --- | --- |
| PHP range | `~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0` in every package. The Docker image defaults to PHP 8.5; set `CATLYN_PHP_VERSION=8.4` to run on 8.4. |
| Code changes | Rector made nullable parameter types explicit (296 files). `PDO::MYSQL_ATTR_*` became `Pdo\Mysql::ATTR_*`. The GD adapter no longer calls `imagedestroy()`. |
| Tests | Clean checkout, PHP 8.4 and 8.5: 607 core, 19 admin and 4 application tests pass. |
| CI | Required: PHP 8.4 and 8.5 × MySQL 8.4 / 9.7 and MariaDB 11.4 / 11.8 / 12.3. PHP 8.6 is allowed to fail. The PHP 8.3 cell was removed. |
| Deprecations | 0 PHP 8.5 deprecations from our code at compile time. The test run has 68 unique messages: the 67 Symfony 6.4 ones from Step 1, plus `symfony/var-exporter`'s `LazyGhostTrait` on PHP 8.5, which goes away with Symfony 7.4. |
| Left for review | 45 classes use `__sleep` / `__wakeup` (soft-deprecated in 8.5). Stored serialized data depends on them, so each one gets reviewed by hand rather than rewritten by a tool. |
| Audit | `composer audit` now reports the abandoned `doctrine/annotations` instead of failing on it (see `KNOWN_ISSUES.md`). |

## 9. Step 3 results (2026-12-06)

| Item | Result |
| --- | --- |
| Versions | Symfony 7.4.24 (all components capped below 8.0), scheb/2fa 8.9, monolog-bundle 4.1, Carbon 3.15. Carbon moved here from Step 5, because Carbon 2 does not allow Symfony 7's translation component. |
| Removed | `doctrine/annotations` (461 route docblocks are now attributes, route table checked unchanged), `symfony/templating`, `ContainerAwareInterface` use. |
| `Request::get()` | 939 calls now use `Catlyn\Http\RequestParams::get()`, which does the same lookup (attributes, query, body). This removes the deprecation without changing any admin action. Moving controllers to the explicit bag is follow-up work, done controller by controller as admin tests grow. |
| Tests | PHP 8.4 and 8.5: 607 core, 19 admin and 4 application tests pass. PHPStan level 6 has no new findings, and the Rector dry run is clean. |
| Deprecations | 0 in the dev and prod container logs. The test run has 6 unique messages: DBAL `getQueryPart` (Step 4), Twig `enableSandbox()`/`disableSandbox()` (security track, see `KNOWN_ISSUES.md`) and 3 Catlyn 11.x deprecations that tests trigger on purpose to cover the old APIs. |

### Behaviour kept on purpose

- **HTML parsing.** On PHP 8.4+, Symfony 7.4's DomCrawler uses PHP's native HTML parser, which writes content back differently (`&nbsp;` becomes a raw character, an empty `<head>` is added, boolean attributes get `=""`). `Catlyn\Tool\DomCrawler` keeps the 6.4 parsing so WYSIWYG content, emails and pages don't change. Symfony 8 removes the old parser option, so this needs a decision before Symfony 8.
- **Console.** The `--prefix` option on the Doctrine migration commands still works. Symfony 7.4 registers commands through `addCommand()` and would have skipped our old `add()` override.
- **Timestamps.** Carbon 3's `createFromTimestamp()` defaults to UTC. Our callers pass the PHP default timezone, as Carbon 2 did.

### Notes for UPGRADE.md (Step 7)

- Areabricks no longer get `setContainer()`. Inject services through the constructor.
- `Catlyn\Controller\Controller` no longer renders through `symfony/templating`; it is a plain `AbstractController`.
- `Catlyn\Templating\TwigDefaultDelegatingEngine` no longer has `setDelegate()` / `isDelegate()`.
- Route config: `type: annotation` → `type: attribute`, and `@Route` docblocks → `#[Route]` attributes. `Catlyn\Routing\Loader\AnnotatedRouteControllerLoader` is now `AttributeRouteControllerLoader`.
- Flysystem storages in the bundle defaults use `local: { directory: ... }`. Project overrides in the old `adapter:` / `options:` format still work but are deprecated.
- Framework defaults now set explicitly: `handle_all_throwables: true`, `validation.email_validation_mode: html5` (the old `loose` mode no longer exists), UUID version 7, `property_info.with_constructor_extractor: false`.
- The Date editable's deprecated `outputFormat` (strftime) is translated to `isoFormat()`. Remove it in favour of `outputIsoFormat`.
- `CollectionServiceLocator` iterates as `id => service`, like Symfony's `ServiceLocator`.

## 10. Step 4 results (2026-12-06)

| Item | Result |
| --- | --- |
| Versions | DBAL 4.6.0, doctrine-bundle 3.4.2, migrations-bundle 4.0.1, ORM 3.8.0, persistence 4.2.1. |
| Listings | DBAL 4 removed `QueryBuilder::getQueryPart()`. The listing DAOs now build their queries with `Catlyn\Db\QueryBuilder`, which records the select, from, group by and having parts that the total count and the tree filters read. |
| Quoting | `quote()` only takes strings in DBAL 4: 87 call sites now cast, and `Db\Helper::quote()` / `AbstractListing::quote()` convert values the way DBAL 3 did. The deprecated `quoteIdentifier()` is replaced in 152 places: plain names use `quoteSingleIdentifier()`, and the rest use `Db\Helper::quoteIdentifier()`, which still splits `table.column`. |
| Migrations table | DBAL 4 no longer creates new tables as utf8mb3, so `migration_versions` with a 1024-character primary key no longer fits InnoDB's limit, and a fresh install failed on MySQL. The version column is now 255 characters. Existing tables are shortened by `doctrine:migrations:sync-metadata-storage`; tested on a database created under DBAL 3. |
| Workspace bundle | The removed `Connection::PARAM_*_ARRAY` constants are replaced with `ArrayParameterType`. Its 101 PHPUnit tests pass on DBAL 4 against the demo data. One test (`ListingFilterTest::testLocalizedTextUsesTheRequestedLanguage`) fails on DBAL 3 and DBAL 4 alike, because the demo data has no product with an empty name. |
| Tests | PHP 8.4 and 8.5: 607 core, 19 admin and 4 application tests pass, on MariaDB 10.11 locally and on MySQL 9.7 with `caching_sha2_password`. The prep commit was also tested on DBAL 3. PHPStan is clean. A fresh `catlyn-install` works on MySQL 9.7. |
| Deprecations | Doctrine deprecations go to the log rather than the test output, so they were counted in `var/log/test-debug.log`: 0 from DBAL after this step. The test run has 5 unique messages: Twig `enableSandbox()`/`disableSandbox()` (security track) and the 3 Catlyn deprecations tested on purpose. |
| SQL review | No table or column uses a word that MySQL 9.7 newly reserved (checked against `INFORMATION_SCHEMA.KEYWORDS`). Class field columns are always quoted. Strict SQL modes are covered below. |
| Docker | `docker-compose.yaml` uses MariaDB 12.3. The healthcheck uses the image's `healthcheck.sh` (the image has no `mysql` client), and `MARIADB_AUTO_UPGRADE` upgrades existing 10.11 volumes (tested on a copy). |

### Benchmark: 100,000 objects, MySQL 9.7, PHP 8.5

Each case ran 15 times in each of 4 rounds, with DBAL 3 and DBAL 4 alternating. The table gives the median of the round medians, and the fastest single run.

| Case | DBAL 3 median | DBAL 4 median | Change | DBAL 3 fastest | DBAL 4 fastest | Change |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| Listing page, 50 rows at offset 40,000, filtered and sorted | 132.3 ms | 123.0 ms | −7.1% | 98.8 ms | 104.9 ms | +6.2% |
| Listing total count | 38.2 ms | 34.8 ms | −8.9% | 33.1 ms | 32.8 ms | −0.9% |
| Listing id list (≈67,000 ids) | 63.5 ms | 48.8 ms | −23.1% | 50.6 ms | 45.2 ms | −10.7% |
| Object listing by path, with count | 124.9 ms | 90.4 ms | −27.7% | 81.6 ms | 76.3 ms | −6.5% |
| 500 loads by path, no cache | 223.0 ms | 156.3 ms | −29.9% | 159.8 ms | 139.3 ms | −12.8% |
| 200 saves | 751.9 ms | 716.0 ms | −4.8% | 611.0 ms | 594.2 ms | −2.7% |

No case is more than 10% slower. Run-to-run noise on a laptop was up to 50%, so the gains are not significant either: read the result as "no regression".

### utf8mb4 for paths and keys (decided 2026-12-06: hash column)

The last utf8mb3 columns are now utf8mb4: `path`, `key`/`filename` and `cpath` on the element, property, workspace, tag and search tables, the SEO `uri` column and `lock_keys`. Element keys and paths can hold emoji and other 4-byte characters.

| Item | Result |
| --- | --- |
| Uniqueness | The unique `(path, key)` index does not fit in utf8mb4 (4080 of 3072 bytes). `fullpath_hash` is a stored, invisible `binary(32)` column, the SHA-256 of path and key, with a unique index. It rejects the same duplicates as before, including keys that differ only by trailing spaces, as `utf8_bin` did. `SELECT *` does not return it, and `getValidTableColumns()` skips generated columns so they are never written. |
| Indexes | `path` gets its own full index (3060 bytes). `parentId` becomes `(parentId, key)` (`(parentId, filename)` for assets), so listing children by key needs no sort. `type_path_classId` uses `path(700)`, the SEO `uri` index uses `uri(768)`. |
| Migration | `Version20261206180000` checks the live schema and only runs the parts that are missing, one `ALTER` per table. It can be run again after a failure, and `--dry-run -vv` prints the SQL. `down()` restores the old schema, and stops if any converted column holds 4-byte characters. Tested on MySQL 8.4 and 9.7 and MariaDB 11.4 and 12.3: the migrated schema is identical to a fresh install, `down()` gives back the old schema exactly, and a second run does nothing. |
| Duration | 100,000 objects plus 100,000 assets: 1.6 s on MySQL 9.7, 0.9 s on MariaDB 12.3 (laptop, Docker). Each `ALTER` copies its table and blocks writes to it while it runs. Time it on a copy of the production database first. |
| Query speed | 200 runs of each query on 100,000 objects, old and new schema on the same data, median of 3 rounds on MySQL 9.7: lookup by path and key −3%, subtree count `path LIKE '/a/%'` ±0%, children sorted by key −58%, children with the admin's case-insensitive sort −25%, type + path + class −4%. Asset lookup by path and filename reads +17%, within the run-to-run noise (an index lookup of one row). |
| Tests | PHP 8.4 and 8.5: 607 core, 19 admin and 4 application tests pass on MariaDB 10.11 and MySQL 9.7. PHPStan is clean. |

### Not done in this step

- **Strict SQL modes.** Connections still run with an empty `sql_mode`. With MySQL's defaults, three bugs show up (see `KNOWN_ISSUES.md`). They get fixed in their own commits before strict mode is turned on.

### Notes for UPGRADE.md (Step 7)

- DBAL 4: `Connection::quote()` takes a string, `expr()->literal()` takes a string, and join conditions must be strings (cast `CompositeExpression`).
- `Connection::PARAM_INT_ARRAY` / `PARAM_STR_ARRAY` → `ArrayParameterType::INTEGER` / `STRING`.
- `Connection::quoteIdentifier()` is deprecated: use `quoteSingleIdentifier()`, or `Catlyn\Db\Helper::quoteIdentifier()` for `table.column`.
- Custom listing DAOs that call `getQueryPart()` must build their query with `Catlyn\Db\QueryBuilder` and use its getters.
- `AbstractListing::quote()` takes `int|ParameterType|null` as its type.
- doctrine-bundle 3: a connection can no longer set `url` together with `host`, `port`, `user`, `password` or `dbname`.
- MySQL 8.4 / 9.x newly reserve `MANUAL`, `PARALLEL`, `QUALIFY` and `TABLESAMPLE`. Project SQL in listing conditions must quote columns with those names.
- Docker: an existing MariaDB 10.11 volume upgrades itself on the first start of 12.3. Take a backup first.
- Back up the database, then run the migrations. Check the utf8mb4 conversion first with `bin/console doctrine:migrations:execute --up 'Catlyn\Bundle\CoreBundle\Migrations\Version20261206180000' --dry-run -vv`. It needs MySQL 8.0.23+ or MariaDB 10.3+.
- Indexes renamed on `assets`, `documents` and `objects`: the unique `fullpath` is now `fullpath_hash`, and lookups use the new `path` index. Project SQL with index hints on `fullpath` must change.
- Project SQL that casts to `CHARACTER SET utf8` or uses `utf8_*` collations turns emoji into `?`. Use `utf8mb4` and `utf8mb4_general_ci`.
- Project tables that still use utf8mb3 are not converted.

## 11. Step 5 results (2026-12-07)

| Package | Result |
| --- | --- |
| Carbon 3 | Done before this step (`cfa2aef`), 3.15.2. |
| Guzzle 8 | 8.6.2, psr7 3.6, promises 3.2. Our request options already have the types Guzzle 8 validates. `http-interop/http-factory-guzzle` is dropped: nothing used it, and `guzzlehttp/psr7` has its own factory. GET, POST and `Tool::getHttpData()` tested by hand. |
| PhpSpreadsheet 5 | 5.12.0. No removed API is used. Integers longer than 15 digits now export to xlsx as text, which keeps them exact. The workspace bundle now declares the dependency it already used. |
| endroid/qr-code 6.1 | 6.1.3. The builder takes its options in the constructor. Composer resolves for PHP 8.4.1 (`config.platform.php`), so the lock does not pick 6.2, which needs PHP 8.5. |
| browser.php 2 | 2.0.0. The class is `cbschuld\Browser`. |
| forceutf8 | Replaced by `Catlyn\Tool\Text::toUtf8()`. On 200,000 random byte strings it gives the same result as ForceUTF8 wherever ForceUTF8 returned valid UTF-8 (6,478 strings where ForceUTF8 left invalid bytes in place), and its result is always valid UTF-8. |
| country-list | Replaced by `symfony/intl` `Countries`. Same 249 codes in every locale, and all 628 locales of the old package work. Some names follow newer CLDR data (Turkey is now Türkiye). A regional locale that does not exist (`de_XX`) now falls back to its language instead of English. |
| PHPUnit 13 | 13.5.1. No test changes: Codeception 5.3 supports it, and the workspace bundle's PHPUnit tests pass as they are. Data providers in Codeception tests still need the `@dataProvider` docblock; Codeception 5.3 does not read the attribute. |
| PHPStan 2 | 2.4.0, already in the root lock before this step. The packages' dev requirements, which are never installed in this repository, now match the root lock (PHPStan 2, PHPUnit 13, Codeception 5.3). `codeception/phpunit-wrapper` and the `phpstan/phpdoc-parser >=2.0` conflict are gone. |
| Kept | `onnov/detect-encoding` (see the table in section 2), `defuse/php-encryption`, and the `sabre/*` packages capped by sabre/dav 4.7. |
| Tests | PHP 8.4 and 8.5: 618 core (11 new), 19 admin and 4 application tests pass on MariaDB 10.11, and PHPStan is clean. The workspace bundle CI job (install, demo data, 65 unit and 36 integration tests) passes on PHP 8.5 with MySQL 8.4 (and on the utf8mb4 branch with MySQL 8.4 and MariaDB 12.3). |
| Deprecations | The same 5 unique messages as after Step 4: Twig `enableSandbox()`/`disableSandbox()` (security track) and the 3 Catlyn deprecations tested on purpose. `phpoffice/wmf`, which PhpSpreadsheet 5 pulls in, still calls `imagedestroy()`; it only runs when a WMF image is rendered, which our tests do not do. |

### Notes for UPGRADE.md (Step 7)

- `ForceUTF8\Encoding` is no longer installed. Use `Catlyn\Tool\Text::toUtf8()`, which takes a string.
- `umpirsky/country-list` is no longer installed. `LocaleService::getDisplayRegions()` returns the same codes; use `Symfony\Component\Intl\Countries` for direct lookups.
- Guzzle 8 validates request option types, and `http-interop/http-factory-guzzle` is no longer installed: use `GuzzleHttp\Psr7\HttpFactory`.
- PhpSpreadsheet 5 and endroid/qr-code 6: project code that uses them directly must follow their upgrade guides (`Builder::create()` is gone in qr-code 6).
- Browser detection: `cbschuld\Browser` instead of the global `Browser` class.

## 12. Step 6 results (2026-12-07)

This covers the admin UI and TinyMCE bundles. The workspace bundle's frontend (React 19, Router 7, Vite 8, TypeScript 7, react-table 9) is done by its maintainers on their own branch.

| Item | Result |
| --- | --- |
| Node | `.nvmrc` pins Node 26, used by CI and the build command in `docs/platform-support.md`. Our PHP image has no Node: assets are built with the `node:26` image. `node_modules/` is now ignored. |
| Webpack Encore 7 | 7.2.1 with webpack 5.113 and webpack-cli 7. Encore 7 is an ES module and `getWebpackConfig()` returns a promise, so the configs are now `webpack.config.mjs`. file-loader is gone: `copyFiles()` has its own loader. Copied CSS is no longer minified (the copies are now byte for byte the package files). |
| Lockfiles | Both bundles have a `package-lock.json`. The Encore commit kept the library versions that were in the committed build, so the library updates are separate commits. |
| ace | 1.36.2 → 1.45.2: new modes and extensions. |
| Leaflet, leaflet-draw | Already the latest (1.9.4, 1.0.4). |
| chart.js | Removed: no entry imported it. |
| TinyMCE | 6.8.4 → 8.11.1. 7 and 8 are GPL v2 or later (or Tiny's commercial terms), selected with `license_key: 'gpl'`, now the bundle's default. Without a key, TinyMCE 8 opens the editor read-only. New defaults from 7: iframes are sandboxed (except hosts in `sandbox_iframes_exclusions`, which include the common video sites), editors get a focus outline, and table row heights are set on `tr`. The 65 language packs are still the TinyMCE 6 ones: strings added since then show in English. |
| npm audit | 0 findings in both bundles. The 4 moderate ones came from webpack-notifier (desktop build notifications, dev only), which is removed. |
| Reproducible builds | Two builds give identical files, in any directory. Encore's `copyFiles()` entry left an unused chunk whose name depended on the build directory; it is no longer split out. |
| CI | New `Assets` job per bundle: `npm ci`, `npm audit --audit-level=high`, then a production build that must match the committed `public/build`. |
| Browser check | Headless Chromium against the admin UI on PHP 8.5 and MariaDB 12.3: login, admin load, Leaflet with the draw control, ace with a mode, TinyMCE 8 with all bundle plugins, and the bundle's `editor.js` through Catlyn's wysiwyg events. No console errors and no failed asset requests. |
| Tests | PHP 8.5: 618 core, 19 admin and 4 application tests pass, and PHPStan is clean (the PHP side is unchanged apart from the TinyMCE default). |

### Notes for UPGRADE.md (Step 7)

- TinyMCE bundle: TinyMCE 8. A project that overrides the editor config keeps `license_key: 'gpl'` unless it sets its own key. Custom TinyMCE plugins written for 6 must follow Tiny's 7 and 8 migration guides. Content with iframes is sandboxed when edited; add hosts to `sandbox_iframes_exclusions`, or set `sandbox_iframes: false`, to keep the old behaviour.
- Projects that build these bundles' assets themselves need Node 22.18+, 24.11+ or 26, and must rename a custom `webpack.config.js` to `.mjs` (Encore 7 is an ES module).

## 13. Step 7 results (2026-12-07)

The upgrade ships as Catlyn 1.0.0 (the previous release was 1.0.0-beta.1).

| Item | Result |
| --- | --- |
| Docker image | Debian 13 instead of 12, PHP 8.5 by default and 8.4 with `CATLYN_PHP_VERSION`. The full suite passes in it. It cannot be built for PHP 8.6 yet: the released `amqp`, `apcu`, `imagick` and `redis` do not compile against 8.6. |
| Databases | MariaDB 12.3 by default. `docker-compose.mysql.yaml` switches `db` and `test-db` to MySQL 9.7, with their own volumes. A fresh install works on both. |
| Test profile | `test-php` could not write `var/` on a fresh checkout, so the documented test commands failed. Its `var/` and `public/var/` are now a tmpfs owned by `CATLYN_UID`. |
| Docker test commands | `test-php` also sent messages to RabbitMQ, which the test profile never starts, so the core suite failed through Docker since the initial import. It now uses the default transports. The documented commands pass on MySQL 9.7 and MariaDB 12.3: core 618 tests (2 skipped), application 4. |
| Docs | `UPGRADE.md` (steps, the utf8mb4 migration, rollback, changes for project code). On docs.catlyn.io: System Requirements now lists PHP 8.4/8.5 and the MySQL and MariaDB LTS versions and no longer links to Pimcore's images, skeleton and demo; the Docker page covers the MySQL option; a new page links to `UPGRADE.md`. The pages are in `docs-site/overlay/` and copied to Next and the 1.0 snapshot. The README's services table no longer says MariaDB 10.11. |
| Platform support | `docs/platform-support.md` records why PHP 8.6 is still allowed to fail, and that CI's 8.6 jobs pass because their extension packages already work on 8.6. |

### Before tagging 1.0.0

- CI on `main` is green, including the docs build.
- `KNOWN_ISSUES.md` is current: the upstream security advisories, the workflow `options` bug, the Twig sandbox deprecation and the empty `sql_mode` are still open.

## 14. Step 8: product workspace (requested 2026-12-06)

These are features, not upgrade work, so they get their own branch and commits. The workspace bundle is built in its own session, which owns `packages/pim-workspace-bundle`. Step 6 also moves the workspace to React 19 and Vite 8. Do that move first, or agree the order with that session, so the new screens are not written twice.

Today the workspace has no login of its own: `/pim` shares the admin firewall context and sends users to the admin login. It has no user management, `/` does not lead to it, and the left toolbar cannot be collapsed.

### 8.1 Dedicated login

- A workspace login page at `/pim/login`, in the workspace design, with logout and "forgot password".
- Its own firewall and session context, so signing in to the workspace does not sign in to the admin, and the other way round. The user store stays the same: one Catlyn user account works in both, with the same password.
- The same protections as the admin login: CSRF token, login throttling, two-factor authentication for users who have it set up, the same password rules, and the user checker for inactive users.
- Users without the workspace permission get a clear "no access" page, not an error.

### 8.2 User management with roles and permissions

- Screens for users and roles: list, search, create, edit, deactivate, delete, reset password, assign roles.
- The same permission model as the admin, copied rather than reinvented: system permissions (including the workspace ones), element workspaces per folder (view, save, publish and so on), allowed classes, languages and perspectives. It reads and writes the same `users`, `users_permission_definitions` and `users_workspaces_*` data through the existing `Catlyn\Model\User` and `Role` APIs, so changes show in both UIs and no data is migrated.
- Only users with the admin "users" permission can open these screens, as in the admin. Nobody can give a permission they do not have themselves, make themselves an admin, or edit an admin account unless they are an admin.
- Every change is written to the audit log with who, when and what.

### 8.3 Workspace as the default

- After login, users land in the workspace. `/` redirects to `/pim`.
- The admin stays at `/admin` for users who need it. Users without workspace access are sent to the admin.
- A setting switches the default back to the admin, for installs that want the old behaviour.

### 8.4 Collapsible left toolbar

- A button collapses the left toolbar to icons only, with tooltips, and expands it again.
- The state is kept per user across reloads.
- On narrow screens the toolbar starts collapsed.
- It works with the keyboard and has the right `aria-expanded` state.

### Tests and done criteria

- Integration tests for login (success, wrong password, throttling, 2FA, inactive user) and for permission changes. Users who may not change permissions must get 403s, and attempts to grant more than the editor has must fail.
- The workspace PHPUnit suite and PHPStan for the bundle run in CI (the "Workspace bundle" job).
- Screenshots of the login, user, role and collapsed toolbar screens in the pull request.
