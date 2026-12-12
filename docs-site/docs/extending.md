---
title: Extending the workspace
description: "Extend the Catlyn workspace from your own bundles: Symfony services for the PHP side and ES modules for custom fields, filters and widgets."
---

# Extending the workspace

The workspace is built to be extended from your own bundles or project code, without forking it. Most extensions have a PHP half, which is a Symfony service picked up automatically, and a frontend half, which is an ES module listed under `frontend_extensions`.

```yaml
catlyn_workspace:
    frontend_extensions: ['/workspace/my-extension.js']
```

Frontend modules use the workspace's own React and helpers from `window.CatlynWorkspace`, so don't bundle your own copy of React.

The [Product Workspace bundle reference](/docs/bundles/workspace/) has complete, working examples for each extension point below.

## Field types

A field type maps one or more data types to the workspace.

- **PHP:** extend `AbstractFieldType`. Describe the field, read and write values, and say which query columns, filters and capabilities it has. Use `$this->read()` and `$this->write()`, so the type also works inside bricks, collections, blocks and classification stores.
- **Frontend:** `registerFieldType(name, { cell, view, editor })`. Registering an existing name merges over it, so you can replace only the grid cell of a built-in type.

To replace a built-in type completely, register yours for the same name with a negative service priority.

## Filter widgets

The built-in widgets are `text`, `range`, `select`, `multiselect`, `boolean`, `daterange`, `relation`, `presence` and `user`.

- **PHP:** return the widget name from your field type's `getFilterWidgets()` and build its SQL in `buildFilter()`. Use `FilterContext` for columns and parameters, so nothing is inlined.
- **Frontend:** `registerFilterWidget(name, { Editor, Summary, Inline? })`. With `Inline`, the widget is edited right in the filter row; without it, the row shows a button that opens the `Editor`.

Container types, such as your own kind of brick, can expose their inner fields to filters by implementing `NestedFilterInterface`.

## Dashboard widgets

- **PHP:** implement `WidgetInterface`, or extend `AbstractWidget`, which gives you a query over the widget's class and its date range.
- **Frontend:** `registerDashboardWidget(name, { component, title })`. The widget then shows up in *Add widget*. The options from `describe()` become settings fields.

## Sidebar entries

Implement `MenuProviderInterface` and yield `MenuItem`s. Each item has an id, a section, a label, a path or URL, an icon, an optional permission and an optional count. Items the user lacks the permission for are left out.

```php
final class ShopifyMenu implements MenuProviderInterface
{
    public function items(User $user): iterable
    {
        yield new MenuItem('shopify', 'integrations', 'Shopify',
            path: '/integrations/shopify', icon: '/bundles/shopify/icon.svg', permission: 'shopify_sync');
    }
}
```

The sections are `overview`, `products`, `reports`, `integrations`, `apps`, `administration` and `configuration`. A new section id adds a section after these.

## Apps for the marketplace

The workspace lists apps under **Apps › App marketplace**. An installed app can be switched off there: its pages answer "not found" and its sidebar entries disappear. Its sidebar entries always sit in the **Apps** section.

A bundle becomes an app by describing itself in its `composer.json`:

```json
"extra": {
    "catlyn": {
        "bundles": ["Acme\\ShopSyncBundle\\AcmeShopSyncBundle"],
        "app": {
            "name": "Shop Sync",
            "vendor": "Acme",
            "description": "Sends products to the shop when they are published.",
            "icon": "iconoir:shop",
            "color": "#0E7490",
            "tags": ["Bulk action", "Channel"],
            "href": "/admin/acme/shop-sync",
            "permission": "acme_shop_sync",
            "works_with": [
                { "name": "Shopify", "logo": "/bundles/acmeshopsync/shopify.svg" },
                { "name": "WooCommerce" }
            ]
        }
    }
}
```

A project can add apps, change one, or hide one with `hidden: true`, under `catlyn_workspace.apps` in its configuration, keyed by app id.

- **Icon:** `iconoir:<name>` takes any icon of the [Iconoir](https://iconoir.com/) set, which ships with the bundle. An image URL works too, for a colour logo of your own. `app-icon:<id>` and `brand:<name>` take the icons that ship with the workspace, such as `brand:google-g`.
- **Works with:** `works_with` lists the products the app connects to. They are shown as small logos with names on the app's card and page; leave `logo` out to show the name alone. Use a vendor's logo only as its brand guidelines allow.
- **Open link:** `href` for the app's own page, `path` for a page built into the workspace. An `href` on the same server opens inside the workspace, under `/apps/open/<id>`, so people keep the sidebar and are not sent to the classic admin. For that the page must allow being framed by its own site (`frame-ancestors 'self'`). A full URL to another site opens as a link.
- **Switch:** inject `Vezo\CatlynWorkspaceBundle\Apps\AppManager` and ask `isEnabled('shop-sync')` before adding buttons, widgets or background work outside your own controllers and menu provider.

Installing from the page runs the bundle's installer; uninstalling runs its uninstaller and is for administrators. Downloading the code stays a Composer step: the page shows the `composer require` line to copy.

## More extension points

| Extension point | How |
| --- | --- |
| Detail page panels and header buttons | `registerDetailExtension(name, { slot, component, classes? })` in the frontend; add data on the PHP side by listening to `DetailPayloadEvent` |
| Grid renderers | `registerRenderer(name, ui)` adds a display option for columns |
| Background jobs | Implement `JobTypeInterface`, or extend `AbstractObjectJob`, for new bulk actions with progress and cancel |
| Search backend | Replace `ProductSearchInterface` to read lists from a search index instead of the database |

## Tests

To work on the bundle itself, set up the monorepo with `bin/dev-setup`, see the [Developer quickstart](./getting-started/developer-quickstart.md). The workspace bundle has three test suites:

```bash
# PHP, from the project root; the integration suite needs a database with the demo data
vendor/bin/phpunit -c vendor/catlyn/workspace-bundle/phpunit.xml.dist --testsuite unit
CATLYN_TEST_DB_DSN='mysql://user:pass@host:3306/catlyn' \
  vendor/bin/phpunit -c vendor/catlyn/workspace-bundle/phpunit.xml.dist --testsuite integration

# frontend, in packages/workspace-bundle/assets
npm test          # Vitest
npm run e2e       # Playwright against a running install, including axe accessibility checks
```

Never point the integration suite at production. It rolls back each test, but it still writes to the database.
