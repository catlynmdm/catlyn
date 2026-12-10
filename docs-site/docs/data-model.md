---
title: Data model
description: "How Catlyn stores data: objects, assets and documents in folder trees, classes and their field types, variants, inheritance and versions."
---

# Data model

Everything in Catlyn is one of three kinds of element, each kept in its own tree of folders:

| Element | What it holds |
| --- | --- |
| **Data objects** | Structured data: products, categories, suppliers, anything you model |
| **Assets** | Files: images, videos, PDFs and documents, with metadata and thumbnails |
| **Documents** | Web pages, snippets, links and emails for the CMS |

Every save of an element creates a **version**, so you can see who changed what and go back.

## Classes

A data object belongs to a **class**. The class lists its fields and arranges them into a layout of panels and tabs. You build classes in the admin UI under *Settings → Data Objects → Classes*. When you save, Catlyn creates the database tables, the editing form in the admin UI, and the list, filters and detail page in the workspace.

Fields come in many types: text, numbers, dates, single and multiple choice, yes/no, rich text, images, quantities with units, and relations to other objects and assets.

### Localized fields

Fields inside a *localized fields* container have one value per language. The workspace shows the language picked under *Data language*, and users can be limited to reading or editing certain languages.

### Bricks

**Object bricks** are sets of fields you attach to an object only when they apply. A *Battery* brick, for example, adds capacity and charging time to devices that have one. One class can allow several bricks.

### Field collections

A **field collection** is a repeating group of fields, such as a list of package dimensions. **Blocks** are similar, defined inline in the class.

### Classification store

A **classification store** holds attributes that differ by product type without a class per type. Attributes (keys) are organised in groups, and each object gets the groups that fit it. This suits large, changing attribute sets such as technical specifications.

The demo *Device* class (`bin/console catlyn:workspace:demo:devices`) uses all of these, which makes it a good place to see how they work.

## In the workspace

The workspace builds its screens from the class definitions, so it isn't tied to one class. Each field type has a cell, a read-only view, an editor and filters in the workspace's field type registry. Fields in bricks, collections and classification stores can be shown and edited on the detail page and filtered in lists.

A type the registry doesn't know is shown read-only, with a link to edit it in the admin UI. Developers can [add field types](./extending.md#field-types).

## Variants, workflows and publishing

- **Variants** are objects that inherit values from a parent object, for example sizes of a shirt.
- **Workflows** move objects through places such as *draft*, *in review* and *approved*. The workspace shows the current place as a status and offers the transitions the user may apply.
- **Published** objects are the ones channels and the website see. Unpublished changes stay in versions until they are published.
