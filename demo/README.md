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

Run it again to reset the demo data. It updates the existing objects in place.

## Files

| Path | What it is |
| --- | --- |
| `data/catalog.json` | Categories, products and variants |
| `data/photos/` | Product photos, resized to at most 1000 px |
| `data/CREDITS.md` | Source and licence of each photo |
| `src/Command/DemoInstallCommand.php` | `app:demo:install` |
| `src/Catalog/ProductClassExtender.php` | Adds the demo fields to the Product class |
