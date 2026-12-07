---
custom_edit_url: https://github.com/catlynmdm/catlyn/edit/main/packages/quill-bundle/doc/00_Installation.md
---

# Installation

```bash
composer require catlyn/quill-bundle
```

Make sure the bundle is enabled in the `config/bundles.php` file. The following lines should be added:

```php
use Catlyn\Bundle\QuillBundle\CatlynQuillBundle;
// ...

return [
    // ...
    CatlynQuillBundle::class => ['all' => true],
    // ...
];
```