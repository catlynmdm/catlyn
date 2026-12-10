---
title: Upgrading
description: "Upgrade Catlyn: moving to 1.0.0 with PHP 8.4/8.5, Symfony 7.4 LTS and DBAL 4, updates within 1.x, and replacing the old workspace bundle."
sidebar_position: 2
---

# Upgrading

## To 1.0.0

Catlyn 1.0.0 moves the platform from the beta's versions to current long-term supported ones:

| | 1.0.0-beta.1 | 1.0.0 |
| --- | --- | --- |
| PHP | 8.1 to 8.3 | 8.4 or 8.5 (8.5 recommended) |
| Symfony | 6.4 | 7.4 LTS |
| Doctrine DBAL | 3 | 4 |
| MySQL | 8.0 or later | 8.4 LTS or 9.7 LTS |
| MariaDB | 10.3 or later | 11.4 LTS, 11.8 LTS or 12.3 LTS |

It also converts the remaining `utf8mb3` columns to `utf8mb4`, so keys, file names and paths can hold emoji. This migration rewrites the element tables: **take a backup first**, and time it on a copy of your production database.

The step-by-step guide, including rolling back and the changes project code may need, is [UPGRADE.md](https://github.com/catlynmdm/catlyn/blob/main/UPGRADE.md) in the repository.

## Within 1.x

1. Read the release notes on the [Releases](/releases) page.
2. Update the code and run `composer update`.
3. Run the migrations and clear the cache, as in [Deployment](./deployment.md#on-every-deploy).
4. Restart the workers.

## From the old workspace bundle

Projects that used `vezo/pim-workspace-bundle` swap it for `catlyn/workspace-bundle`. The migration renames the tables and permissions and keeps the data. The steps are in the [Product Workspace bundle reference](/docs/bundles/workspace/#upgrading-from-vezopim-workspace-bundle).
