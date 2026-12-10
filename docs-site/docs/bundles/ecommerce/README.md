---
title: Ecommerce Bundle
description: "The Catlyn Ecommerce Bundle: product index and filters, carts, prices, pricing rules, vouchers, checkout, payment and orders on top of your Catlyn product data."
sidebar_label: Ecommerce Bundle
sidebar_position: 4
---

# Ecommerce Bundle

`catlyn/ecommerce-bundle` gives you the building blocks for a shop on top of your Catlyn product data: product index and filters, carts, prices and taxes, pricing rules and vouchers, checkout, payment and order management. You build the storefront templates; the bundle handles everything behind them.

It is based on the e-commerce framework of Pimcore 11 (`pimcore/ecommerce-framework-bundle` 1.3.5), GPLv3, and lives in its own repository: [github.com/catlynmdm/ecommerce-bundle](https://github.com/catlynmdm/ecommerce-bundle).

See it running in the [demo store](https://store.catlyn.io/), described on [Live demos](../../getting-started/live-demos.mdx).

## Status

| | |
| --- | --- |
| Version | `1.0.0-beta.1`, a pre-release |
| Requires | Catlyn 1.0, PHP 8.4 or 8.5, Symfony 7.4, Doctrine DBAL 4 |
| Licence | Free, GPLv3 |
| Packagist | Not yet. Install it from GitHub as shown below. |

It is not covered by the 1.x support dates on [Security and support](../../support.mdx) until it has a stable release.

## Install

Until the bundle is on Packagist, add its GitHub repository to your project's `composer.json`:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/catlynmdm/ecommerce-bundle" }
]
```

Then require and install it:

```bash
composer require catlyn/ecommerce-bundle:^1.0@beta
bin/console catlyn:bundle:install CatlynEcommerceBundle
```

With the Catlyn Docker setup, run both commands with `docker compose exec php`.

The installer adds the order, voucher, tax class and filter definition classes, the field collections the bundle needs, its tables, translations and permissions. Your product and category classes stay your own: make them extend `Catlyn\EcommerceBundle\Model\AbstractProduct` and `AbstractCategory`, or implement the interfaces.

## Configure

Settings live under the `catlyn_ecommerce` key, for example in `config/packages/ecommerce.yaml`. `bin/console config:dump-reference catlyn_ecommerce` prints every option.

For development and demo shops, the bundle has a `TestPayment` provider: it moves no money and sends the customer straight back to the shop. Use a real payment provider in a live shop.

## Coming from Pimcore

Code written for `pimcore/ecommerce-framework-bundle` 1.x keeps working. The old class names are aliases of the new `Catlyn\EcommerceBundle\*` classes, the `pimcore_ecommerce_framework` configuration key is still read (with a deprecation notice), and the table names are unchanged.

## Reference

The full documentation is in the bundle's repository:

- [README](https://github.com/catlynmdm/ecommerce-bundle#readme): install, configure, coming from Pimcore
- [Documentation](https://github.com/catlynmdm/ecommerce-bundle/tree/main/doc): architecture, index and filter service, prices, cart, checkout, payment, orders, tracking and events
- [Changelog](https://github.com/catlynmdm/ecommerce-bundle/blob/main/CHANGELOG.md)
