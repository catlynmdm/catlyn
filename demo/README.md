# Catlyn demo store

A computer store for trying Catlyn: 99 products in 13 categories, 44 variants, and real product photos.

The data is original. Brands, product names, descriptions and EANs are fictional. The EANs use the GS1 range 20–29, which is reserved for internal use, so they never collide with real products. The photos are public domain (CC0 or Public Domain Mark), see [data/CREDITS.md](data/CREDITS.md).

## Install

After `vendor/bin/catlyn-install`:

```bash
bin/console catlyn:bundle:install CatlynWorkspaceBundle   # skip if already installed
bin/console app:demo:install
```

The command:

- adds `salePrice`, `gallery`, `tags` and `size` to the Product class if they are missing
- enables variants and inheritance
- sets up the workspace grid
- creates the category tree under `/Categories`, products under `/Products`, and photos under `/Demo/Photos`
- sets completeness rules for two channels, *Web shop* and *Print catalogue*, and calculates the scores
- puts every product in a place of the *Product review* workflow (draft, in review, approved, live)

Run it again to reset the demo data. It updates the existing objects in place.

## Real products from Open Icecat

To try Catlyn with real products (names, EANs, photos and full specifications), import them from [Open Icecat](https://icecat.biz):

```bash
bin/console app:icecat:import                          # 500 products, using Icecat's public test account
ICECAT_USERNAME=<your user> bin/console app:icecat:import --limit=1000
```

The import starts from a few current products (phones, tablets, monitors, printers, routers, SSDs, headsets) and follows their related products and accessories. Products go to `/Icecat/Products`, categories to `/Categories/Icecat`, and photos to `/Icecat/Photos`. Run it again to update them.

Nothing from Icecat is stored in this repository: every installation fetches the data itself. For your own use, register a free Open Icecat account and pass it with `--username` or `ICECAT_USERNAME`. The data is licensed under the [Open Icecat licence](https://iceclog.com/open-content-license-opl/). Products whose brand does not publish its content openly are skipped.

## Files

| Path | What it is |
| --- | --- |
| `data/catalog.json` | Categories, products and variants |
| `data/photos/` | Product photos, resized to at most 1000 px |
| `data/CREDITS.md` | Source and licence of each photo |
| `src/Command/DemoInstallCommand.php` | `app:demo:install` |
| `src/Command/IcecatImportCommand.php` | `app:icecat:import` |
| `config/product_workflow.yaml` | The review workflow; the demo app has it in `config/packages/` |
| `src/Catalog/ProductClassExtender.php` | Adds the demo fields to the Product class |
