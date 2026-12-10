---
title: Install on a server
description: "Install Catlyn on your own server without Docker: PHP 8.4 or 8.5, MySQL or MariaDB, Composer, web server setup and the installer."
sidebar_position: 4
---

# Install on a server

Use this when you run PHP, the web server and the database yourself. Check the [requirements](./requirements.md) first.

## 1. Get the code

The repository is your project: your own code goes into `src/`, `config/` and `templates/`.

```bash
git clone https://github.com/catlynmdm/catlyn.git /var/www/catlyn
cd /var/www/catlyn
COMPOSER_MEMORY_LIMIT=-1 composer install
```

## 2. Point the web server at `public/`

The document root is `/var/www/catlyn/public`. Keep everything else outside it. The nginx config the Docker setup uses, `.docker/nginx.conf`, is a working example. With Apache, enable `mod_rewrite` and allow `.htaccess` overrides.

The web server user needs write access to `var/` and `public/var/`.

## 3. Create the database

```bash
mysql -u root -p -e "CREATE DATABASE catlyn CHARACTER SET utf8mb4;"
```

## 4. Run the installer

```bash
vendor/bin/catlyn-install
bin/console catlyn:bundle:install CatlynWorkspaceBundle
```

The installer asks for the database connection and the first admin user. For unattended installs, pass everything as environment variables. The CI pipeline does this with `CATLYN_INSTALL_MYSQL_*` and `CATLYN_INSTALL_ADMIN_*`, followed by `catlyn-install -n`.

If something goes wrong, look in `var/log/`.

## 5. Start the workers and the maintenance job

Thumbnails, asset processing, bulk edits and exports run in the background through Symfony Messenger. Keep these workers running with Supervisor or systemd:

```bash
bin/console messenger:consume catlyn_core catlyn_maintenance catlyn_scheduled_tasks catlyn_image_optimize --time-limit=3600
bin/console messenger:consume catlyn_asset_update --time-limit=3600
```

Queue the maintenance tasks every few minutes from cron:

```bash
*/5 * * * * /var/www/catlyn/bin/console catlyn:maintenance
```

Run both as the web server user. `.docker/supervisord.conf` has a complete example, and [Deployment](../operations/deployment.md) has more on production setups.

## 6. Sign in

Open `https://your-host/app` for the workspace and `https://your-host/admin` for the admin UI. Next: [First steps](./first-steps.mdx).
