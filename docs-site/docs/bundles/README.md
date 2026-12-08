---
title: All Bundles
sidebar_label: All Bundles
sidebar_position: 0
slug: /bundles
---

# All Bundles

Bundles add features on top of the Catlyn core. The ones below are developed in the Catlyn repository and released with it.

## Administration

| Bundle | Package | What it does |
| --- | --- | --- |
| [Admin UI](./admin-ui/README.md) | `catlyn/admin-ui-classic-bundle` | The administration interface: class editor, data editing, assets, documents, users and settings. |
| [Product Workspace](./workspace/README.md) | `catlyn/workspace-bundle` | A configurable workspace for product managers, content editors and reviewers: grid, filters, views, bulk edit, exports, completeness and a dashboard. |

## Content

| Bundle | Package | What it does |
| --- | --- | --- |
| [Quill Editor](./quill/README.md) | `catlyn/quill-bundle` | The Quill WYSIWYG editor for documents and objects. |

## Core bundles

The core ships more bundles inside `catlyn/catlyn`: application logger, custom reports, generic execution engine, glossary, SEO, simple backend search, static routes, TinyMCE, UUID, word export and XLIFF translation. Enable them in `config/bundles.php` and install them with `bin/console catlyn:bundle:install <BundleName>`.
