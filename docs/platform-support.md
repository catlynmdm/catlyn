# Platform support

Target versions for the Catlyn platform upgrade. Every date below was checked against the official release pages on 2026-12-06. The sources are listed at the end.

## Target matrix

| Component | Production target | Also supported | CI only |
| --- | --- | --- | --- |
| PHP | 8.5 | 8.4 (minimum) | 8.6, allowed to fail |
| Symfony | 7.4 LTS | n/a | n/a |
| MySQL | 9.7 LTS | 8.4 LTS | n/a |
| MariaDB | 12.3 LTS | 11.8 LTS, 11.4 LTS | n/a |
| Doctrine DBAL | 4.x (4.6 at time of writing) | n/a | n/a |
| Node.js (asset builds) | 26 LTS | n/a | n/a |

## Lifecycle dates

### PHP

| Version | Released | Active support ends | Security support ends |
| --- | --- | --- | --- |
| 8.4 | 2024-11-21 | **2026-12-31** | 2028-12-31 |
| 8.5 | 2025-11-20 | 2027-12-31 | 2029-12-31 |
| 8.6 | 2026-11-19 | 2028-12-31 | 2030-12-31 |

PHP 8.4 leaves active support at the end of this month and gets only security fixes after that. We keep it as the minimum because many hosting providers are still on it.

PHP 8.6 stays allowed-to-fail in CI until the PECL extensions we need have releases for it. As of 2026-12-07, the released `amqp`, `apcu`, `imagick` and `redis` do not compile against PHP 8.6, which removed the `XtOffsetOf` macro they use, so our Docker image cannot be built for 8.6. The CI jobs on 8.6 do pass: they install PHP and these extensions from Ondřej Surý's packages, which already have builds that work on 8.6.

### Symfony

| Version | Released | Bug fixes end | Security fixes end |
| --- | --- | --- | --- |
| 7.4 LTS | 2025-11 | 2028-11 | **2029-11** |
| 8.2 (latest minor) | 2026-11 | about 2027-07 | about 2027-07 |
| 8.4 LTS (planned) | 2027-11 | 2030-11 | 2031-11 |

Symfony 8.x minors are supported for about 8 months each, so we stay on 7.4 LTS. The code must stay free of deprecations so that moving to 8.4 LTS later is only a version bump. Symfony 7.4 needs PHP 8.2 or later.

### Databases

| Version | Released | End of support |
| --- | --- | --- |
| MySQL 8.4 LTS | 2024-04 | Premier 2029-04, extended 2032-04 |
| MySQL 9.7 LTS | 2026-04-21 | Premier 2031-04, extended 2034-04 |
| MariaDB 11.4 LTS | 2024-05-29 | 2029-05-29 |
| MariaDB 11.8 LTS | 2025-06-04 | 2028-06-04 |
| MariaDB 12.3 LTS | 2026-05-28 | 2029-06-12 |

Some database changes affect us:

- **MySQL authentication.** MySQL 9.0 removed the `mysql_native_password` server plugin. Installs and the Docker setup must use `caching_sha2_password`.
- **MariaDB default collation.** MariaDB 11.5 made `utf8mb4_uca1400_ai_ci` the default collation for `utf8mb4`, and 11.6 made `utf8mb4` the server default. Tables created before and after the upgrade can end up with different collations, and joining them then fails. A conversion migration is planned (see `docs/upgrade-plan.md`).
- **MariaDB lifecycle.** 12.3 LTS gets community support until 2029-06. That is shorter than Symfony 7.4's security window, which ends 2029-11. The next MariaDB LTS (13.3) has no release date yet.

### Node.js

Node.js 26 is the Active LTS line since 2026-10-28. It moves to maintenance on 2027-10-20 and reaches end of life on 2029-04-30. Node is only needed to build admin assets, not at runtime.

The admin UI and TinyMCE bundles commit their built files (`public/build`). After changing their JavaScript or dependencies, rebuild in the bundle's folder and commit the result:

```bash
docker run --rm --user "$(id -u):$(id -g)" -v "$PWD":/app -w /app node:26 sh -c 'npm ci && npx encore production'
```

The version comes from `.nvmrc`. CI builds both bundles again and fails if the result differs from the committed files.

## LTS and the stack

Catlyn 1.x is supported until 31 December 2030 (see [SECURITY.md](../SECURITY.md)). Some parts of today's stack reach their end earlier:

| Stack | Supported until |
| --- | --- |
| PHP 8.5 + Symfony 7.4 + MySQL 9.7 | 2029-11 (Symfony 7.4 security end) |
| PHP 8.5 + Symfony 7.4 + MariaDB 12.3 | 2029-06 (MariaDB 12.3 end) |
| PHP 8.4 (minimum) | Security fixes only until 2028-12 |

Before each of these dates, a 1.x release moves to a supported version of that part, for example the next Symfony LTS and a newer MariaDB and PHP. Those moves are announced in the release notes with any steps projects need.

## Sources

- PHP: https://www.php.net/supported-versions.php
- Symfony: https://symfony.com/releases and https://symfony.com/releases/7.4.json
- MySQL: https://dev.mysql.com/doc/refman/9.7/en/mysql-releases.html, https://dev.mysql.com/doc/relnotes/mysql/9.0/en/news-9-0-0.html, Oracle Lifetime Support Policy (https://www.oracle.com/us/support/library/lsp-tech-chart-069290.pdf)
- MariaDB: https://mariadb.org/about/#maintenance-policy and https://mariadb.com/docs/release-notes/community-server/old-releases/11.5/11.5.0
- Node.js: https://github.com/nodejs/Release
- Doctrine: https://packagist.org/packages/doctrine/dbal and https://github.com/doctrine/dbal/blob/4.6.x/UPGRADE.md
- PHP extension availability: https://github.com/mlocati/docker-php-extension-installer (`data/supported-extensions`)
