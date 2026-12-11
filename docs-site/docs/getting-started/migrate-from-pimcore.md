---
title: Migrate from Pimcore 11
description: "Move a Pimcore 11.5 project to Catlyn: swap the packages, convert the code with catlyn-migrate-project and Rector, and convert the database with catlyn:migrate:from-pimcore."
sidebar_position: 6
---

# Migrate from Pimcore 11

Catlyn is a fork of Pimcore 11.5. It kept the database tables and the data model, but renamed nearly everything that said "Pimcore": `Pimcore\` became `Catlyn\`, `pimcore/pimcore` became `catlyn/catlyn`, `pimcore:` config became `catlyn:`, and so on. The migration renames these in your code, your configuration and your database. It does not rebuild anything else.

There are three tools:

- `vendor/bin/catlyn-migrate-project` converts `composer.json`, `.env`, Docker files, `config/`, `templates/`, `translations/`, `public/` and `var/classes` and `var/config`.
- A Rector set converts the PHP code in `src/` (and `tests/`).
- `bin/console catlyn:migrate:from-pimcore` converts the database, the stored versions and the recycle bin.

Every step below was run in this order on a stock Pimcore 11.5.14.1 project made with the Pimcore skeleton's `docker-compose.yaml`, against Catlyn 1.0.4. The project had:

- MariaDB 10.11 and six bundles installed
- two classes with these fields: links, blocks, geopoints, relations, localized fields, dates, quantity values, colours, tables, multiselects, hotspot images, a field collection and an object brick
- assets and objects with versions, and items in the recycle bin
- a document, a website setting, a note, a thumbnail and a static route
- zero dates (`0000-00-00 00:00:00`), which Pimcore's empty `sql_mode` let in

Catlyn ran on MariaDB 12.3 with MySQL's strict default `sql_mode` (`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`), stricter than MariaDB's own default. Steps or cases that were **not** tested are marked **Unverified**.

## Before you start

- [ ] **Pimcore 11.5.** Check with `docker compose exec php composer show pimcore/pimcore`. It must show `versions : * v11.5.x`. Only 11.5.14.1 was tested. Older 11.x versions: update to 11.5 first. Pimcore 10 databases are refused.
- [ ] **A Catlyn release that has the migration tools.** The tools ship in `catlyn/catlyn` 1.0.4 or later. Check the [releases](https://github.com/catlynmdm/catlyn/releases).
- [ ] **PHP 8.4 or 8.5, and MySQL 8.4 / 9.7 or MariaDB 11.4 to 12.3.** See the [requirements](./requirements.md). Pimcore's Docker images have PHP 8.3 and its skeleton uses MariaDB 10.11, so both images change below. **Unverified:** MySQL. Only MariaDB 10.11 to 12.3 was tested.
- [ ] **No commercial Pimcore bundles you cannot do without.** Catlyn does not include the Datahub, Data Importer, Portal Engine, Web2Print, Translations Provider Interface, Customer Data Framework or other Pimcore bundles outside `pimcore/pimcore`. The tools find their tables, settings, config and classes, report them, and leave them alone. They will not work with Catlyn. Check `config/bundles.php` and `composer.json` now. **Unverified:** a database that really has these bundles installed; only their detection was tested, on a test schema.
- [ ] **A backup of the database and of the whole project** (step 1). Nothing is converted in place without one.
- [ ] **Time without editors.** The site and admin are down from step 3 until step 12.
- [ ] **Version storage on the local disk.** The versions and recycle bin are converted wherever Flysystem stores them. **Unverified:** S3, Azure or other remote storage.

The commands use `docker compose exec php ...` as in the Pimcore skeleton. Without Docker, run the same commands without `docker compose exec php` (**unverified** without Docker).

## 1. Prepare and back up Pimcore

Run any pending Pimcore migrations, so the database is on the last Pimcore version:

```bash
docker compose exec php bin/console doctrine:migrations:migrate -n
docker compose exec php bin/console doctrine:migrations:status
```

Expected: `New` is `0` and `Current` is `Pimcore\Bundle\CoreBundle\Migrations\Version20251217000100`.

Stop the workers and let the queues run empty, so no Pimcore messages wait in RabbitMQ:

```bash
docker compose stop supervisord
```

Back up the database. The skeleton's `db` service has the root password in `MYSQL_ROOT_PASSWORD` and the database `pimcore`. Change `pimcore` at the end if yours is named differently:

```bash
docker compose exec -T db sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers pimcore' > pimcore-backup.sql
tail -1 pimcore-backup.sql
```

Expected: the last line is `-- Dump completed on <date>`.

Back up the whole project, including `vendor/`, so you can go back without reinstalling. Writing the archive outside the project keeps it out of the archive itself:

```bash
tar czf ../pimcore-project-backup.tgz --exclude=./var/cache --exclude=./var/tmp --exclude=./var/log .
```

If the project is in Git, also commit everything and work on a new branch:

```bash
git add -A && git commit -m "Before the Catlyn migration"
git switch -c catlyn
```

## 2. Stop Pimcore

```bash
docker compose down
```

This keeps the volumes, so the Pimcore database stays as it is. The next step gives Catlyn a new database volume, and the old one is your way back.

## 3. Change the Docker images

Edit `docker-compose.yaml`. These are the changes made to the Pimcore skeleton's file:

```diff
     db:
-        image: mariadb:10.11
+        image: mariadb:12.3
         working_dir: /application
-        command: [ mysqld, --character-set-server=utf8mb4, --collation-server=utf8mb4_general_ci, --innodb-file-per-table=1 ]
+        command: [ mariadbd, --character-set-server=utf8mb4, --collation-server=utf8mb4_general_ci, --innodb-file-per-table=1 ]
         volumes:
-            - pimcore-database:/var/lib/mysql
+            - catlyn-database:/var/lib/mysql
 ...
         healthcheck:
-            test: [ "CMD-SHELL", "mysql -h db -u$$MYSQL_USER -p$$MYSQL_PASSWORD $$MYSQL_DATABASE -e 'SHOW TABLES;'" ]
+            test: [ "CMD", "healthcheck.sh", "--connect", "--innodb_initialized" ]
 ...
     php:
-        image: pimcore/pimcore:php8.3-latest
+        image: catlynmdm/php:8.5
 ...
     supervisord:
-        image: pimcore/pimcore:php8.3-supervisord-latest
+        image: catlynmdm/php:8.5-supervisord
 ...
 volumes:
     pimcore-database:
+    catlyn-database:
```

The MariaDB 12.3 image has no `mysql` command, so the old health check would never pass. The `-debug-` variant of Pimcore's PHP image has no Catlyn counterpart. Use `catlynmdm/php:8.5` for it too. Leave the database name, user and password alone: the next steps use them.

## 4. Load the backup into the new database

```bash
docker compose up -d --wait db
docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" pimcore' < pimcore-backup.sql
docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" pimcore -e "SELECT VERSION(); SELECT COUNT(*) FROM migration_versions;"'
```

Expected: the version starts with `12.3` and the count is the `Executed` number from step 1. The test project had 114.

`--wait` matters: without it the import starts before the database accepts connections and fails with `Can't connect to local server through socket`.

Then tell Doctrine the new server version. The Pimcore installer wrote it to `config/local/database.yaml`. Change the `server_version` value to the version shown above, for example `server_version: 12.3.4-MariaDB`. If you don't have that file, change `server_version` where your Doctrine connection is configured.

## 5. Swap the Composer packages

```bash
docker compose up -d --wait php
docker compose exec php php -v
docker compose exec php composer remove --no-update pimcore/pimcore pimcore/platform-version pimcore/admin-ui-classic-bundle pimcore/quill-bundle
docker compose exec php composer require --no-update catlyn/catlyn:^1.0.4 catlyn/admin-ui-classic-bundle:^1.0 catlyn/quill-bundle:^1.0 symfony/amqp-messenger:^7.4 symfony/dotenv:^7.4 symfony/runtime:^7.4
docker compose exec php composer update --no-scripts -W --no-interaction
```

Expected: `php -v` shows PHP 8.5, and the update ends with `Generating optimized autoload files` and `No security vulnerability advisories found.` Add any other `symfony/*` packages your `composer.json` requires to the `require` line with `^7.4`.

`--no-scripts` is needed: `composer.json` still calls `Pimcore\Composer` scripts, which no longer exist. The next step renames them.

If `composer update` reports a conflict, it is usually a package that only supports Symfony 6 or requires `pimcore/pimcore`. Remove it with `composer remove --no-update <package>` and run the update again.

In the test, `composer.json` required only the packages above plus `codeception/codeception` and `codeception/module-symfony` for development, and those updated without changes.

## 6. Convert the project files

Look first, then convert:

```bash
docker compose exec php vendor/bin/catlyn-migrate-project --dry-run
docker compose exec php vendor/bin/catlyn-migrate-project --dry-run --diff
docker compose exec php vendor/bin/catlyn-migrate-project
```

`--dry-run` lists each file: `M` changed, `R` renamed, `A` added, `!` needs a look. It ends with the totals, the points to check by hand, and what it left alone. In the test project:

```text
 M  .docker/messenger.yaml (5)
 M  .docker/nginx.conf (8)
 M  .docker/supervisord.conf (6)
 M  .env (1)
 M  bin/console (3)
 M  composer.json (6)
 M  config/bundles.php (6)
 ...
 MR config/pimcore/constants.example.php -> config/catlyn/constants.example.php (2)
 ...
 M  var/classes/DataObject/Product.php (58)
 ...
 A  config/packages/catlyn_legacy_passwords.yaml (1)

Would change: 35 files to change, 1 renamed, 313 names replaced.

Check these by hand:
 - config/packages/messenger.yaml: config/packages/messenger.yaml is read-only here (a read-only Docker mount?) and was not changed. Convert the file it comes from, or this one by hand.

Left unchanged, not part of Catlyn (commercial or third-party Pimcore bundles):
 - pimcore_newsletter  [config/config.yaml]
```

`--diff` shows each changed line. The tool renames class names, config roots, service ids, Twig functions and namespaces, environment variables (`PIMCORE_*` → `CATLYN_*`), messenger transports, routes, commands, JavaScript namespaces and `/bundles/pimcore...` paths. It keeps web addresses, Docker image names, database names, users, passwords and connection URLs (`mysql://`, `redis://`, `amqp://`...) as they are. Your database is still called `pimcore`, and RabbitMQ queues keep their names.

It also makes Symfony 7 fixes in `config/`: it removes `enable_authenticator_manager`, changes routes with `type: annotation` to `type: attribute`, and removes `host: ~` and similar keys that sit next to a Doctrine `url`.

The added file `config/packages/catlyn_legacy_passwords.yaml` sets the password salt to `pimcore`. Pimcore hashed passwords with that salt, Catlyn uses `catlyn` by default. **Keep this file**, or no user created in Pimcore can log in.

Run the dry run again afterwards. Expected: `Would change: 0 files to change, 0 renamed, 0 names replaced.` Settings of unsupported bundles may still be listed as left unchanged.

If a file is mounted read-only into the container (the skeleton mounts `.docker/messenger.yaml` over `config/packages/messenger.yaml`), the tool converts the file it comes from and reports the mounted one as read-only instead of changing it. If any file cannot be written, it stops before changing anything.

## 7. Convert the PHP code with Rector

```bash
docker compose exec php composer require --dev rector/rector:^2.0 --no-scripts
docker compose exec php vendor/bin/rector process src --config vendor/catlyn/catlyn/rector/pimcore-to-catlyn.php --dry-run
docker compose exec php vendor/bin/rector process src --config vendor/catlyn/catlyn/rector/pimcore-to-catlyn.php
docker compose exec php vendor/bin/rector process tests --config vendor/catlyn/catlyn/rector/pimcore-to-catlyn.php
docker compose exec php composer dump-autoload
```

Expected: `[OK] 5 files have been changed by Rector` for the skeleton's `src/` and `[OK] 3 files have been changed by Rector` for its `tests/`. Your numbers will differ. The `composer require` took several minutes in the test.

The set renames `use` statements (keeping your aliases), class names in code, attributes and docblocks, the methods, properties and constants whose names contained "Pimcore" (`getPimcoreUser()` → `getCatlynUser()`), constants like `PIMCORE_PROJECT_ROOT`, and Pimcore names in strings (service ids, Twig paths, command names). Names of bundles that Catlyn does not include stay as they are. Run it on any other directory with PHP code, such as your own bundles. You can remove Rector afterwards with `composer remove --dev rector/rector`.

**Unverified:** the converted `tests/` were not run.

## 8. Convert the database

Look first:

```bash
docker compose exec php bin/console catlyn:migrate:from-pimcore --dry-run
```

Expected, in the test project:

```text
 Database: pimcore on db
 Pimcore core migrations: 112
 Catlyn core migrations: 0
 State: Pimcore 11.5
 Pimcore bundles without a Catlyn equivalent: none found

Would change
------------
  zero dates                      4
  migration_versions              113
  settings_store                  6
  users_permission_definitions    6
  messenger_messages              22
  data                            24
    application_logs              1
    notifications                 1
    object_query_PROD             2
    object_store_PROD             2
    tmp_store                     1
    versions                      17
  cache_items                     2
  versions files (17 scanned)     17
  recycle bin files (2 scanned)   2
  var/classes files               0
  var/config files                0

 [OK] Dry run finished: nothing was changed.
```

The command refuses databases that are not Pimcore 11, and Pimcore 10 databases (`objects.o_id`), and says why. It lists the unsupported bundles it finds and does not touch their tables, settings or migrations. `--show-sql` (or `-v`) lists every statement and file.

Then convert:

```bash
docker compose exec php bin/console catlyn:migrate:from-pimcore
```

Expected: the same table under `Changed`, then `[OK] Converted.` The database changes run in one transaction. If one fails, the command prints `The database conversion failed and was rolled back: ...` and changes nothing in the database.

What it changes:

- zero dates (`0000-00-00`, or a zero month or day): they become `NULL`, or the smallest valid date where the column is `NOT NULL`. Pimcore ran with an empty `sql_mode`; Catlyn uses the server's, and under MySQL's default every `ALTER TABLE` on a table with a zero date fails, including the migrations in step 9
- the recorded Doctrine migrations
- bundle install flags and setting scopes in `settings_store`
- admin translation keys
- permission categories
- queued messages
- the class names in serialized and JSON data of every table, with the serialized string lengths corrected

It also converts the stored versions and the recycle bin. Then it empties `cache_items`. Table and column names are not touched: Catlyn kept them.

Catlyn restores objects from stored data (versions, recycle bin, field values) only for its own model classes and their subclasses, `Catlyn\ValueObject`, and the PHP and Carbon date classes. If the stored data holds objects of other classes, for example the value objects of your own data types, the command lists them in a warning. List yours under `catlyn.security.trusted_serialized_classes`, or they load as incomplete objects:

```yaml
catlyn:
    security:
        trusted_serialized_classes:
            - App\Model\Value\Price
            - 'App\Model\Value\'
```

The test project's data held no such classes, so no warning was shown. If it lists values under "Still mentioning Pimcore", they were left alone on purpose (for example stack traces in `versions`). Look through them if you want to.

Run the dry run once more. Expected: `State: already converted to Catlyn, checking for leftovers`, and no database rows in the table.

## 9. Run the Catlyn migrations

```bash
docker compose exec php bin/console doctrine:migrations:sync-metadata-storage
docker compose exec php bin/console doctrine:migrations:migrate -n
docker compose exec php bin/console doctrine:migrations:status
```

Expected: `Metadata storage synchronized`, then `Successfully migrated to version: Catlyn\Bundle\CoreBundle\Migrations\Version20261211090000` (or a later one), and `New` is `0`. The test project had 116 executed migrations afterwards.

Without `sync-metadata-storage`, `migrate` and `status` can stop with "The metadata storage is not up to date". Run it and try again.

## 10. Rebuild classes, cache and assets

```bash
docker compose exec php bin/console catlyn:deployment:classes-rebuild -c -f -n -v
docker compose exec php bin/console cache:clear
docker compose exec php bin/console assets:install public
docker compose exec php bin/console catlyn:bundle:list
```

Expected: the rebuild lists every class, object brick and field collection as `saved`. `-f` rebuilds all of them, so the generated classes come from Catlyn and every definition passes Catlyn's stricter name checks: field names must be plain identifiers (`[a-zA-Z_][a-zA-Z0-9_]*`), and class names, ids, parent classes, interfaces and traits plain class names. A definition that fails stops the rebuild with `Invalid name used for field definition: ...` or similar; fix the name in `var/classes/definition_*.php` (and rename the column in its tables) and run it again (**unverified**: no definition in the test failed). `cache:clear` and `assets:install` end with `[OK]`. `catlyn:bundle:list` shows the same bundles installed as `pimcore:bundle:list` did before, now named `Catlyn...Bundle`.

## 11. Start everything and check

```bash
docker compose up -d --wait
docker compose ps
docker compose logs --tail 20 supervisord
```

Expected: all services are up, and the supervisord log shows `Consuming messages from transports "catlyn_core, catlyn_maintenance, catlyn_scheduled_tasks, catlyn_image_optimize"`.

Then open `/admin` and log in with your Pimcore user and password. In the test these all worked:

- the admin opened
- objects opened, including link, block, geo, relation and localized fields
- older versions of objects, assets and documents opened
- an item was restored from the recycle bin
- saving an object made a new version
- dates, quantity values, field collections, object bricks and hotspot images loaded, also from old versions and from the recycle bin, without incomplete objects
- every version of an object opened in the admin's version preview
- the frontend page rendered
- website settings, thumbnails, static routes and notes were all still there

## 12. Clean up

When everything works, commit the project:

```bash
git add -A && git commit -m "Move to Catlyn"
```

Keep `pimcore-backup.sql`, `../pimcore-project-backup.tgz` and the `pimcore-database` volume until you no longer need a way back.

## If a step fails

| Step | Problem | What to do |
| --- | --- | --- |
| 4 | `Can't connect to local server through socket` | The database was not ready. Use `docker compose up -d --wait db` and import again. |
| 4 | The `db` service never becomes healthy | The health check still calls `mysql`. Use `healthcheck.sh` as in step 3. |
| 5 | Conflicts in `composer update` | Remove packages that need Symfony 6 or `pimcore/pimcore`, then run it again. |
| 6 | A file is reported read-only | Change the file it is mounted from, or this one by hand. |
| 7 | `Cannot redeclare ...` in Rector | The old `pimcore/*` packages are still in `vendor/`. Check step 5 ran, then run Rector again. |
| 8 | `Not converted: ... does not look like a Pimcore 11 database` | The wrong database is configured, or the import in step 4 did not run. |
| 8 | `The database conversion failed and was rolled back` | Nothing in the database was changed. Fix the reason shown, then run the command again. |
| 8, 10 | A `ClassNotFoundError` for a `Pimcore\...` class | Code or config still names it. Search with `grep -rn 'Pimcore\\' src config templates` and run steps 6 and 7 again. Both can be run any number of times. |
| 9 | "The metadata storage is not up to date" | Run `doctrine:migrations:sync-metadata-storage`. |
| 9 | `Incorrect datetime value: '0000-00-00 00:00:00'` | A zero date in a table of a bundle the command skipped. Set it to `NULL` or a valid date by hand, then run the migrations again (**unverified**). |
| 10 | `Invalid name used for field definition: ...` | See step 10. |
| 11 | Old versions or recycle bin items show empty fields | Their objects are of classes Catlyn does not restore by default. See "trusted_serialized_classes" in step 8 (**unverified** end to end; the warning is covered by tests). |
| 11 | "The presented password is invalid" | `config/packages/catlyn_legacy_passwords.yaml` is missing. Add it back (see step 6), then run `cache:clear`. |

Every step can be run again. Already converted names, rows and files are not changed twice.

## Roll back to Pimcore

This works up to any step, because the Pimcore database volume and the backup were not touched:

```bash
docker compose down
cd ..
mv my-project my-project-catlyn
mkdir my-project
tar xzf pimcore-project-backup.tgz -C my-project
cd my-project
docker compose up -d --wait
```

Replace `my-project` with your project directory. With Git, `git switch -` back to the old branch instead of the `mv` and `tar` lines. Note: `vendor/`, `var/` and `public/var/` are usually not in Git, so restore them from the archive too. The restored `docker-compose.yaml` points at the `pimcore-database` volume again, which still holds the Pimcore database.

This rollback was tested: after it, Pimcore showed its migrations at `Version20251217000100`, and the admin login worked.

Do not run `composer install` for Pimcore 11.5.14.1 from scratch to roll back. Composer 2.9 and later refuses it because of open security advisories, unless `config.audit.block-insecure` is `false`. Restore `vendor/` from the archive instead.

## Not covered

- Commercial and other Pimcore bundles outside `pimcore/pimcore`: reported, never converted.
- Pimcore 10, and Pimcore 11 before 11.5: not tested. Update to 11.5 first.
- MySQL, remote version storage (S3, Azure), production servers without Docker, and large databases: **unverified**. The test database was small, so measure the time with `--dry-run` on a copy first.
- Your own JavaScript and CSS outside `public/` and `assets/`, and code in `vendor/`, are not converted.
