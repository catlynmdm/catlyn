# Docker-Based Installation

The repository ships a Docker Compose setup with everything Catlyn needs. You don't need PHP or Composer on your machine.

### Prerequisites

* Docker with Docker Compose.
* Your user must be allowed to run docker commands (directly or via sudo).

### Follow These Steps

1. Get the code:

   ```bash
   git clone https://github.com/catlynmdm/catlyn.git my-project
   cd my-project
   ```

2. On Linux, run the containers as your own user so that files created in the project stay owned by you:

   ```bash
   export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
   ```

3. Build the images, start the stack and install:

   ```bash
   docker compose up -d --build                         # build images and start the stack
   docker compose exec php composer install             # install PHP dependencies
   docker compose exec php vendor/bin/catlyn-install    # create the database schema and an admin user
   ```

4. Open the admin UI at <http://localhost:8090/admin> and the frontend at <http://localhost:8090>.

### Services

| Service | Purpose |
| --- | --- |
| `nginx` | Web server, bound to `127.0.0.1:8090` |
| `php` | PHP-FPM 8.5 on Debian 13, built from `.docker/php/Dockerfile`. Set `CATLYN_PHP_VERSION=8.4` to build and run on PHP 8.4. |
| `supervisord` | Queue consumers and maintenance |
| `db` | MariaDB 12.3, or MySQL 9.7 (see below) |
| `redis` | Cache |
| `rabbitmq` | Message queue |

```bash
docker compose exec php bin/console                # Symfony / Catlyn console
docker compose exec php bin/console catlyn:maintenance
docker compose logs -f php supervisord
```

### Using MySQL Instead of MariaDB

`docker-compose.mysql.yaml` switches `db` and `test-db` to MySQL 9.7:

```bash
docker compose -f docker-compose.yaml -f docker-compose.mysql.yaml up -d
```

MySQL gets its own volumes, because it cannot open a MariaDB data directory. To move existing data, dump it from MariaDB and import it into MySQL.

### Running Tests

Tests use [Codeception](https://codeception.com/) and run in the Docker `test` profile, against their own database:

```bash
# core suites: Unit, Model, Cache, Service, Twig
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn

# application tests in tests/
docker compose --profile test run --rm test-php vendor/bin/codecept run
```

## Automating the Installation Process

For more information about automating the installation process, please see [Advanced Installation Topics](../02_Advanced_Installation_Topics/README.md).
