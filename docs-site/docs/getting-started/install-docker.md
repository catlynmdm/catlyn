---
title: Install with Docker
sidebar_position: 2
---

# Install with Docker

The repository ships a Docker Compose stack with everything Catlyn needs. You don't need PHP, Composer or a database on your machine.

1. **Get the code.**

   ```bash
   git clone https://github.com/catlynmdm/catlyn.git my-project
   cd my-project
   ```

2. **On Linux, run the containers as yourself**, so files created in the project stay yours:

   ```bash
   export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
   ```

3. **Start the stack and install.**

   ```bash
   docker compose up -d --build                         # build the images and start
   docker compose exec php composer install             # PHP dependencies
   docker compose exec php vendor/bin/catlyn-install    # database schema and the first admin user
   docker compose exec php bin/console catlyn:bundle:install CatlynWorkspaceBundle
   ```

   The installer asks for the admin user's name and password.

4. **Open it.**

   | | URL |
   | --- | --- |
   | Workspace | <http://localhost:8090/app> |
   | Admin UI | <http://localhost:8090/admin> |
   | Website | <http://localhost:8090> |

Next: [First steps](./first-steps.mdx).

## The services

| Service | What it runs |
| --- | --- |
| `nginx` | Web server on `127.0.0.1:8090` |
| `php` | PHP-FPM 8.5 on Debian 13. Set `CATLYN_PHP_VERSION=8.4` to build for PHP 8.4. |
| `supervisord` | Queue workers and the maintenance job |
| `db` | MariaDB 12.3 |
| `redis` | Cache |
| `rabbitmq` | Message queue |

Handy commands:

```bash
docker compose exec php bin/console              # list every console command
docker compose logs -f php supervisord           # follow the logs
```

## MySQL instead of MariaDB

`docker-compose.mysql.yaml` switches the database to MySQL 9.7:

```bash
docker compose -f docker-compose.yaml -f docker-compose.mysql.yaml up -d
```

MySQL gets its own volume, because it can't open a MariaDB data directory. To move data across, dump it from MariaDB and import it into MySQL.

## Running the tests

The `test` profile runs the test suites against a separate database:

```bash
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn          # core suites
docker compose --profile test run --rm test-php vendor/bin/codecept run   # application tests
```

The workspace has its own PHPUnit, Vitest and Playwright suites; see [Extending the workspace](../extending.md#tests).
