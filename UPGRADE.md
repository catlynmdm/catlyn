# Upgrading Catlyn

This guide takes a project from Catlyn 1.0.0-beta.1 to 1.0.0. Catlyn 1.0.0 moves the platform to PHP 8.5, Symfony 7.4 LTS, Doctrine DBAL 4 and current database versions. Most of the work is on the server and in the database; project code only needs changes where it uses the APIs listed under [Changes for project code](#changes-for-project-code). Projects still on Pimcore 11 follow [Migrate from Pimcore 11](https://docs.catlyn.io/docs/getting-started/migrate-from-pimcore) instead: it converts the code (`vendor/bin/catlyn-migrate-project` and a Rector set), the database (`bin/console catlyn:migrate:from-pimcore`) and the stored versions and recycle bin.

## Requirements

| | Before | Now |
| --- | --- | --- |
| PHP | 8.1 to 8.3 | 8.4 or 8.5 (8.5 recommended) |
| Symfony | 6.4 | 7.4 LTS |
| MySQL | 8.0 or later | 8.4 LTS or 9.7 LTS |
| MariaDB | 10.3 or later | 11.4 LTS, 11.8 LTS or 12.3 LTS |
| Node.js | not specified | 26, only to rebuild admin assets |

The full list, including PHP extensions and server tools, is on the [Requirements](docs-site/docs/getting-started/requirements.md) page. [docs/platform-support.md](docs/platform-support.md) has the support dates behind these choices.

## Steps

1. **Back up the database and the asset storage.** The database migration in step 6 rewrites the element tables. You need the backup if it fails part way or if you roll back.

2. **Upgrade the database server, if needed.** On MySQL, database users must use `caching_sha2_password` (the default): MySQL 9 removed `mysql_native_password`. With Docker, an existing MariaDB 10.11 volume upgrades itself on the first start of MariaDB 12.3 (`MARIADB_AUTO_UPGRADE=1` in `docker-compose.yaml`).

3. **Move to PHP 8.4 or 8.5.** The Docker image is now based on Debian 13 and defaults to PHP 8.5: rebuild it with `docker compose build`.

4. **Update the code and dependencies.** Require `catlyn/catlyn` `^1.0` (and the same for the Catlyn bundles you use) and run `composer update`. Then work through [Changes for project code](#changes-for-project-code) for anything your project uses.

5. **Clear the cache** with `bin/console cache:clear`.

6. **Run the migrations.** First see what the utf8mb4 conversion will do:

   ```bash
   bin/console doctrine:migrations:execute --up 'Catlyn\Bundle\CoreBundle\Migrations\Version20261206180000' --dry-run -vv
   bin/console doctrine:migrations:migrate
   ```

   The conversion alters one table at a time and blocks writes to that table while it runs. On a laptop it took 1.6 s for 100,000 objects and 100,000 assets on MySQL 9.7, and 0.9 s on MariaDB 12.3. Time it on a copy of your production database first. It needs MySQL 8.0.23 or later, or MariaDB 10.3 or later, and it can be run again if it stops part way.

   If `doctrine:migrations:migrate` complains about the metadata storage, run `bin/console doctrine:migrations:sync-metadata-storage` first. It shortens the version column of `migration_versions` to 255 characters, which DBAL 4 needs.

7. **Check the system** with `bin/console catlyn:system:requirements:check`, then log in to the admin UI and open a few objects, assets and documents.

## Rolling back

- **Code:** deploy 1.0.0-beta.1 again with its `composer.lock`, on PHP 8.3 or earlier if you were on it before.
- **Database:** `bin/console doctrine:migrations:execute --down 'Catlyn\Bundle\CoreBundle\Migrations\Version20261206180000'` restores the previous schema. It refuses to run once any key, filename or path holds a character that utf8mb3 cannot store (such as an emoji): rename those elements first, or restore the backup.
- **Database server:** MariaDB and MySQL do not support downgrading a data directory. Going back to an older server version means restoring the backup.

## Changes for project code

### PHP 8.4 and 8.5

- Nullable parameter types are explicit everywhere (`?Foo $foo = null`). Classes that extend Catlyn classes and override these methods need the same signatures.
- `PDO::MYSQL_ATTR_*` constants are now `Pdo\Mysql::ATTR_*`.

### Symfony 7.4

- Areabricks no longer get `setContainer()`. Inject services through the constructor.
- `Catlyn\Controller\Controller` no longer renders through `symfony/templating`; it is a plain `AbstractController`.
- `Catlyn\Templating\TwigDefaultDelegatingEngine` no longer has `setDelegate()` / `isDelegate()`.
- Route config: `type: annotation` → `type: attribute`, and `@Route` docblocks → `#[Route]` attributes. `Catlyn\Routing\Loader\AnnotatedRouteControllerLoader` is now `AttributeRouteControllerLoader`.
- Flysystem storages in the bundle defaults use `local: { directory: ... }`. Project overrides in the old `adapter:` / `options:` format still work but are deprecated.
- Framework defaults now set explicitly: `handle_all_throwables: true`, `validation.email_validation_mode: html5` (the old `loose` mode no longer exists), UUID version 7, `property_info.with_constructor_extractor: false`.
- The Date editable's deprecated `outputFormat` (strftime) is translated to `isoFormat()`. Remove it in favour of `outputIsoFormat`.
- `CollectionServiceLocator` iterates as `id => service`, like Symfony's `ServiceLocator`.
- `scheb/2fa-bundle` 8 and `symfony/monolog-bundle` 4: project configuration for them must follow their upgrade notes.

### Doctrine DBAL 4

- `Connection::quote()` takes a string, `expr()->literal()` takes a string, and join conditions must be strings (cast `CompositeExpression`).
- `Connection::PARAM_INT_ARRAY` / `PARAM_STR_ARRAY` → `ArrayParameterType::INTEGER` / `STRING`.
- `Connection::quoteIdentifier()` is deprecated: use `quoteSingleIdentifier()`, or `Catlyn\Db\Helper::quoteIdentifier()` for `table.column`.
- Custom listing DAOs that call `getQueryPart()` must build their query with `Catlyn\Db\QueryBuilder` and use its getters.
- `AbstractListing::quote()` takes `int|ParameterType|null` as its type.
- doctrine-bundle 3: a connection can no longer set `url` together with `host`, `port`, `user`, `password` or `dbname`.
- DBAL 4 maps `enum` columns itself. Remove `enum: string` from `mapping_types` in `config/local/database.yaml` (the installer used to write it): it makes Doctrine's schema comparison fail. Also update `server_version` there after upgrading the database server.

### Database

- Keys, filenames and paths of elements are now `utf8mb4` and can hold emoji.
- On `assets`, `documents` and `objects`, the unique index `fullpath` is replaced by `fullpath_hash` on a generated, invisible column, and lookups use the new `path` index. Project SQL with index hints on `fullpath` must change. Never write to `fullpath_hash`.
- Project SQL that casts to `CHARACTER SET utf8` or uses `utf8_*` collations turns emoji into `?`. Use `utf8mb4` and `utf8mb4_general_ci`.
- Project tables that still use utf8mb3 are not converted.
- MySQL 8.4 and 9.x newly reserve `MANUAL`, `PARALLEL`, `QUALIFY` and `TABLESAMPLE`. Project SQL in listing conditions must quote columns with those names.

### Other PHP packages

- Guzzle 8 validates the types of request options. `http-interop/http-factory-guzzle` is no longer installed: use `GuzzleHttp\Psr7\HttpFactory`.
- PhpSpreadsheet 5 and endroid/qr-code 6: code that uses them directly must follow their upgrade guides (`Builder::create()` is gone in qr-code 6).
- Browser detection uses `cbschuld\Browser` instead of the global `Browser` class.
- `ForceUTF8\Encoding` is no longer installed. Use `Catlyn\Tool\Text::toUtf8()`, which takes a string.
- `umpirsky/country-list` is no longer installed. `LocaleService::getDisplayRegions()` returns the same country codes, with some names from newer CLDR data (Turkey is now Türkiye). Use `Symfony\Component\Intl\Countries` for direct lookups.

### Admin assets and TinyMCE

- The TinyMCE bundle uses TinyMCE 8 and sets `license_key: 'gpl'`; without a key TinyMCE 8 opens the editor read-only. Projects with a commercial TinyMCE license can set their own key. Custom TinyMCE plugins written for 6 must follow Tiny's 7 and 8 migration guides.
- TinyMCE now sandboxes iframes in edited content, except for common video hosts. Add hosts to `sandbox_iframes_exclusions`, or set `sandbox_iframes: false`, to keep the old behaviour.
- The built admin and TinyMCE assets are part of the release. Projects that build them themselves need Node.js 22.18+, 24.11+ or 26, and Encore 7 configs must be ES modules (`webpack.config.mjs`).

### Classic admin access

- Opening the classic admin at `/admin` now needs the permission `catlyn_classic_admin_access` (*Classic admin (/admin)*), unless the user is an admin. Others get a 403 page that links to the product workspace.
- The workspace migration gives this permission to every user and role that exists when it runs, so nobody loses access by upgrading. Users and roles created later don't get it: tick it under *Settings → Users / Roles* for anyone who needs the classic admin.

### Product workspace

- The workspace bundle is now `catlyn/workspace-bundle` (`CatlynWorkspaceBundle`); see its README, section *Upgrading from vezo/pim-workspace-bundle*. The migration keeps your data and renames the tables and permissions.
- It has its own login page and session at `{base}/login`, with the same users and roles as the admin. Signing into one no longer signs you into the other.
- The URL is now set by the parameter `catlyn_workspace.base_path`, which defaults to `/`. The old `route_prefix` parameter (default `/pim`) is gone. Installs with the CMS should set it, for example to `/app`; set it to `/pim` to keep old bookmarks working. The API follows at `{base}/api/v1`.
- In `config/packages/security.yaml`, the firewall line stays `catlyn_workspace: '%catlyn_workspace.firewall_settings%'`, after the admin firewall.
- Password reset mails from the workspace need the main domain set in the system settings.
- Classes without a saved grid layout get a new default: a completeness column first, and the workflow status instead of *Published* when a workflow supports the class. Save a layout under *Settings → Classes* to keep the old columns.
- Ctrl+K now searches assets and documents too. Turn that off with `catlyn_workspace.global_search.assets` / `.documents`.
- Custom filter widgets keep working; they show as a button in the new filter row. Give them an `Inline` component to edit right in the row.
- The detail page has a new header (status badges, configurable `detail.header` badges and meta fields) and its own section icons. The demo Product class gains an *Associations* panel (related products, up-sell, accessories); on an existing demo install run `bin/console catlyn:deployment:classes-rebuild -f`, then `catlyn:workspace:demo --products=0` to link them.

## 1.0.x

### Strict SQL mode

Database connections no longer run `SET sql_mode = ''`. They now use the server's `sql_mode`, which is strict by default on MySQL 8.4/9.7 (including `ONLY_FULL_GROUP_BY`) and MariaDB 11.4/11.8/12.3. Values that MySQL used to truncate or convert silently, such as `''` in an integer column, a `NULL` in a `NOT NULL` column or a too long string, now fail with an error. Queries that select columns which are not in their `GROUP BY` fail on MySQL.

- Run `bin/console doctrine:migrations:migrate`. Migration `Version20261211090000` widens the `ownername` column of the `object_relations_*`, `object_metadata_*` and `object_url_slugs` tables from 70 to 255 characters. Relations of localized fields inside object bricks need more than 70 characters; MySQL used to cut them off.
- Check custom SQL in your project (listings with `setGroupBy()`, custom reports, raw queries) for `ONLY_FULL_GROUP_BY` and for writes of `''` or `false` into numeric or date columns. Bind booleans as integers.
- `Catlyn\Db\Helper::upsert()` and `Catlyn\Db\Helper::quote()` now write booleans as `0`/`1`.
- `Consent::getDataForQueryResource()` now returns `int` instead of `bool`. Classes that extend the `Consent` field definition and override it need the same return type.
- To keep the old behaviour while you fix your code, set the mode on your own connection, for example in `config/packages/doctrine.yaml`:

  ```yaml
  doctrine:
      dbal:
          connections:
              default:
                  options:
                      !php/const Pdo\Mysql::ATTR_INIT_COMMAND: "SET sql_mode = ''"
  ```

  This is a stopgap: Catlyn is tested with strict mode only.

### Workflow transitions without `options`

A workflow transition no longer needs an `options` block. Without one, it gets the defaults (`objectLayout: false`, `changePublishedState: no_change`, `unsavedChangesBehaviour: warn`) and the transition name as its label.

### Twig in emails and Text layouts

- Email subjects and bodies and the class-definition *Text* layout are now rendered in their own sandboxed Twig environment (`Catlyn\Twig\Sandbox\SandboxRenderer`). The main Twig environment is no longer switched into sandbox mode, and `TwigDefaultDelegatingEngine::getTwigEnvironment(true)` throws.
- These templates only see their own variables (no `app` and no other globals) and only Twig's core features plus what `catlyn.templating_engine.twig.sandbox_security_policy` allows. `catlyn_*` functions are no longer allowed automatically: list the ones you use under `functions`. Tests (`is defined`, `is empty`, ...) are listed under `tests`.
- Object methods are denied, except non-static getters (`get*`, `is*`, `has*`) of data objects, field collections, object bricks, localized fields and the `DataObject\Data\*` values, and a few read-only getters of assets and thumbnails (path, file name, size, dimensions, `getThumbnail()`). Allow more with `methods` (and public properties with `properties`), keyed by class name.

### Emails

- Lost-password, invitation and workspace password-reset mails, workflow notification mails sent from a template file, and application-logger mails are sent as they are, without Twig rendering. The links in password mails always use the main domain from the system settings, never the request's host, port or base path.
- Stylesheet `<link>` tags are only inlined when they point to a `.css` file inside the web root (a relative path, or a URL on the installation's own host). Stylesheets on other hosts are no longer downloaded; the `<link>` stays in the email as it is.

### Permissions

- Custom reports: opening a report, its data, chart, drill-down options and CSV export need the report to be shared with the user (or one of the user's roles), unless the user is an admin or has `reports_config`. A CSV export can only be downloaded by the user who created it.
- Word and XLIFF export skip elements the user cannot view. XLIFF import needs `save` (and `publish` for published elements) on every imported element.
- WebDAV refuses requests without a logged-in user. MOVE checks `rename` (same folder), `settings` on the asset and `create` on the target folder (other folder), and `publish`/`delete` when it overwrites. Deleting a folder needs `delete` on everything inside it.

### Stored PHP data and class definitions

- `Catlyn\Tool\Serialize::unserialize()` no longer restores objects unless you pass the classes you expect as second argument (`allowed_classes`). Without it, objects come back as `__PHP_Incomplete_Class`.
- Element data that legitimately holds objects (versions, recycle bin, editing sessions, `tmp_store`, block and hotspot fields, document editables) is read with `Serialize::unserializeTrusted()`. It restores classes in `Catlyn\Model` and `Catlyn\ValueObject`, their subclasses (model overrides), and the Carbon and PHP date classes. If a custom data type or editable stores objects of other classes, list them, or their namespace with a trailing backslash, under `catlyn.security.trusted_serialized_classes`:

  ```yaml
  catlyn:
      security:
          trusted_serialized_classes:
              - App\Model\Value\Price
              - 'App\Model\Value\'
  ```

- Class definitions, field collections and object bricks are rejected on save and import if a field name is not a plain identifier (`[a-zA-Z_][a-zA-Z0-9_]*`), if the class name or id has extra characters, or if a parent class, interface or trait is not a plain class name. Titles and descriptions can no longer close the comments in generated classes.
- A `date` property set from the admin is stored as a date, not as the submitted string.

## Known issues

[KNOWN_ISSUES.md](KNOWN_ISSUES.md) lists what is not fixed yet, including the upstream security advisories.
