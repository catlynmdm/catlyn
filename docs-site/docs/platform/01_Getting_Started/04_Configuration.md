# Configuration

Catlyn's configuration can be found in several places:

* Configurations in `var/config/*.(php|yaml)` are written from the admin interface. For example the `system.yaml` file contains the settings from [System Settings](../18_Tools_and_Features/25_System_Settings.md)
* The Symfony configuration tree (mainly distributed throughout `*.yaml` files) contains all Symfony as well as most of the Catlyn related configurations.
* A set of `CATLYN_*` constants which are used to resolve various filesystem paths


## Symfony Configuration

Many aspects of Catlyn can be configured through the [Symfony Config](https://symfony.com/doc/current/bundles/configuration.html)
tree defined under the `catlyn` and `catlyn_admin` extension. These values can be changed through config files in `config` (e.g. `config/config.yaml)`).

Catlyn additionally includes a set of standard configuration files which, in contrast to a standard Symfony project, are
not located in `config/`, but in the [CatlynCoreBundle](https://github.com/catlynmdm/catlyn/tree/main/packages/catlyn/bundles/CoreBundle/config/catlyn).
This allows us to ship and update default configurations without affecting project code in `config/`. See
[Auto loading config and routing definitions](../20_Extending_Catlyn/13_Bundle_Developers_Guide/03_Auto_Loading_Config_And_Routing_Definitions.md)
for details how this works.

Standard configs will be merged with your custom config in `config/` to build the final config tree. You can debug the
values stored in the tree through the following command:

```bash
# this is a core Symfony command and works for every bundle, just omit the
# "catlyn" argument to get a list of all bundles
$ bin/console debug:config catlyn
```

In addition, you can print a reference of valid configuration sections with the following command:

```bash
$ bin/console config:dump-reference catlyn
```   


## Catlyn constants

Catlyn uses several constants for locating certain directories like logging, assets, versions etc. These constants are
defined in [`lib/Bootstrap.php`](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Bootstrap.php).

If you need to overwrite these constants (e.g. for using a special directory for assets or versions at an object storage
at AWS S3), you have multiple ways to do so:

* Create a file in `/config/catlyn/constants.php` setting the constants you need. Catlyn will skip setting any constants which are 
  already defined.
* Define an environment variable named after the constant. When defining a constant, Catlyn will look if an env variable
  with the same name is defined and use that instead of the default value.
* Define an environment variable in a `/.env` file which will be automatically loaded through the [Symfony DotEnv](https://github.com/symfony/dotenv)
  component if it exists. Environment variables defined here will have the same effect as "real" environment variables. See the [Environment-Specific Configurations](../21_Deployment/03_Configuration_Environments.md) section for more details.

The [Catlyn Skeleton](https://github.com/pimcore/skeleton) repository contains an example file,
[`constants.example.php`](https://github.com/pimcore/skeleton/blob/11.x/config/pimcore/constants.example.php).
The following file is an example of how you can overwrite some paths:

```php
<?php

// to use this file you have to rename it to constants.php
// you can use this file to overwrite the constants defined in lib/Bootstrap.php

define("CATLYN_CLASS_DIRECTORY", "/my/tmp/path");

```

Please see [`lib/Bootstrap.php`](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Bootstrap.php)
for a list of defined constants.


### The CATLYN_PROJECT_ROOT constant

There is one special constant `CATLYN_PROJECT_ROOT` which is used to resolve the root directory (see [Directory Structure](./03_Directory_Structure.md))
of the application.
In contrast to the remaining constants, this constant is not defined in `constants.php` as it is already needed to resolve
the path to the `constants.php` file. It is defined in Catlyn's bootstrapping class `\Catlyn\Bootstrap::setProjectRoot()` instead. 


You can change the project root through an env variable (or by defining a constant before loading the entry
point) if needed and Catlyn will fall back to its standard value if not defined. If you use Catlyn's standard directory
layout as shipped in the zip file, you don't have to set anything, but if you need some kind of special setup you have full
control over the used paths here.

In contrast to the other constants, `CATLYN_PROJECT_ROOT` can not be set via `.env` Catlyn doesn't know where to look
for a `.env` file at this point.


## Adding logic to the startup process

If you need to execute code to influence Catlyn's startup process, you can do so by adding a file in `/config/catlyn/startup.php`
which will be automatically included as part of the bootstrap process. Specifically, it will be loaded after all other
bootstrapping (loading the autoloader, parsing constants, ...) is done, but **before** the kernel is loaded and booted.
This gives you the possibility to reconfigure environment settings before they are used and to configure the system for
your needs. Examples:

* Defining the [Trusted Proxies](https://symfony.com/doc/current/deployment/proxies.html) configuration on the `Request` object
* Influencing the default [environment handling](../21_Deployment/03_Configuration_Environments.md)

```php
<?php

// /config/catlyn/startup.php

use \Symfony\Component\HttpFoundation\Request;

Request::setTrustedProxies(['192.0.0.1', '10.0.0.0/8'], Request::HEADER_X_FORWARDED_ALL);
```
