# Advanced Installation Topics

To fully automate the installation process, options can be passed in the CLI as parameters, rather than adding them interactively. 

##### For Docker installation:

```bash
docker compose exec php vendor/bin/catlyn-install --admin-username=admin --admin-password=admin \
  --mysql-username=username --mysql-password=password --mysql-database=catlyn \
  --mysql-host-socket=127.0.0.1 --mysql-port=3306 \
  --no-interaction
```

##### For webserver installation:

```bash
./vendor/bin/catlyn-install --admin-username=admin --admin-password=admin \
  --mysql-username=username --mysql-password=password --mysql-database=catlyn \
  --mysql-host-socket=127.0.0.1 --mysql-port=3306 \
  --no-interaction
```

:::info

The `--no-interaction` flag will prevent any interactive prompts.

:::

To avoid having to pass sensitive data (e.g. DB password) as command line option, you can also set each parameter as env
variable. See `./vendor/bin/catlyn-install` for details. Example:

```bash
$ CATLYN_INSTALL_MYSQL_USERNAME=username CATLYN_INSTALL_MYSQL_PASSWORD=password ./vendor/bin/catlyn-install \
  --admin-username=admin --admin-password=admin \
  --mysql-database=catlyn \
  --no-interaction
```

### Installing Bundles

#### Overview of Bundle Lists

When installing, you will [interact with](#modifying-required-bundles-and-bundle-recommendations) two lists of
bundles: **Recommended Bundles** and **Required Bundles**.

- **Recommended Bundles**:
    - Displayed to users during interactive mode.
    - These are the bundles users can specify when using the `--install-bundles=commaSeparatedBundleList` option.

- **Required Bundles**:
    - These bundles will automatically be installed in interactive mode, if the user choses to install bundles.
    - They are installed whenever the `--install-bundles` option is set.

#### Default Recommended Bundles

By default, here's what's included in the Recommended Bundles list:

- [CatlynApplicationLoggerBundle](../../18_Tools_and_Features/17_Application_Logger.md)
- [CatlynCustomReportsBundle](../../18_Tools_and_Features/29_Custom_Reports.md)
- [CatlynGlossaryBundle](../../18_Tools_and_Features/21_Glossary.md)
- CatlynSeoBundle (for SEO-related topics: [Robots.txt](../../18_Tools_and_Features/38_Robots.txt.md), [Sitemaps](../../18_Tools_and_Features/39_Sitemaps.md) and [Redirects](../../02_MVC/04_Routing_and_URLs/04_Redirects.md))
- CatlynSimpleBackendSearchBundle (for default search functionality in Backend UI interface)
- [CatlynStaticRoutesBundle](../../02_MVC/04_Routing_and_URLs/02_Custom_Routes.md)
- [CatlynQuillBundle](https://github.com/catlynmdm/catlyn/blob/main/packages/quill-bundle/README.md) (for default WYSIWYG editor)
- [CatlynUuidBundle](../../19_Development_Tools_and_Details/19_UUID_Support.md)
- CatlynWordExportBundle (for import/export functionality for translations in Word format)
- CatlynXliffBundle (for import/export functionality for translations in Xliff format)

#### Automating Bundle Installation

To install specific bundles automatically, use the `--install-bundles[=bundleList]` flag. This flag installs and
activates all required bundles and any specified bundles, provided they are part of the recommended bundles list.

**Note**: The bundles will be automatically added to `config/bundles.php`.

```bash
./vendor/bin/catlyn-install --admin-username=admin --admin-password=admin \
--mysql-username=username --mysql-password=password --mysql-database=catlyn \
--mysql-host-socket=127.0.0.1 --mysql-port=3306 \
--install-bundles=CatlynApplicationLoggerBundle,CatlynCustomReportsBundle \
--no-interaction
```

#### Modifying Required Bundles and Bundle Recommendations
The `BundleSetupEvent` is triggered under two circumstances:

1. To preset the installable (recommended) and automatically installed (required) bundles for the `--install-bundles` option.
2. To modify a list of recommended bundles in interactive mode. Required bundles are not installed if the user declines to install bundles.

By subscribing or listening to the `BundleSetupEvent`, you can add or remove bundles from the required or recommended lists.

For practical examples, refer to the [Catlyn Skeleton](https://github.com/pimcore/skeleton). It shows how the [Admin UI Classic Bundle](https://github.com/pimcore/admin-ui-classic-bundle) is integrated.

```php
<?php

namespace App\EventSubscriber;

use Catlyn\Bundle\AdminBundle\CatlynAdminBundle;
use Catlyn\Bundle\InstallBundle\Event\BundleSetupEvent;
use Catlyn\Bundle\InstallBundle\Event\InstallEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BundleSetupSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            InstallEvents::EVENT_BUNDLE_SETUP => [
                ['bundleSetup'],
            ],
        ];
    }

    public function bundleSetup(BundleSetupEvent $event): void
    {
        // make bundle installable (using --install-bundles) and recommend it in interactive installation
        $event->addInstallableBundle('CatlynAdminBundle', CatlynAdminBundle::class, true);

        // add required bundle
        $event->addRequiredBundle('CatlynAdminBundle', CatlynAdminBundle::class);
    }
}
```

Make sure to register your listener/subscriber under `config/installer.yaml` as described in [Preconfiguring the Installer](#preconfiguring-the-installer).

```yaml
services:
    # default configuration for services in *this* file
    _defaults:
        # automatically injects dependencies in your services
        autowire: true
        # automatically registers your services as commands, event subscribers, etc.
        autoconfigure: true
        # this means you cannot fetch services directly from the container via $container->get()
        # if you need to do this, you can override this setting on individual services
        public: false

    # ---------------------------------------------------------
    # Event Subscribers
    # ---------------------------------------------------------
    App\EventSubscriber\BundleSetupSubscriber: ~

```

### Preconfiguring the Installer

You can preconfigure the values used by the installer by adding a config file which sets values for the database
credentials. This is especially useful when installing Catlyn on platforms where credentials are available via env vars
instead of having direct access to them. To preconfigure the installer, add a config file in `config/installer.yaml` 
(note: the file can be of any format supported by Symfony's config, so you could also use xml or php as the format), then configure the `catlyn_install` tree:

```yaml
# config/installer.yaml

catlyn_install:
    parameters:
        database_credentials:
            user:                 username
            password:             password
            dbname:               catlyn
            
            # env variables can be directly read with the %env() syntax
            # see https://symfony.com/blog/new-in-symfony-3-2-runtime-environment-variables
            host:                 "%env(DB_HOST)%"
            port:                 "%env(DB_PORT)%"
```

## Set a Time Zone
Make sure to set the corresponding time zone in your configuration. 
It will be used for displaying date/time values in the admin backend.

```yaml
catlyn:
    general:
        timezone: Europe/Berlin
```

## Office Document Preview

The feature for displaying a [preview of documents](../../04_Assets/03_Working_with_Thumbnails/05_Document_Thumbnails.md) directly in Catlyn is optional. To use it, you must install either [Gotenberg](../../23_Installation_and_Upgrade/03_System_Setup_and_Hosting/06_Additional_Tools_Installation.md#gotenberg) or [LibreOffice](../../23_Installation_and_Upgrade/03_System_Setup_and_Hosting/06_Additional_Tools_Installation.md#libreoffice-pdftotext-inkscape-) according to your preference.
