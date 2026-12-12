<p align="center">
  <picture>
    <source srcset="./branding/dist/catlyn-logo-tagline-dark-bg.svg" media="(prefers-color-scheme: dark)" />
    <img src="./branding/dist/catlyn-logo-tagline-light-bg.svg" alt="Catlyn" width="420" />
  </picture>
</p>

<h3 align="center">Open-source PIM, MDM, DAM and CMS, built on Symfony</h3>

<p align="center">
  <a href="https://github.com/catlynmdm/catlyn/releases/latest"><img src="https://img.shields.io/github/v/release/catlynmdm/catlyn?label=release&color=2ea44f" alt="Latest release" /></a>
  <a href="https://docs.catlyn.io/docs/support/"><img src="https://img.shields.io/badge/1.x-LTS-2ea44f" alt="1.x LTS" /></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/license-GPLv3-2ea44f" alt="GPLv3" /></a>
  <img src="https://img.shields.io/badge/PHP-8.5%20%7C%208.4-777BB4?logo=php&logoColor=white" alt="PHP 8.5 and 8.4" />
  <img src="https://img.shields.io/badge/Symfony-7.4%20LTS-000000?logo=symfony" alt="Symfony 7.4 LTS" />
  <img src="https://img.shields.io/badge/MySQL-9.7%20%7C%208.4-4479A1?logo=mysql&logoColor=white" alt="MySQL 9.7 and 8.4" />
  <img src="https://img.shields.io/badge/MariaDB-12.3%20%7C%2011.8%20%7C%2011.4-003545?logo=mariadb&logoColor=white" alt="MariaDB 12.3, 11.8 and 11.4" />
  <img src="https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white" alt="Docker" />
</p>

<p align="center">
  <a href="https://demo.catlyn.io/app"><b>Live demo</b></a> ·
  <a href="https://store.catlyn.io"><b>Demo store</b></a> ·
  <a href="https://docs.catlyn.io"><b>Documentation</b></a> ·
  <a href="https://catlyn.io"><b>Website</b></a> ·
  <a href="mailto:hello@catlyn.io"><b>hello@catlyn.io</b></a>
</p>

<p align="center">
  <a href="https://demo.catlyn.io/app"><img src="docs-site/static/img/screenshots/product-list.webp" alt="The Catlyn workspace: product list with filters, column groups and completeness scores" width="900" /></a>
</p>

Catlyn keeps product data, master data, digital assets and web content in one system. You model your data once, as classes with fields, and get the storage, the editing forms, the product lists, filters and detail pages from that model. Everything is open source under GPLv3: there is no enterprise edition and no licence tier.

## Why Catlyn

| | | |
| --- | --- | --- |
| ✅ | **Long-term support** | Catlyn 1.x is LTS: it gets bug fixes and security fixes ([dates](https://docs.catlyn.io/docs/support/)) |
| ✅ | **Latest PHP** | PHP 8.5 (recommended) and 8.4 |
| ✅ | **Symfony 7.4 LTS** | with Doctrine DBAL 4 and utf8mb4 everywhere |
| ✅ | **Current databases** | MySQL 9.7 and 8.4 LTS, MariaDB 12.3, 11.8 and 11.4 LTS |
| ✅ | **Ready-made Docker images** | `catlynmdm/php:8.5` and `catlynmdm/php:8.4` on Docker Hub |
| ✅ | **Free and open source** | GPLv3, every feature open source, no licence audits |
| ✅ | **Cloud asset storage** | Amazon S3, S3-compatible storage and Azure Blob Storage |
| ✅ | **Data quality built in** | completeness per product, channel and language, with a dashboard |
| ✅ | **E-commerce** | cart, checkout, payment and orders with the [Ecommerce Bundle](https://github.com/catlynmdm/ecommerce-bundle) |

## What's in it

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs-site/static/img/icons/product.svg" width="22" alt="" /> <b>PIM</b><br />
      Products, variants, categories and any other data class. Lists with filters and saved views, bulk edit, CSV and Excel export, completeness per channel and language, review workflows.
    </td>
    <td width="50%" valign="top">
      <img src="docs-site/static/img/icons/relations.svg" width="22" alt="" /> <b>MDM</b><br />
      Suppliers, customers, locations or any master data, modelled in the class editor with field collections, object bricks, classification store and localized fields.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs-site/static/img/icons/image.svg" width="22" alt="" /> <b>DAM</b><br />
      Images, videos and documents with metadata, thumbnails and versions, on local disk or in the cloud.
    </td>
    <td width="50%" valign="top">
      <img src="docs-site/static/img/icons/document.svg" width="22" alt="" /> <b>CMS</b><br />
      Pages, snippets and emails with editables and areabricks, edited in the admin's document editor.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs-site/static/img/icons/cart.svg" width="22" alt="" /> <b>E-commerce</b><br />
      Product index and filters, cart, pricing rules, vouchers, checkout, payment and orders with the <a href="https://github.com/catlynmdm/ecommerce-bundle">Ecommerce Bundle</a>.
    </td>
    <td width="50%" valign="top">
      <img src="docs-site/static/img/icons/settings.svg" width="22" alt="" /> <b>APIs and extensions</b><br />
      A REST API described in OpenAPI 3.1, and Symfony bundles to extend every part of the platform.
    </td>
  </tr>
</table>

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs-site/static/img/screenshots/product-detail.webp" alt="Product detail page with completeness per channel" /><br /><sub><b>Product detail</b>: every field of a product, with what is still missing per channel</sub></td>
    <td width="50%"><img src="docs-site/static/img/screenshots/dashboard.webp" alt="Dashboard with data quality widgets" /><br /><sub><b>Dashboard</b>: data quality and recent changes at a glance</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs-site/static/img/screenshots/assets.webp" alt="Asset library" /><br /><sub><b>DAM</b>: the asset library with folders, previews and metadata</sub></td>
    <td width="50%"><img src="docs-site/static/img/screenshots/class-editor.webp" alt="Visual class editor" /><br /><sub><b>Class editor</b>: model your data without writing code</sub></td>
  </tr>
  <tr>
    <td width="50%"><img src=".github/readme/store-home.webp" alt="The demo store home page" /><br /><sub><b>Demo store</b>: a shop on Catlyn and the Ecommerce Bundle, at <a href="https://store.catlyn.io">store.catlyn.io</a></sub></td>
    <td width="50%"><img src=".github/readme/store-product.webp" alt="A product page in the demo store" /><br /><sub><b>Product page</b>: prices, variants and stock come straight from the PIM</sub></td>
  </tr>
</table>

## Try it online

| Demo | What you see | Sign in |
| --- | --- | --- |
| [demo.catlyn.io/app](https://demo.catlyn.io/app) | The product workspace with a demo computer store: 143 products, variants, photos, completeness rules and a review workflow | One click: **Sign in as demo user** |
| [store.catlyn.io](https://store.catlyn.io) | A shop built on Catlyn and the Ecommerce Bundle. Test payments only: Stripe test card `4242 4242 4242 4242` | Its PIM at [store.catlyn.io/app](https://store.catlyn.io/app) with `demo` / `demo` |

Both demos go back to their demo data every day at 07:00 IST. Change whatever you like.

## Install

All you need is [Docker](https://www.docker.com/products/docker-desktop/) with Docker Compose. PHP, the database and everything else run in containers.

**1. Create a project**, with the demo data:

```bash
docker run -u "$(id -u):$(id -g)" --rm -v "$PWD":/var/www/html catlynmdm/php:8.5 \
    composer create-project catlyn/demo my-project
```

For an empty project without demo data, use `catlyn/skeleton` instead of `catlyn/demo`.

**2. Start it:**

```bash
cd my-project
docker compose up -d
```

**3. Install Catlyn.** The installer creates the database and asks for your admin user:

```bash
docker compose exec php vendor/bin/catlyn-install
```

**4. Open it:**

| URL | What it is |
| --- | --- |
| <http://localhost/app> | The workspace, for product teams |
| <http://localhost/admin> | The admin UI |

Port 80 already taken? Start with `CATLYN_HTTP_PORT=8080 docker compose up -d` and open `http://localhost:8080/app`.

The full guide, including installing on a server without Docker, is at [docs.catlyn.io](https://docs.catlyn.io/docs/getting-started/install-docker/).

## Moving from Pimcore?

Catlyn is a fork of Pimcore 11.5 Community Edition, so your classes, data objects, assets and documents keep their structure. We help teams move from Pimcore 10 and 11, or from another PIM, to Catlyn: planning, data migration, custom bundles and connectors, and a support plan afterwards.

**Write to us at [hello@catlyn.io](mailto:hello@catlyn.io)** or use the [contact form](https://catlyn.io/#contact). Tell us your Pimcore version and roughly how many classes and objects you have.

Catlyn is maintained by [Vezo Labs](https://vezolabs.com/), which also offers paid support plans, connectors (Shopify, Magento, SAP, Oracle, Odoo and others) and training.

## Packages

| Package | What it is |
| --- | --- |
| [`catlyn/catlyn`](packages/catlyn) | Core framework: data objects, assets, documents, versions, workflows and the APIs |
| [`catlyn/admin-ui-classic-bundle`](packages/admin-ui-classic-bundle) | The admin UI: class editor, data editing, assets, documents, users and settings |
| [`catlyn/workspace-bundle`](packages/workspace-bundle) | The product workspace: lists, detail pages, bulk edit, data quality and a dashboard |
| [`catlyn/quill-bundle`](packages/quill-bundle) | Quill rich-text editor |
| [`catlyn/ecommerce-bundle`](https://github.com/catlynmdm/ecommerce-bundle) | E-commerce: index and filters, cart, checkout, payment and orders |
| `catlyn/skeleton` | Empty project to start from |
| `catlyn/demo` | Project with the demo computer store |

Every package is part of the 1.x LTS line. For the support dates, see [Security and support](https://docs.catlyn.io/docs/support/).

## Work on Catlyn itself

Three commands set up a development copy with an admin user and sample products. All you need is Docker with the Compose plugin.

```bash
git clone https://github.com/catlynmdm/catlyn.git
cd catlyn
bin/dev-setup
```

Then open the workspace at <http://localhost:8090/app> and the admin UI at <http://localhost:8090/admin>, and sign in
as `admin` / `catlyn-admin`. The admin UI opens in the classic theme. Running `bin/dev-setup` again is safe: an installed
database is kept. The packages in `packages/` are installed from the working tree. Options, the frontend build and
day-to-day commands: [Developer quickstart](https://docs.catlyn.io/docs/getting-started/developer-quickstart/).

On Linux, `bin/dev-setup` runs the containers as your own user. For later `docker compose` commands, set the same once per shell:

```bash
export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
```

<details>
<summary>Services and useful commands</summary>

| Service | Purpose |
| --- | --- |
| `nginx` | Web server, bound to `127.0.0.1:8090` (`CATLYN_HTTP_PORT` changes the port) |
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

<details>
<summary>Running tests</summary>

Tests use [Codeception](https://codeception.com/) and run in the Docker `test` profile, against their own database:

```bash
# core suites: Unit, Model, Cache, Service, Twig
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn

# application tests in tests/
docker compose --profile test run --rm test-php vendor/bin/codecept run
```

</details>

<details>
<summary>Repository layout</summary>

| Path | What it is |
| --- | --- |
| `packages/catlyn` | Core framework: `catlyn/catlyn`, `Catlyn\` namespace |
| `packages/admin-ui-classic-bundle` | Admin UI (ExtJS): `catlyn/admin-ui-classic-bundle` |
| `packages/quill-bundle` | Quill WYSIWYG editor: `catlyn/quill-bundle` |
| `packages/workspace-bundle` | Product workspace: `catlyn/workspace-bundle` |
| `demo/` | Demo computer store, published as `catlyn/demo` |
| `src/`, `config/`, `templates/` | Application code (your project) |
| `.docker/` | Docker images and runtime config |
| `branding/` | Logos, colours and typeface |
| `docs-site/` | The documentation site, [docs.catlyn.io](https://docs.catlyn.io) |

Composer loads the packages from `packages/*` as path repositories and symlinks them into `vendor/`. Edits under `packages/` take effect immediately, with no `composer update` needed.

</details>

## Contributing

New here? [CONTRIBUTING.md](CONTRIBUTING.md) walks you from a fresh clone to a merged pull request, and issues labelled [`good first issue`](https://github.com/catlynmdm/catlyn/labels/good%20first%20issue) are a good place to start.

- **Bugs and ideas:** open an [issue](https://github.com/catlynmdm/catlyn/issues). For a bug, add the steps to reproduce it.
- **Pull requests** are welcome. Small, focused changes with a test are the easiest to review.
- **Translations** are YAML files in `packages/*/translations/` and `packages/catlyn/bundles/*Bundle/translations/`. The English source is `admin.en.yaml`; to add a language, copy it to `admin.<locale>.yaml` and translate the values.
- **Security vulnerabilities:** never in a public issue. See the [security policy](SECURITY.md).

## Security status

Catlyn starts from the last public release of the 11.5 upstream line. Security advisories published against that line afterwards were fixed upstream without an open-source release, so Catlyn fixes them itself. **Since 1.0.3, no known advisory is open.** [KNOWN_ISSUES.md](KNOWN_ISSUES.md) lists each one with its CVE number and the fix, and CI checks for new upstream advisories on every change. Stay on the latest 1.x release to get fixes as they come.

## Resources

| | |
| --- | --- |
| [Documentation](https://docs.catlyn.io) | Install, use, configure and extend Catlyn |
| [Releases](https://github.com/catlynmdm/catlyn/releases) | Release notes for every version |
| [Issue tracker](https://github.com/catlynmdm/catlyn/issues) | Bugs and feature requests |
| [Security policy](SECURITY.md) | Supported versions and how to report a vulnerability |
| [Brand kit](branding/README.md) | Logos, colours and typeface |
| [Notice](NOTICE.md) | Upstream origin and list of modifications |

## License

Catlyn is a fork of the Pimcore Community Edition 11.5.14.1, together with `pimcore/admin-ui-classic-bundle` 1.7.16, `pimcore/quill-bundle` 1.0.3 and `pimcore/skeleton` 2024.4.2. It is licensed under the GNU General Public License v3.0. Copyright and trademark notices are in [LICENSE.md](LICENSE.md); [NOTICE.md](NOTICE.md) lists the modifications.

© 2026 Catlyn Contributors
