---
title: Security and support
sidebar_label: Security and support
description: How long each Catlyn version is supported, where to get help, how to report a vulnerability, and which bundles are free or paid.
---

# Security and support

## Version lifecycle

Like most open-source projects, each Catlyn major version has a published support window. Within it, bug fixes and security fixes are released as patch versions of the latest release.

| Version | Status | Bug fixes until | Security fixes until (end of life) |
| --- | --- | --- | --- |
| 1.x | Current | 31 December 2030 | 31 December 2030 |

- **Stay on the latest 1.x release.** Fixes go into new patch releases; older 1.x releases are not patched separately. See [Upgrading](operations/upgrading.md).
- **End of life** means no more fixes of any kind, including security fixes. Plan the upgrade to the next major version before the end-of-life date.
- Every release and its changes are listed on the [Releases](pathname:///releases) page.

## Reporting a vulnerability

Do not open a public issue for a security problem. Report it privately through a [GitHub private vulnerability report](https://github.com/catlynmdm/catlyn/security/advisories/new). We acknowledge reports within 72 hours and keep you informed until a fix is released.

The full policy, and the advisories inherited from the upstream code base that are not fixed yet, are on the [Security](pathname:///security) page. Read it before you expose an instance to the internet.

## Getting help

| Channel | For | Cost |
| --- | --- | --- |
| [Documentation](intro.mdx) | Installing, using, configuring and extending Catlyn | Free |
| [Issue tracker](https://github.com/catlynmdm/catlyn/issues) | Bugs and feature requests; answered by the community and the maintainers, without a guaranteed response time | Free |
| [Live demo](https://demo.catlyn.io/app) | Trying the workspace with sample data | Free |
| [Vezo Labs support plans](https://catlyn.io/#contact) | Production support with response times, security patches applied for you, a named engineer | Paid |
| [Vezo Labs services](https://catlyn.io/#contact) | Migration from Pimcore or another PIM, connectors, custom bundles, training | Paid |

## Free and paid bundles

Catlyn itself and everything needed to run a PIM are free and open source under GPLv3. Connectors to commercial systems are paid bundles from Vezo Labs. See [All Bundles](bundles/README.md#free-and-paid-bundles) for the full list.

| Free | Paid |
| --- | --- |
| Catlyn core, Admin UI, Product Workspace, Quill editor and the core bundles | Shopify connector |
| Cloud asset storage: Amazon S3 and Azure Blob Storage | Magento / Adobe Commerce connector |
| SSO login: Microsoft Entra ID, Okta, Google | WordPress / WooCommerce connector |
| Data quality: completeness per product, channel and language | SAP connector (S/4HANA, ECC) |
| | Oracle connector (E-Business Suite, ERP Cloud) |
| | Odoo and other ERP, commerce and marketplace connectors |
