# Loading Assets in the Admin UI

If you need to load assets (JS, CSS) in the Admin or Editmode UI, you have 2 options, depending on if you do that from a
[Catlyn Bundle](./05_Catlyn_Bundles/README.md) or from somewhere else.

## Catlyn Bundles

Just add the [`CatlynBundleAdminClassicInterface`](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Extension/Bundle/CatlynBundleAdminClassicInterface.php) to your bundle class.
The interface prescribes the following methods: 
- `getJsPaths`
- `getCssPaths`
- `getEditmodeJsPaths`
- `getEditmodeCssPaths`


In order to implement all four methods prescribed by the interface you can use the [`BundleAdminClassicTrait`](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Extension/Bundle/Traits/BundleAdminClassicTrait.php).

### Encore

As Catlyn uses [Encore](https://symfony.com/doc/current/frontend/encore/simple-example.html) to build its assets, it also provides an [`EncoreHelper`](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Helper/EncoreHelper.php)-Class to include built files in your bundle. 

You can use `EncoreHelper::getBuildPathsFromEntryPoints` to get all paths from the assets and load them with the methods mentioned above. 
> This command accepts the path to `entrypoints.json` file ending as string and returns an array with paths to the built files.

The following example illustrates this for loading the built webencore-files:
```php
use Catlyn\Extension\Bundle\AbstractCatlynBundle;
use Catlyn\Extension\Bundle\CatlynBundleAdminClassicInterface;
use Catlyn\Extension\Bundle\Traits\BundleAdminClassicTrait;
use Catlyn\Extension\Bundle\Traits\PackageVersionTrait;
use Catlyn\Helper\EncoreHelper;

class EncoreBundle extends AbstractCatlynBundle implements CatlynBundleAdminClassicInterface
{
    use BundleAdminClassicTrait;
    use PackageVersionTrait;

    public function getCssPaths(): array
    {
        return EncoreHelper::getBuildPathsFromEntrypoints($this->getPath() . '/public/build/encorebundle/entrypoints.json', 'css');
    }

    public function getJsPaths(): array
    {
        return EncoreHelper::getBuildPathsFromEntrypoints($this->getPath() . '/public/build/encorebundle/entrypoints.json');
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    // ...
}
```

## Event Based

You can add additional paths to load by handling the events defined on [`BundleManagerEvents`](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/lib/Event/BundleManagerEvents.php).
For example, to load the JS file when loading the admin UI, implement an event listener like the following (please see
[Events](../../20_Extending_Catlyn/11_Event_API_and_Event_Manager.md) for details on how to implement and register event
listeners): 

```php
<?php

namespace App\EventListener;

use Catlyn\Event\BundleManager\PathsEvent;
use Catlyn\Event\BundleManagerEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class AdminAssetsListener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            BundleManagerEvents::JS_PATHS => 'onJsPaths'
        ];
    }

    public function onJsPaths(PathsEvent $event): void
    {
        $event->addPaths([
            '/bundles/app/js/admin.js'
        ]);
    }
}
```
