---
title: Developer quickstart
description: "Set up a development copy of Catlyn in three commands: clone the repository, run bin/dev-setup, open the workspace."
sidebar_position: 5
---

# Developer quickstart

For working **on Catlyn itself**: the core, the admin UI or the workspace bundle. To build your own project on Catlyn, [install it with Docker](./install-docker.mdx) instead.

All you need is Docker with the Compose plugin and Git.

```bash
git clone https://github.com/catlynmdm/catlyn.git
cd catlyn
bin/dev-setup
```

`bin/dev-setup` builds and starts the Docker stack, installs the PHP dependencies, installs Catlyn with an admin user and loads 200 sample products. The first run takes a few minutes. Then open:

| | URL | Sign in |
| --- | --- | --- |
| Workspace | <http://localhost:8090/app> | `admin` / `catlyn-admin` |
| Admin UI | <http://localhost:8090/admin> | the same |

The admin UI opens in the classic theme. For the light look, add the `catlyn/light-theme-bundle` package.

Running `bin/dev-setup` again is safe. It keeps an installed database and only updates the stack and the dependencies.

## Options

| | |
| --- | --- |
| `bin/dev-setup --no-demo` | No sample products |
| `bin/dev-setup --products=1000` | More sample products |
| `CATLYN_ADMIN_USER=me CATLYN_ADMIN_PASSWORD=secret bin/dev-setup` | Your own admin login |
| `CATLYN_HTTP_PORT=8080 bin/dev-setup` | Another port, when 8090 is taken. Set it again for later `docker compose up` |

## Day to day

```bash
docker compose up -d                                # start
docker compose stop                                 # stop
docker compose exec php bin/console                 # Symfony and Catlyn console
docker compose logs -f php supervisord              # logs
docker compose down -v && bin/dev-setup             # start over with an empty database
```

The packages in `packages/` are linked into `vendor/`, so PHP changes there take effect at once.

The workspace frontend is React in `packages/workspace-bundle/assets`. Its build output is committed, so you only need Node.js (the version in `.nvmrc`) when you change it:

```bash
cd packages/workspace-bundle/assets
npm ci
npm run dev        # rebuilds on every change; reload the page
```

Run `npm run build` and commit the files in `public/build` together with your source changes.

## Tests

```bash
# PHP: core suites, then the application tests
docker compose --profile test run --rm -e CATLYN_PROJECT_ROOT=/var/www/html test-php \
    vendor/bin/codecept run -c packages/catlyn
docker compose --profile test run --rm test-php vendor/bin/codecept run

# workspace frontend
cd packages/workspace-bundle/assets && npm test
```

## On Linux

`bin/dev-setup` runs the containers as your own user, so files they create stay yours. For later `docker compose` commands, set the same once per shell:

```bash
export CATLYN_UID=$(id -u) CATLYN_GID=$(id -g)
```
