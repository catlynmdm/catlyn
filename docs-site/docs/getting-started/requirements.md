---
title: Requirements
description: "Catlyn system requirements: PHP 8.4 or 8.5, Symfony 7.4 LTS, MySQL 8.4 or 9.7 LTS, MariaDB 11.4 to 12.3 LTS, Redis and PHP extensions."
sidebar_position: 3
---

# Requirements

With the [Docker setup](./install-docker.mdx) you only need Docker. Everything below is in the images already.

## Server

| | Supported | Notes |
| --- | --- | --- |
| PHP | 8.4 or 8.5 | 8.5 is recommended. 8.6 passes the tests but is not supported yet, because some PECL extensions don't build on it. |
| Database | MySQL 9.7 or 8.4, MariaDB 12.3, 11.8 or 11.4 | These are the versions CI tests. Tables use `utf8mb4`. On MySQL, users must use `caching_sha2_password`. |
| Web server | nginx or Apache | The document root is the project's `public/` folder, never the project root. |
| Cache | Redis | Recommended. Set `maxmemory-policy volatile-lru`; other policies can drop data Catlyn still needs. |
| Queue | RabbitMQ, or the database | Background jobs run through Symfony Messenger. RabbitMQ scales better on large installs. |
| Node.js | 26 | Only to rebuild the admin or workspace frontends, not to run Catlyn. The built files are committed. |

### PHP extensions

Required: `curl`, `dom`, `exif`, `fileinfo`, `gd`, `iconv`, `imagick`, `intl`, `json`, `mbstring`, `pdo_mysql`, `redis`, `sockets`, `zip`, `zlib`. Opcache is built into PHP 8.5.

Set `memory_limit` to at least 512M for the installer, and `upload_max_filesize` and `post_max_size` to fit the largest files you upload.

### Optional tools

Asset previews and conversions use these when they are installed: FFmpeg (video), Ghostscript and pdftotext (PDF), LibreOffice (office documents), Chromium (web page previews), Inkscape (SVG), and pngquant, optipng, jpegoptim and exiftool (image optimisation and metadata).

Check a server with:

```bash
bin/console catlyn:system:requirements:check
```

## Browsers

The workspace and the admin UI support the current versions of Chrome, Edge, Firefox and Safari. The workspace also works on phones and tablets.
