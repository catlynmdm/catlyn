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