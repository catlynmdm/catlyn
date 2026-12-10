# Known issues

Problems we know about that are not fixed yet. Each entry says why it is still open.

## Security advisories inherited from upstream

Catlyn 1.0 is based on Pimcore 11.5.14.1. These 15 advisories published against our upstream base are not fixed in Catlyn yet:

| Advisory | CVE | Package | Issue |
| --- | --- | --- | --- |
| PKSA-3zv5-qbmw-1nc9 | CVE-2026-134029 | `pimcore/pimcore` | Blind SSRF via email test-send CSS `<link>` fetch (CWE-918). `Helper\Mail` fetches every stylesheet `<link>` in an email over HTTP to inline it. |
| PKSA-6dhb-gq75-qpgr | CVE-2026-11407 | `pimcore/pimcore` | Pimcore CMS Twig Sandbox Bypass via SecurityPolicy checkMethodAllowed |
| PKSA-7vhb-mgbj-cjq3 | CVE-2026-58401 | `pimcore/pimcore` | (Incomplete patch) Unsafe PHP deserialization in `lib/Tool/Authentication.php`, left over after the CVE-2026-45162 fix: the session token is unserialized without `allowed_classes`. |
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

CI checks Packagist for new advisories against our upstream base (`.github/scripts/upstream_advisories.py`) and fails when one is in neither `.github/upstream-advisories.txt` (open, listed above) nor `.github/upstream-advisories-not-affected.txt` (fixed, listed below).

### Advisories that match our base by version but are fixed in our code

Packagist lists these as affecting 11.5.14.1, because their version ranges are written without separators (for example `<=12.3<=11.5.13`). The GitHub advisories give the real fixed versions, and we checked each fix in our code on 2026-12-10:

| Advisory | CVE | Fixed upstream in | Where the fix is in Catlyn |
| --- | --- | --- | --- |
| PKSA-88th-p7sv-k9g4 | CVE-2026-23494 | 11.5.14 ([pimcore#18893](https://github.com/pimcore/pimcore/pull/18893)) | `StaticRoutesBundle/src/Controller/SettingsController.php`: `checkPermission('routes')` runs before the listing |
| PKSA-9ss4-dj21-s7vh | CVE-2026-23493 | 11.5.14 ([002ec7d](https://github.com/pimcore/pimcore/commit/002ec7d5f84973819236796e5b314703b58e8601)) | Migration `Version20251217000100` drops the cookie, POST and server columns; `SeoBundle` writes only the URI and GET parameters |
| PKSA-hpvp-zv9c-rrr4 | CVE-2026-23492 | 11.5.14 ([25ad867](https://github.com/pimcore/pimcore/commit/25ad8674886f2b938243cbe13e33e204a2e35cc3)) | `SimpleBackendSearchBundle/src/Controller/SearchController.php` strips SQL comments and catches syntax errors |
| PKSA-jxkv-3v6v-4yn3 | CVE-2024-29197 | 11.1.6.1 and 11.2.2 ([3ae43fb](https://github.com/pimcore/pimcore/commit/3ae43fb1065f9eb62ad2f542b883858d36d57e53)) | `CoreBundle/src/EventListener/Frontend/ElementListener.php` denies unpublished documents without a user |
| PKSA-nx96-fm8s-mdqg | CVE-2026-23495 | admin-ui-classic-bundle 1.7.16 ([9809594](https://github.com/pimcore/admin-ui-classic-bundle/commit/98095949fbeaf11cdf4cadb2989d7454e1b88909)) | `admin-ui-classic-bundle/src/Controller/Admin/SettingsController.php`: `checkPermission('predefined_properties')` runs before the listing |

**Why open:** the fixes were not released as open source for the 11.x line. They will be fixed in a separate security track and released as 1.x patch releases. Catlyn 1.x is a long-term support line until 31 December 2030 (see [SECURITY.md](SECURITY.md)).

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
