# Twig Extensions

## Introduction

Twig Extensions are functions, filters and more that offer special functionality to increase usability of view scripts. 

Following an overview of some [Twig Extensions](https://twig.symfony.com/doc/2.x/#reference):   
- `render` 
- `render_esi` 
- `controller` 
- `asset` 
- `csrf_token`  
- `path` 
- `absolute_url` 
- `translator` 
- `trans`
- `url` 
- `relative_path` 

  
In addition to the standard Twig extensions, Catlyn adds some additional powerful extensions. 
  
## Catlyn Twig Extensions

All Twig extension functions are described below in detail, the following tables give just a short overview of all available extensions.

| Extension                                                               | Description                                                                       |
|-------------------------------------------------------------------------|-----------------------------------------------------------------------------------|
| `catlyncache`                                                          | Simple in-template caching functionality                                          |
| `catlyn_cache()` (deprecated)                                          | Simple in-template caching functionality (deprecated legacy version)              |
| `catlyn_device()`                                                      | Helps implementing adaptive designs                                               |
| `catlyn_glossary`                                                      | Twig Filter: Apply filter on content to pass it to Glossary engine                |
| `catlyn_placeholder()`                                                 | Adding and embedding custom placeholders, e.g. for special header tags, etc.      |
| `catlyn_head_link()`                                                   | Embeding / managing referenced stylesheets (alternative to `assets()`)            |
| `catlyn_head_meta()`                                                   | Managing your \<meta\> elements in your HTML document                             |
| `catlyn_head_script()`                                                 | Managing your \<scripts\> elements                                                |
| `catlyn_head_style()`                                                  | Managing inline styles (pendant to `headLink()` for inline styles)                |
| `catlyn_head_title()`                                                  | Create and store the HTML document's `<title>` for later retrieval and output     |
| `catlyn_inc()`                                                         | Use this function to directly include a Catlyn document                          |
| `catlyn_inline_script`                                                 | Managing inline scripts (pendant to `headScript()` for inline scripts)            |
| `catlyn_build_nav()`, `catlyn_render_nav()`, `catlyn_nav_renderer()` | Embed and build navigations based on the document structure                       |
| `catlyn_url()`                                                         | An alternative to `url()` and `path()`                                            |
| `catlyn_website_config()`                                              | Fetch website settings or specific setting (first param: key) for the current site |
| `catlyn_image_thumbnail()`                                             | Returns a path to a given thumbnail on image                                      |
| `catlyn_image_thumbnail_html()`                                        | Returns html for displaying the thumbnail image                                   |
| `catlyn_supported_locales()`                                           | Use this function to get a list of supported locales                              |

Catlyn also adds some Twig tests for evaluating boolean conditions e.g.
```twig
{# using 'instanceof' checks if object is instanceof provided classname #}
{% if product is instanceof('App\\Model\\Product\\Car') %}
    ...
{% endif %}

{# using 'catlyn_data_object' checks if object is instanceof \Catlyn\Model\DataObject\Concrete #}
{% if product is catlyn_data_object %}
 ...
{% endif %}
```

The following table gives an overview of all available tests:

| Test                      | Description                                                                      |
|---------------------------|----------------------------------------------------------------------------------|
| `instanceof(classname)`                | Checks if an object is an instance of a given class                 |
| `catlyn_asset`                        | Checks if object is instanceof Asset                                |
| `catlyn_asset_archive`                | Checks if object is instanceof Asset\Archive                        |
| `catlyn_asset_audio`                  | Checks if object is instanceof Asset\Audio                          |
| `catlyn_asset_document`               | Checks if object is instanceof Asset\Document                       |
| `catlyn_asset_folder`                 | Checks if object is instanceof Asset\Folder                         |
| `catlyn_asset_image`                  | Checks if object is instanceof Asset\Image                          |
| `catlyn_asset_text`                   | Checks if object is instanceof Asset\Text                           |
| `catlyn_asset_unknown`                | Checks if object is instanceof Asset\Unknown                        |
| `catlyn_asset_video`                  | Checks if object is instanceof Asset\Video                          |
| `catlyn_data_object`                  | Checks if object is instanceof DataObject\Concrete                  |
| `catlyn_data_object_folder`           | Checks if object is instanceof DataObject\Folder                    |
| `catlyn_data_object_class(classname)` | Checks if object is instanceof Catlyn\Model\DataObject\{Classname} |
| `catlyn_data_object_gallery`          | Checks if object is instanceof DataObject\Data\ImageGallery         |
| `catlyn_data_object_hotspot_image`    | Checks if object is instanceof DataObject\Data\Hotspotimage         |
| `catlyn_document`                     | Checks if object is instanceof Document                             |
| `catlyn_document_email`               | Checks if object is instanceof Document\Email                       |
| `catlyn_document_folder`              | Checks if object is instanceof Document\Folder                      |
| `catlyn_document_hardlink`            | Checks if object is instanceof Document\Hardlink                    |
| `catlyn_document_page`                | Checks if object is instanceof Document\Page                        |
| `catlyn_document_link`                | Checks if object is instanceof Document\Link                        |
| `catlyn_document_page_snippet`        | Checks if object is instanceof Document\PageSnippet                 |
| `catlyn_document_snippet`             | Checks if object is instanceof Document\Snippet                     |

The following tests are only available if the [CatlynWebToPrintBundle](https://pimcore.com/docs/platform/Web_To_Print/) is enabled and installed:

| Test                      | Description                                                                      |
|---------------------------|----------------------------------------------------------------------------------|
| `catlyn_document_print`               | Checks if object is instanceof PrintAbstract               |
| `catlyn_document_print_container`     | Checks if object is instanceof Printcontainer              |
| `catlyn_document_print_page`          | Checks if object is instanceof Printpage                   |

The following tests are only available if the [CatlynNewsletterBundle](https://pimcore.com/docs/platform/Newsletter/) is enabled and installed:

| Test                      | Description                                                                      |
|---------------------------|----------------------------------------------------------------------------------|
| `catlyn_document_newsletter`          | Checks if object is instanceof Newsletter                  |

You can also create your own custom Twig Extension to make certain functionalities available to your views.  
Here you can find an example how to [create](https://symfony.com/doc/current/templating/twig_extension.html)
your own Twig Extension.

### `catlyncache`

This is an implementation of an in-template cache. You can use this to cache some parts directly in the template,
independent of the other global definable caching functionality. This can be useful for templates which need a lot
of calculation or require a huge amount of objects (like navigations, ...).

`{% catlyncache "cache_key" tags([...]) ttl(int) force(bool) %}`


| Name        | Type             | Description                                                                                                                                                                                                                              |
|-------------|------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `cache_key` | string           | Key/name of cache item                                                                                                                                                                                                                   |
| `tags`      | string, string[] | One or multiple additional cache tags. The `in_template` cache tag is automatically added to all items. When no ttl is defined the `output` cache tag is additionally added.                                                             |
| `ttl`       | int              | Time to life - lifetime in seconds. If you define no ttl the behavior is like the output cache, so if you make any change in Catlyn, the cache will be flushed. When specifying a lifetime this is independent from changes in the CMS. |
| `force`     | bool             | Force caching, even when request is done within Catlyn admin interface                                                                                                                                                                  |

##### Examples

```twig
{% catlyncache "test_cache_key" ttl(60) %}
    <h1>This is some cached microtime</h1>
    {{ 'now'|date('U') }}
{% endcatlyncache %}
```

```twig
{# example with all options #}
{% catlyncache "test_cache_key" ttl(60) tags(['custom_tag']) force(true) %}
    <h1>This is some cached microtime</h1>
    {{ 'now'|date('U') }}
{% endcatlyncache %}
```
    
### `catlyn_cache` (deprecated)
This is a deprecated alternative approach to the `catlyncache` extension. Use `catlyncache` instead.

`catlyn_cache( name, lifetime, force)`

| Name         | Type         | Description  |
|--------------|--------------|--------------|
| `name`       | string       | Name of cache item |
| `lifetime`   | int          | Lifetime in seconds. If you define no lifetime the behavior is like the output cache, so if you make any change in Catlyn, the cache will be flushed. When specifying a lifetime this is independent from changes in the CMS. |
| `force`      | bool         | Force caching, even when request is done within Catlyn admin interface |

##### Example

```twig
{% set cache = catlyn_cache("test_cache_key", 60) %}
{% if not cache.start() %}
    <h1>This is some cached microtime</h1>
    {{ 'now'|date('U') }}
    {% do cache.end() %}
{% endif %}
```

### `catlyn_device`

This extension makes it easy to implement "Adaptive Design" in Catlyn. 

##### Arguments
| Name         | Type         | Description  |
|--------------|--------------|--------------|
| `default`    | string       | *optional* Default if no device can be detected |

##### Example
```twig
{% set device = catlyn_device('desktop') %}
{% if device.isPhone() %}
    This is my phone content
{% elseif device.isTablet() %}
    This text is shown on a tablet
{% elseif device.isDesktop() %}
    This is for default desktop Browser
{% endif %}
```
   
For details also see [Adaptive Design](../../../19_Development_Tools_and_Details/21_Adaptive_Design_Helper.md).

### `catlyn_glossary`

The `catlyn_glossary` filter replaces glossary terms. See [Glossary](../../../18_Tools_and_Features/21_Glossary.md) for details.

```twig
{% apply catlyn_glossary %}
My content
{% endapply %}
``` 

### `catlyn_placeholder` 
See [Placeholder Template Extension](00_Placeholder.md)

### `catlyn_head_link` 
See [HeadLink Template Extension](01_HeadLink.md)

### `catlyn_head_meta` 
See [HeadMeta Template Extension](02_HeadMeta.md)

### `catlyn_head_script` 
See [HeadScript Template Extension](03_HeadScript.md)

### `catlyn_head_style` 
See [HeadStyle Template Extension](04_HeadStyle.md)

### `catlyn_head_title` 
See [HeadTitle Template Extension](05_HeadTitle.md)


### `catlyn_inc` 
Use `catlyn_inc()` to include documents (eg. snippets) within views. 
This is especially useful for footers, headers, navigations, sidebars, teasers, ...

`catlyn_inc(document, params, cacheEnabled)`

| Name           | Type         | Description  |
|----------------|--------------|--------------|
| `document`     | PageSnippet &#124; int &#124; string  | Document to include, can be either an ID, a path or even the Document object itself |
| `params`       |  array       | Is optional and should be an array with key value pairs. |
| `enabledCache` |  bool        | Is true by default, set it to false to disable the cache. Hashing is done across source and parameters to ensure a consistent result. |
 
 ##### Example
```twig
{# include path #}
{{ catlyn_inc("/shared/boxes/buttons") }}
 
{# include ID #}
{{ catlyn_inc(256) }}

{# include object #}
{% set doc = catlyn_doc(477) %}
{{ catlyn_inc(doc, {param: 'value'}) }}
  
{# disable caching #}
{{ catlyn_inc(123, null, false) }}
```

When passing parameters to something included with catlyn_inc(), these parameters are not automatically passed to Twig.
The parameters are passed as attributes to the included document, and should be passed to Twig via the document's controller action.

Example:

index.html.twig
```twig
{{ catlyn_inc('/some/other/document', { 'parameterToPass': parameterToPass }) }}
``` 

IndexController.php (whatever controller / method is designated for /some/other/document in the document tree)
```php
public function otherDocumentAction(Request $request): array
{
    return ['parameterToPass' => $request->query->get('parameterToPass')];
}
```

more Convenient way
```php
public function otherDocumentAction(Request $request): Response
{
    return $this->render(":Default:someOtherDocument.html.twig", ['parameterToPass' => $request->query->get('parameterToPass')]);
}
```


someOtherDocument.html.twig (whatever Twig template is actually for /some/other/document in the document tree)
```twig
...
{{ parameterToPass }}
...
```


### `catlyn_inline_script` 
See [InlineScript Template Extension](06_InlineScript.md)

### Navigation

* `catlyn_build_nav`
* `catlyn_render_nav`
* `catlyn_nav_renderer`

Used to interact with navigations. See [Navigation](../../../03_Documents/03_Navigation.md) for details. Simplified example:

```twig
{% set navigation = catlyn_build_nav({
    active: document,
    root: navRootDocument
}) %}
{{ catlyn_render_nav(navigation) }}

{# you can also fetch the renderer instance and call custom render methods #}
{% set renderer = catlyn_nav_renderer('menu') %}
{{ renderer.render(navigation) }}
```


### `catlyn_url` 
An alternative to `url()` and `path()` which used Url. 

```twig
{{ catlyn_url(params, name, reset, encode, relative) }}
```

All parameters are optional here:

| Name         | Type   | Description  |
|--------------|--------|--------------|
| `params`     | array  | Route params. If object is passed in the params then link generator will be used to generate Url  |
| `name`       | string | Route name |
| `reset`      | bool   | Is false by default, set it to false to avoid merging parameters from request  |
| `encode`     | bool   | Is true by default, set it to false to disable encoding |
| `relative`   | bool   | Is false by default, set it to true to generate a relative path based on the current request path |

 ##### Example
```twig
{% set object = catlyn_object(769) %}
{{ catlyn_url({'object': object}) }}
```
