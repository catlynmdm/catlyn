# Overriding Models / Entities in Catlyn
 
Sometimes it is necessary to override certain functionalities of Catlyn's core models, therefore it is possible to 
override the core models with your own classes. 

Currently this works for all implementations of the following classes (but not for these classes directly): 
- `Catlyn\Model\Document`
- `Catlyn\Model\Document\Listing`
- `Catlyn\Model\AbstractObject`
- `Catlyn\Model\DataObject\Listing`
- `Catlyn\Model\Asset`
- `Catlyn\Model\Asset\Listing` 

So for example overriding a listing class of a custom class definition like `Catlyn\Model\DataObject\News\Listing` or 
`Catlyn\Model\Asset\Image` is supported. 

But you cannot override `Catlyn\Model\Asset` (or the other abstract model classes) ifself (as it is the parent class of for example `Catlyn\Model\Asset\Image` and that would mean to change the class hierarchy). 

## Configure an Override 

The configuration is a simple key / value map in your `config/config.yaml` using the key 
`catlyn.models.class_overrides`, for example: 

```yaml
catlyn:
    models:
        class_overrides:
            'Catlyn\Model\DataObject\News': 'App\Model\DataObject\News'
            'Catlyn\Model\DataObject\News\Listing': 'App\Model\DataObject\News\Listing'
```

**It is crucial that your override class extends the origin class, if not you'll break the entire system.**

> **Don't forget to clear all caches (Symfony + Data Cache) after you have configured a class override**
`./bin/console cache:clear --no-warmup && ./bin/console catlyn:cache:clear`

## Example 

In your `config/config.yaml`: 

```yaml
catlyn:
    models:
        class_overrides:
            'Catlyn\Model\DataObject\News': 'App\Model\DataObject\News'
```

Your `App\Model\DataObject\News`: 

```php
<?php 

namespace App\Model\DataObject; 

class News extends \Catlyn\Model\DataObject\News
{
    // start overriding stuff 
    public function getMyCustomAttribute(): mixed
    {
        ...
    }
}
```
