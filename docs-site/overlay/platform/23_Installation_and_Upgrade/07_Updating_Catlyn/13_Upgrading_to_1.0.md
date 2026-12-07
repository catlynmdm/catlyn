# Upgrading from 1.0.0-beta.1 to 1.0.0

Catlyn 1.0.0 moves the platform from the beta's versions to current, long-term supported ones:

| | Before | Now |
| --- | --- | --- |
| PHP | 8.1 to 8.3 | 8.4 or 8.5 (8.5 recommended) |
| Symfony | 6.4 | 7.4 LTS |
| Doctrine DBAL | 3 | 4 |
| MySQL | 8.0 or later | 8.4 LTS or 9.7 LTS |
| MariaDB | 10.3 or later | 11.4 LTS, 11.8 LTS or 12.3 LTS |

It also converts the remaining `utf8mb3` columns to `utf8mb4`, so element keys, filenames and paths can hold emoji. That is a database migration that rewrites the element tables: take a backup first and time it on a copy of your production database.

The full guide, with the steps, the database migration, rolling back and the changes for project code, is [UPGRADE.md](https://github.com/catlynmdm/catlyn/blob/main/UPGRADE.md) in the repository. See also the [System Requirements](../01_System_Requirements.md).
