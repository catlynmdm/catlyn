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

## `doctrine/annotations` is abandoned

`composer audit` reports `doctrine/annotations` as abandoned. The core and admin bundles still use annotation routes, so the package cannot be removed yet. CI runs the audit with `--abandoned=report`, so the package is still listed, and advisories still fail the build.

**Why open:** the routes move to PHP attributes in Step 3 (Symfony 7.4). After that the package is removed and the flag goes too.
