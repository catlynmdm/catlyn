---
title: All Bundles
description: "Bundles that add features to Catlyn: the free GPLv3 bundles in the repository and the paid connector bundles from Vezo Labs."
sidebar_label: All Bundles
sidebar_position: 0
slug: /bundles
---

# All Bundles

Bundles add features on top of the Catlyn core. The free bundles are open source under GPLv3. Connectors to commercial systems are paid bundles from Vezo Labs.

## Free and paid bundles

| Bundle | Licence | Status | How to get it |
| --- | --- | --- | --- |
| Catlyn core, [Admin UI](./admin-ui/README.md), [Product Workspace](./workspace/README.md), [Quill Editor](./quill/README.md) | Free, GPLv3 | Available | Composer, see below |
| Cloud asset storage (Amazon S3, Azure Blob Storage) | Free, GPLv3 | Available | Configuration, see [Asset storage](../operations/asset-storage.md) |
| SSO login (Microsoft Entra ID, Okta, Google) | Free, GPLv3 | Available | [Contact us](https://catlyn.io/#contact) |
| Data quality (completeness per product, channel and language) | Free, GPLv3 | Available | Part of the [Product Workspace](./workspace/README.md) |
| [Ecommerce Bundle](./ecommerce/README.md) (index, filters, cart, checkout, orders) | Free, GPLv3 | Beta | Composer from GitHub, see its page |
| Shopify connector | Paid | Available on request | [Contact us](https://catlyn.io/#contact) |
| Magento / Adobe Commerce connector | Paid | Available on request | [Contact us](https://catlyn.io/#contact) |
| WordPress / WooCommerce connector | Paid | Available on request | [Contact us](https://catlyn.io/#contact) |
| SAP connector (S/4HANA, ECC) | Paid | Available on request | [Contact us](https://catlyn.io/#contact) |
| Oracle connector (E-Business Suite, ERP Cloud) | Paid | Available on request | [Contact us](https://catlyn.io/#contact) |
| Odoo and other connectors | Paid | Available on request | [Contact us](https://catlyn.io/#contact) |

Paid bundles include installation for your data model and updates for as long as the Catlyn version they run on is supported. See [Security and support](../support.mdx) for the version lifecycle.

## Open-source bundles in this repository

The bundles below are developed in the Catlyn repository and released with it, except the Ecommerce Bundle, which has its own repository and releases.

### Administration

| Bundle | Package | What it does |
| --- | --- | --- |
| [Admin UI](./admin-ui/README.md) | `catlyn/admin-ui-classic-bundle` | The administration interface: class editor, data editing, assets, documents, users and settings. |
| [Product Workspace](./workspace/README.md) | `catlyn/workspace-bundle` | A configurable workspace for product managers, content editors and reviewers: grid, filters, views, bulk edit, exports, completeness and a dashboard. |

### Content

| Bundle | Package | What it does |
| --- | --- | --- |
| [Quill Editor](./quill/README.md) | `catlyn/quill-bundle` | The Quill WYSIWYG editor for documents and objects. |

### Commerce

| Bundle | Package | What it does |
| --- | --- | --- |
| [Ecommerce Bundle](./ecommerce/README.md) | `catlyn/ecommerce-bundle` | Product index and filters, carts, prices, pricing rules, vouchers, checkout, payment and orders. In its own repository, in beta. See it in the [demo store](https://store.catlyn.io/). |

### Core bundles

The core ships more bundles inside `catlyn/catlyn`: application logger, custom reports, generic execution engine, glossary, SEO, simple backend search, static routes, TinyMCE, UUID, word export and XLIFF translation. Enable them in `config/bundles.php` and install them with `bin/console catlyn:bundle:install <BundleName>`.
