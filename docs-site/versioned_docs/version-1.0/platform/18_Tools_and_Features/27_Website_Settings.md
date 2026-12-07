# Website Settings

The `Website Settings` give you the possibility to configure website-specific settings, which you can 
access in every controller and view.

Examples:

* ReCAPTCHA public & private key
* Locale settings
* Google Maps API key
* Defaults
* ....

### Access the Settings

In controllers and views, you can use view helpers or argument resolves to access the config.
The returned configuration is an array containing your settings.


### Example Configuration
![Website Setting Config](/platform/img/website-settings.png)

Usage in a template:

```twig
{# access the whole configuration #}
{{ catlyn_website_config() }}

{# or only a single value #}
{{ catlyn_website_config('googleMapsKey') }}

{# you can pass a default value in case the value is not configured #}
{{ catlyn_website_config('googleMapsKey', 'NOT SET') }}
```

Usage in a controller:

```php
<?php

use Symfony\Component\HttpFoundation\Response;

class TestController
{
    public function testAction(array $websiteConfig): Response
    {
        $recaptchaKeyPublic = $websiteConfig['recaptchaPublic'];
        
        // ...
    }    
}
```

### Manipulate the values in a Controller

If you want to change the value of a website setting from your PHP script, for example from a controller, you can use this code.

```php
<?php

use Symfony\Component\HttpFoundation\Response;

class TestController
{
    public function testAction(): Response
    {
        // get the "somenumber" setting for "de"
        // if the property does not exist you will get the setting with not language provided
        $somesetting = \Catlyn\Model\WebsiteSetting::getByName('somenumber', null, 'de');
        $currentnumber = $somesetting->getData();
        //Now do something with the data or set new data
        //Count up in this case
        $newnumber = $currentnumber + 1;
        $somesetting->setData($newnumber);
        $somesetting->save();
        
        // ...
    }
}
```

### Events

You can also listen to events when a website setting is changed.

```php
namespace Catlyn\Event;

final class WebsiteSettingEvents
{
    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const PRE_ADD = 'catlyn.websiteSetting.preAdd';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const POST_ADD = 'catlyn.websiteSetting.postAdd';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const PRE_UPDATE = 'catlyn.websiteSetting.preUpdate';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const POST_UPDATE = 'catlyn.websiteSetting.postUpdate';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const PRE_DELETE = 'catlyn.websiteSetting.preDelete';

    /**
     * @Event("Catlyn\Event\Model\WebsiteSettingEvent")
     *
     * @var string
     */
    public const POST_DELETE = 'catlyn.websiteSetting.postDelete';
}
```

