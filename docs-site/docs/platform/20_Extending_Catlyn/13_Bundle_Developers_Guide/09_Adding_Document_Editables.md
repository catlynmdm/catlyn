# Adding Document Editables 

With bundles, it is also possible to add an individual Document Editable. 

Previously, the only way to define editables was to create them in a special namespace `Catlyn\Model\Document\Editable`. This
is still possible, but now editables can be in any namespace as long as the editable is correctly registered. Registration
can be done via 2 config entries which define a list of prefixes (namespaces) to be searched and a static mapping from
editable name to class name. For best performance, you should always use the class mapping as it avoids having to look
up class names.

To register a new editable, you need to follow 3 steps:

## 1) Create the editable class

The editable **must** extend `Catlyn\Model\Document\Editable`. Lets create a `Markdown` editable (the namespace does not matter
but it's best practice to put your editables into a `Model\Document\Editable` sub-namespace):

```php
<?php
// src/Model/Document/Editable/Markdown.php

namespace App\Model\Document\Editable;

class Markdown extends \Catlyn\Model\Document\Editable
{
    // methods as required by Catlyn\Model\Document\Editable and Catlyn\Model\Document\Editable\EditableInterface
}
```

## 2) Register the editable on the editable map

Next we need to update `catlyn.documents.editables.map` configuration to include our editable. This can be done in any config
file which is loaded (e.g. `/config/config.yaml`), but if you provide the editable with a bundle you should define it
in a configuration file which is [automatically loaded](./03_Auto_Loading_Config_And_Routing_Definitions.md). Example:

```yaml
# /config/config.yaml

catlyn:
    documents:
        editables:
            map:
                markdown: \App\Model\Document\Editable\Markdown
```

## 3) Create frontend JS

For the frontend, a JavaScript class needs to be added `catlyn.document.editables.markdown`. It can 
extend any of the existing `catlyn.document.editables.*` class and must return it's type by overwriting 
the function `getType()`. If you extend from other bundles editables make sure your bundle is loaded after your parent editable has been initialized.

```js
// /public/js/catlyn/document/editables/markdown.js

catlyn.registerNS("catlyn.document.editables.markdown");
catlyn.document.editables.markdown = Class.create(catlyn.document.editables.textarea, {
    getType: function () {
        return "markdown";
    }
});
```

This JS file must be included in editmode. You can tell Catlyn to do so by implementing `addJSFiles()`
in event listener. 

```php
// src/EventListener/CatlynAdminListener.php

namespace App\EventListener;

use Catlyn\Event\BundleManager\PathsEvent;

class CatlynAdminListener
{
    public function addJSFiles(PathsEvent $event): void
    {
        $event->addPaths([
            '/bundles/app/js/catlyn/document/editables/markdown.js',
        ]);
    }
}

```

Register event listener:
```yaml
services:
  App\EventListener\CatlynAdminListener:
    tags:
      - { name: kernel.event_listener, event: catlyn.bundle_manager.paths.editmode_js, method: addJSFiles }
```
