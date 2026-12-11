---
title: Deployment
description: "Deploy Catlyn to production: web server, workers, cron, caches, environment variables and the steps to run on every deploy."
sidebar_position: 1
---

# Deployment

## Checklist

- **Web server:** the document root is `public/`. `.docker/nginx.conf` is a working nginx example.
- **PHP:** 8.5 or 8.4, with opcache on and `memory_limit` of at least 512M for console commands.
- **Writable folders:** `var/` and `public/var/`, for the web server user.
- **Cache:** Redis with `maxmemory-policy volatile-lru`.
- **Workers:** keep the Messenger workers running (below).
- **Cron:** run `bin/console catlyn:maintenance` every five minutes.
- **Mail:** set the main domain under *Settings → System settings*, so password reset links point to the right host.
- **Access:** give *Classic admin (/admin)* only to the people who need it. See [Users and permissions](../administration/users-and-permissions.mdx).

:::warning
Read the [Security](/security) page before you expose an instance, and stay on the latest 1.x release. Since 1.0.3 no known advisory is open.
:::

## Workers

Background work goes through Symfony Messenger transports:

| Transport | What runs there |
| --- | --- |
| `catlyn_core` | Asset previews and video conversion, and the workspace's bulk edits and exports |
| `catlyn_maintenance` | Maintenance tasks queued by `catlyn:maintenance` |
| `catlyn_scheduled_tasks` | Scheduled tasks on elements |
| `catlyn_image_optimize` | Image thumbnail optimisation |
| `catlyn_asset_update` | Asset metadata, such as page counts and video dimensions |

Run them under Supervisor or systemd, as the web server user, and let them restart regularly:

```bash
bin/console messenger:consume catlyn_core catlyn_maintenance catlyn_scheduled_tasks catlyn_image_optimize --time-limit=3600
bin/console messenger:consume catlyn_asset_update --time-limit=3600
```

`.docker/supervisord.conf` and `.docker/messenger.yaml` show the setup the Docker stack uses. `bin/console debug:messenger` lists the transports of your install.

## On every deploy

```bash
composer install --no-dev --optimize-autoloader
bin/console doctrine:migrations:migrate -n
bin/console doctrine:migrations:migrate --prefix='Vezo\CatlynWorkspaceBundle\Migrations' -n
bin/console cache:clear
```

Then restart the workers so they load the new code.
