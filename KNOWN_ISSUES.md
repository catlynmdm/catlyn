# Known issues

Problems we know about that are not fixed yet. Each entry says why it is still open.

## Security advisories inherited from upstream

Catlyn 1.0 is based on Pimcore 11.5.14.1. These 13 advisories published against our upstream base are not fixed in Catlyn yet:

| Advisory | CVE | Package | Issue |
| --- | --- | --- | --- |
| PKSA-6dhb-gq75-qpgr | CVE-2026-11407 | `pimcore/pimcore` | Pimcore CMS Twig Sandbox Bypass via SecurityPolicy checkMethodAllowed |
| PKSA-882j-k212-wjbf | CVE-2026-45162 | `pimcore/pimcore` | Pimcore has Unsafe PHP Deserialization in Multiple Locations Without allowed_classes Restriction |
| PKSA-8x4n-f9v2-4s1d | CVE-2026-27461 | `pimcore/pimcore` | Pimcore vulnerable to SQL injection via unsanitized filter value in Dependency Dao RLIKE clause |
| PKSA-fpxc-s2d8-24zv | CVE-2026-55072 | `pimcore/pimcore` | Pimcore: ClassDefinition UID regex missing end anchor allows SQL injection via Block.php unquoted table name |
| PKSA-kkjc-bw16-f3kq | CVE-2026-55220 | `pimcore/pimcore` | Pimcore Hotspotimage getDataFromResource() unrestricted Serialize::unserialize over object-store column (PHP Object Injection, CWE-502) |
| PKSA-kp19-xmdp-rvyj | CVE-2026-44739 | `pimcore/pimcore` | Pimcore Vulnerable to SQL Injection in Custom Reports Column Configuration |
| PKSA-pmf2-z78s-582m | CVE-2026-55416 | `pimcore/pimcore` | Pimcore: SQL Injection in Custom Reports via Malicious Report Configuration |
| PKSA-v29g-sqpm-mznn | CVE-2026-44741 | `pimcore/admin-ui-classic-bundle` | Pimcore Admin Classic Bundle Vulnerable to SQL Injection in Translation Grid Date Filter via Unsanitized Property Parameter |
| PKSA-v5bg-33q7-q8zj | CVE-2026-45703 | `pimcore/pimcore` | Pimcore has a WordExport Authorization Bypass for Unauthorized Document Export |
| PKSA-vd5r-2gyh-m6cc | CVE-2026-45704 | `pimcore/pimcore` | Pimcore has a CustomReports Share Bypass |
| PKSA-vgg9-cbdg-s4xt | CVE-2026-55634 | `pimcore/pimcore` | Pimcore Vulnerable to Remote Code Execution via DataObject Class-Definition Field Name |
| PKSA-vp19-ydt7-tws9 | CVE-2026-5394 | `pimcore/pimcore` | Pimcore Platform - SQL Injection in DataObject composite index handling during class definition import/save |
| PKSA-y4yc-6g1b-qfqz | CVE-2026-45260 | `pimcore/pimcore` | Pimcore: Missing Authorization in WebDAV MOVE via unchecked asset move handling |

CI checks Packagist for new advisories against our upstream base (`.github/scripts/upstream_advisories.py`) and fails when one is not listed in `.github/upstream-advisories.txt`.

**Why open:** the fixes were not released as open source for the 11.x line. They will be fixed in a separate security track, before the LTS promise is published (see [docs/upgrade-plan.md](docs/upgrade-plan.md), section 3).

## Workflow transitions without `options` break the container build

A workflow transition configured without an `options` key stops the container from compiling, with `Undefined array key "options"` in `CoreBundle/src/DependencyInjection/Compiler/WorkflowPass.php`. As a workaround, give every transition an `options` block, for example `options: { label: 'Submit' }`.

**Why open:** this is an upstream bug, found while writing the workflow tests in Step 1 of the upgrade. It needs a fix in the config tree (a default for `options`), which is a behaviour change. It will get its own commit, not one mixed into the upgrade steps.

## Twig sandbox uses the deprecated `enableSandbox()` / `disableSandbox()`

`Catlyn\Mail` and the class-definition `Text` layout render user-supplied Twig templates by switching the sandbox on and off on the main Twig environment. Twig 3.29 deprecated this in favour of `Twig\Sandbox\Sandbox`, which needs its own Twig environment with only the allowed extensions loaded.

**Why open:** moving to `Twig\Sandbox\Sandbox` changes what those templates can call, and it is linked to the upstream Twig sandbox bypass advisory (CVE-2026-11407) listed above. It will be done in the security track. The deprecation does not block Symfony 7.4. It only becomes a break with Twig 4.

## Database connections run with an empty `sql_mode`

`CoreBundle/config/catlyn/default.yaml` runs `SET sql_mode = ''` on every connection, as upstream did. This turns off strict mode and `ONLY_FULL_GROUP_BY`. With MySQL 9.7's default modes, 187 of the 607 core tests fail. There are three causes:

- the `Consent` field writes `''` into an integer column (117 of the errors, because the test class has a consent field)
- `ONLY_FULL_GROUP_BY` violations in `DataObject/Concrete/Dao/InheritanceHelper.php`, `DataObject/Concrete/Dao.php`, `DataObject/Objectbrick/Data/Dao.php`, `Element/Service.php` and the simple backend search controller
- a NULL `parentId` insert in three tests

**Why open:** turning strict mode on changes behaviour: values that are silently truncated or converted today would become errors. It needs those fixes first, then a release note, so it is not part of the DBAL upgrade.

## Path and key columns use 3-byte `utf8` (utf8mb3)

The `path`, `key`, `filename` and `cpath` columns of `assets`, `documents`, `objects`, `properties`, the `users_workspaces_*` tables and `search_backend_data`, and the SEO `http_error_log.uri` column, are `CHARACTER SET utf8`. Every other column is utf8mb4. Element keys and paths therefore cannot hold 4-byte characters such as emoji. MySQL 9.7 and MariaDB 12.3 still support utf8mb3, but MySQL has deprecated it.

**Why open:** these columns are sized so their unique indexes fit InnoDB's 3072-byte key limit. For example, `assets.path` (765) plus `filename` (255) is 3060 bytes in utf8mb3 and 4080 bytes in utf8mb4, so a plain `CONVERT TO utf8mb4` fails. Moving them needs a schema change: a hash column for uniqueness, or shorter columns. That is a decision for the product, and the migration has to run on large tables.
