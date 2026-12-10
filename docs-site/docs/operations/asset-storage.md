---
title: Asset storage
description: "Store Catlyn assets, thumbnails and versions on local disk, Amazon S3 or S3-compatible storage, or Azure Blob Storage through Flysystem."
sidebar_position: 1.5
---

# Asset storage

Catlyn stores asset files, thumbnails and versions through [Flysystem](https://flysystem.thephpleague.com/). By default everything is on local disk under `public/var` and `var`. You can move asset files and thumbnails to **Amazon S3** (or any S3-compatible service) or **Azure Blob Storage** without changing anything else: the workspace, the classic admin and the API all read through the same storages.

The asset library shows an icon on each file for where it is stored: local disk, S3 or Azure.

## The storages

These are the storages to point elsewhere. Override them in `config/packages/flysystem.yaml` of your project. Each storage you list replaces the default one completely.

| Storage | Holds |
|---|---|
| `catlyn.asset.storage` | Asset source files, in the same tree as the asset folders |
| `catlyn.thumbnail.storage` | Image and video thumbnails |
| `catlyn.asset_cache.storage` | Files made from assets for the thumbnail engine (PDF pages, video frames) |
| `catlyn.version.storage` | Saved versions of objects, assets and documents |

Keep `catlyn.temp.storage` local unless every server shares it.

## Local disk

This is the default and needs no configuration.

```yaml
flysystem:
    storages:
        catlyn.asset.storage:
            local:
                directory: '%kernel.project_dir%/public/var/assets'
            visibility: public
            directory_visibility: public
```

## Amazon S3

Install the adapter:

```bash
composer require league/flysystem-aws-s3-v3
```

Define the S3 client as a service, then point the storages at a bucket. Use a prefix per storage so they can share one bucket.

```yaml
# config/services.yaml
services:
    app.s3_client:
        class: Aws\S3\S3Client
        arguments:
            -   version: latest
                region: '%env(AWS_REGION)%'
                credentials:
                    key: '%env(AWS_ACCESS_KEY_ID)%'
                    secret: '%env(AWS_SECRET_ACCESS_KEY)%'
                # for an S3-compatible service such as RustFS or Ceph:
                # endpoint: '%env(S3_ENDPOINT)%'
                # use_path_style_endpoint: true

# config/packages/flysystem.yaml
flysystem:
    storages:
        catlyn.asset.storage:
            aws:
                client: app.s3_client
                bucket: '%env(S3_BUCKET)%'
                prefix: assets
            visibility: public
        catlyn.thumbnail.storage:
            aws:
                client: app.s3_client
                bucket: '%env(S3_BUCKET)%'
                prefix: thumbnails
            visibility: public
```

Leave the credentials out to use the instance role on EC2 or ECS.

## Azure Blob Storage

Install the adapter:

```bash
composer require azure-oss/storage-blob-flysystem
```

Build the container client from a connection string and register one adapter per storage:

```yaml
# config/services.yaml
services:
    app.azure_service:
        class: AzureOss\Storage\Blob\BlobServiceClient
        factory: ['AzureOss\Storage\Blob\BlobServiceClient', 'fromConnectionString']
        arguments: ['%env(AZURE_STORAGE_CONNECTION_STRING)%']

    app.azure_container:
        class: AzureOss\Storage\Blob\BlobContainerClient
        factory: ['@app.azure_service', 'getContainerClient']
        arguments: ['%env(AZURE_STORAGE_CONTAINER)%']

    app.azure_assets:
        class: AzureOss\Storage\BlobFlysystem\AzureBlobStorageAdapter
        arguments: ['@app.azure_container', 'assets', null, 'ignore']

    app.azure_thumbnails:
        class: AzureOss\Storage\BlobFlysystem\AzureBlobStorageAdapter
        arguments: ['@app.azure_container', 'thumbnails', null, 'ignore']

# config/packages/flysystem.yaml
flysystem:
    storages:
        catlyn.asset.storage:
            service: app.azure_assets
            visibility: public
        catlyn.thumbnail.storage:
            service: app.azure_thumbnails
            visibility: public
```

Blob containers have no per-file visibility, so the adapters ignore it (`'ignore'`). Make the container public, or serve files through a CDN, if browsers load assets straight from Azure.

## The storage icon

The workspace reads the adapter behind `catlyn.asset.storage` to choose the icon. When it cannot tell (for example with your own adapter class), set it:

```yaml
catlyn_workspace:
    asset_storage: s3   # auto, local, s3, azure or other
```

## Moving existing files

Changing the configuration does not move files. Copy the asset tree to the new storage before you switch, for example with `aws s3 sync public/var/assets s3://bucket/assets` or `azcopy copy`. Then switch, and clear the thumbnails so they are generated again on the new storage.

## Testing with emulators

The CI runs the storage tests against [RustFS](https://github.com/rustfs/rustfs) (an S3-compatible server with the MinIO API) and [Azurite](https://github.com/Azure/Azurite). MinIO no longer publishes Docker images. To run the tests yourself:

```bash
docker run -d -p 9000:9000 -e RUSTFS_ACCESS_KEY=minioadmin -e RUSTFS_SECRET_KEY=minioadmin rustfs/rustfs
docker run -d -p 10000:10000 mcr.microsoft.com/azure-storage/azurite azurite-blob --blobHost 0.0.0.0 --skipApiVersionCheck

export CATLYN_TEST_ASSET_STORAGE=s3   # or azure
php packages/workspace-bundle/tests/storage-setup.php
rm -rf var/cache/test
APP_ENV=test CATLYN_TEST_DB_DSN=mysql://user:pass@127.0.0.1:3306/catlyn \
    vendor/bin/phpunit -c packages/workspace-bundle/phpunit.xml.dist --filter AssetStorage
```

Set `CATLYN_TEST_S3_ENDPOINT` or `CATLYN_TEST_AZURE_DSN` when the emulators run elsewhere.
