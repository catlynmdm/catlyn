# System Requirements

## Server Requirements 

For production, we highly recommend a *nix based system.

> The repository ships a Docker Compose setup with everything below. See [Docker-Based Installation](../01_Getting_Started/00_Installation/00_Docker_Based_Installation.md).


### Webserver 
- Apache >= 2.4
  - mod_rewrite
  - .htaccess support (`AllowOverride All`)
- Nginx


### PHP 8.4 or 8.5
PHP 8.5 is recommended. PHP 8.4 is the minimum. PHP 8.6 passes our tests but is not supported yet: some PECL extensions (such as APCu) have no release that builds on it.

Both **mod_php** and **FCGI (FPM)** are supported.  

#### Required Settings and Modules & Extensions
- `memory_limit` >= 128M
- `upload_max_filesize` and `post_max_size` >= 100M (depending on your data) 
- [pdo_mysql](https://php.net/pdo-mysql)
- [iconv](https://php.net/iconv)
- [dom](https://php.net/dom)
- [simplexml](https://php.net/simplexml)
- [gd](https://php.net/gd)
- [exif](https://php.net/exif)
- [file_info](https://php.net/fileinfo) 
- [mbstring](https://php.net/mbstring)
- [zlib](https://php.net/zlib)
- [zip](https://php.net/zip)
- [intl](https://www.php.net/intl)
- [opcache](https://php.net/opcache) (built into PHP from 8.5)
- [curl](https://php.net/curl)
- CLI SAPI (for Cron Jobs)
- [Composer 2](https://getcomposer.org/) (added to `$PATH` - see also [Additional Tools Installation](./03_System_Setup_and_Hosting/06_Additional_Tools_Installation.md))

#### Recommended or Optional Modules & Extensions 
- [imagick](https://php.net/imagick) (if not installed *gd* is used instead, but with less supported image types)
  - LCMS delegate for Image Magick to prevent negative colors for CMYK images
- [phpredis](https://github.com/phpredis/phpredis) (recommended cache backend adapter)
- [graphviz](https://www.graphviz.org/) (for rendering workflow overview)
- [mysqli](https://php.net/mysqli) (PDO although is still required for parameter mappings)
  
### Database Server
- MySQL 9.7 LTS (recommended) or 8.4 LTS
- MariaDB 12.3 LTS (recommended), 11.8 LTS or 11.4 LTS

These are the versions we test. Older versions and MySQL-compatible servers (Percona Server, AWS Aurora) may work, but are not tested.

Tables use `utf8mb4`. On MySQL, database users must use `caching_sha2_password` (the default): MySQL 9 removed `mysql_native_password`.

#### Features
- InnoDB / XtraDB storage engine
- Support for InnoDB fulltext indexes

#### Permissions
All permissions on database level, specifically: 
- Select, Insert, Update, Delete table data
- Create tables
- Drop tables
- Alter tables
- Manage indexes
- Create temp-tables
- Lock tables
- Execute
- Create view
- Show view

#### System Variables
```
[mysqld]
innodb_file_per_table = 1

[mariadb]
plugin_load_add = ha_archive # optional but recommended, starting from mariadb 10.1 archive format is no more activated by default (check and adapt for mysql or other database software)
```

### Redis (optional but recommended for caching)
All versions > 3 are supported
##### Configuration 
```
# select an appropriate value for your data
maxmemory 768mb
                   
# IMPORTANT! Other policies will cause random inconsistencies of your data!
maxmemory-policy volatile-lru   
save ""
```

### RabbitMQ (optional but recommended for messenger)
Catlyn utilizes the Symfony Messenger for various background processes to ensure efficient handling of tasks. As the number of Catlyn elements grows, the need for a more robust and scalable queue system becomes evident. RabbitMQ is recommended in these scenarios for its exemplary performance and scalability. It excels in managing high volumes of messages and complex workflows, making it the preferred choice for systems that demand reliability and efficiency at scale.

Please follow [Symfony Messenger](../01_Getting_Started/02_Advanced_Installation_Topics/01_Symfony_Messenger.md) for more information about catlyn messenger. For an example configuration, see `.docker/messenger.yaml` in the repository.

### Node.js
Only needed to rebuild the admin UI and TinyMCE assets, not to run Catlyn: Node.js 26.

### Operating System
Please ensure you have installed all required packages to ensure proper locale support by PHP.
On Debian based systems, you can use the following command to install all required packages: 
`apt-get install locales-all` (on some systems there may be a reboot required).

### Additional Server Software 
- FFMPEG (>= 3)
- Ghostscript (>= 9.16)
- LibreOffice (>= 4.3)
- Chromium/Chrome
- xvfb
- timeout (GNU core utils)
- pdftotext (poppler utils)
- inkscape
- pngquant
- optipng
- jpegoptim
- exiftool
- [Graphviz](https://www.graphviz.org/)

Please visit [Additional Tools Installation](03_System_Setup_and_Hosting/06_Additional_Tools_Installation.md) for additional information. 

## Browser Requirements
Catlyn supports always the latest 2 versions of all 4 major desktop browsers at the time of a release. 

- **Google Chrome  (Recommended)**
- Mozilla Firefox 
- Microsoft Edge
- Apple Safari

### System Requirements Check

A tool that gives you an overview of required and optional system requirements for running Catlyn Application.

You can check via Admin UI `Tools` / `System Info & Tools` / `System-Requirements Check` menu.

Or via following CLI command:

```bash
bin/console catlyn:system:requirements:check
```
