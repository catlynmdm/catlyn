# Implement Your Own Search

## Register Implementation

Catlyn provides the `searchImplementationRegistry` (= facade) where you can register your custom implementation.

### Register a custom implementation
```js
catlyn.registerNS('catlyn.bundle.search');

catlyn.bundle.search = Class.create({
    initialize: function () {
        document.addEventListener(catlyn.events.catlynReady, this.catlynReady.bind(this));
    },

    catlynReady: function () {
        this.searchRegistry = catlyn.globalmanager.get('searchImplementationRegistry');
        this.searchRegistry.registerImplementation(new your.custom.search.implementation());
    }
)};
```

### Check for an Implementation

Thanks to the registry we can check if a custom search implementation has been registered.

```js
catlyn.globalmanager.get('searchImplementationRegistry').hasImplementation();

//or a more readable way
catlyn.helpers.hasSearchImplementation()
```

## Create a custom search implementation

If you want to create your own search implementation you have to provide some predefined methods. 
These methods are: `openItemSelector`, `showQuickSearch`, `hideQuickSearch` and `getObjectRelationInlineSearchRoute`.
- The `openItemSelector` method will be triggered by certain data object fields and editables through the 
  [helper.js](https://github.com/catlynmdm/catlyn/blob/main/packages/admin-ui-classic-bundle/public/js/catlyn/helpers.js#L822).
- The `showQuickSearch` and `hideQuickSearch` is responsible for managing the quickSearch.
- The `getObjectRelationInlineSearchRoute` has to return the route to `DataObjectController::optionsAction`.

For reference, you can check the implementation in the CatlynSimpleBackendSearchBundle.
See [service.js](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/bundles/SimpleBackendSearchBundle/public/js/catlyn/element/service.js) 
and [selector.js](https://github.com/catlynmdm/catlyn/blob/main/packages/catlyn/bundles/SimpleBackendSearchBundle/public/js/catlyn/element/selector/selector.js).

## Using Catlyn without the SimpleBackendSearchBundle

If you use Catlyn without the SimpleBackendSearchBundle you have to consider the following drawbacks.

**SearchButton**

Catlyn will hide all the search buttons from object fields and editables (e.g relations, image, gallery, video, ...).

**Inline Search**

Catlyn provides the option to add a inline search to some relations. This option won't be there. 

**Toolbar Search**

Catlyn will also have no search button in the toolbar. According to that the quickSearch will also be gone.

**GDPR Search**

Catlyn will only have a very basic implementation of the GDPR search.
Especially for searching through data objects it's highly recommended to use the SimpleBackendSearchBundle.
