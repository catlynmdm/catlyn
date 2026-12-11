# Known issues

Problems we know about that are not fixed yet. Each entry says why it is still open.

There are no open issues right now. Report a new bug in the [issue tracker](https://github.com/catlynmdm/catlyn/issues), and a security problem privately as described in [SECURITY.md](SECURITY.md).

## Security advisories inherited from upstream

Catlyn 1.0 is based on Pimcore 11.5.14.1. CI checks Packagist for advisories against that base (`.github/scripts/upstream_advisories.py`) and fails when one is in neither `.github/upstream-advisories.txt` (open) nor `.github/upstream-advisories-not-affected.txt` (fixed).

**No advisory is open.** The upstream fixes were not released as open source for the 11.x line, so Catlyn has its own fixes.

### Fixed in Catlyn 1.0.3

| Advisory | CVE | Issue | How Catlyn fixes it |
| --- | --- | --- | --- |
| PKSA-8x4n-f9v2-4s1d | CVE-2026-27461 | SQL injection via the filter value in the dependency DAO | Filter value, element type and id are bound parameters (`models/Dependency/Dao.php`) |
| PKSA-fpxc-s2d8-24zv | CVE-2026-55072 | Class definition ID regex without end anchor, unquoted table name in Block | Anchored ID, name and inheritance checks; Block quotes table names and casts ids |
| PKSA-vp19-ydt7-tws9 | CVE-2026-5394 | SQL injection in composite index handling | Index keys and columns are validated on save and import and quoted in the DDL |
| PKSA-kp19-xmdp-rvyj | CVE-2026-44739 | SQL injection in custom report column configuration | Report columns are quoted one by one; limit and offset are integers |
| PKSA-pmf2-z78s-582m | CVE-2026-55416 | SQL injection via a malicious custom report configuration | Report SQL fragments are rejected if they contain comments, `;`, data changes or file access outside quoted strings |
| PKSA-v29g-sqpm-mznn | CVE-2026-44741 | SQL injection in the translation grid date filter | Filters only apply to a whitelist of columns, which are quoted |
| PKSA-882j-k212-wjbf | CVE-2026-45162 | `unserialize()` without `allowed_classes` in several places | Every call restricts its classes; `Serialize::unserialize()` restores no objects by default and element data uses `Serialize::unserializeTrusted()` |
| PKSA-7vhb-mgbj-cjq3 | CVE-2026-58401 | `unserialize()` of the session token in `Authentication` | Explicit list of token, user and model classes |
| PKSA-kkjc-bw16-f3kq | CVE-2026-55220 | Hotspotimage unserializes stored data without restriction | Trusted classes only; the sibling field types are fixed too |
| PKSA-vgg9-cbdg-s4xt | CVE-2026-55634 | Code execution via a class-definition field name | Field, class, brick and collection names must be plain identifiers; titles and descriptions are escaped in generated code |
| PKSA-3zv5-qbmw-1nc9 | CVE-2026-134029 | Blind SSRF when inlining email stylesheets | Only local stylesheets under the web root are inlined; nothing is fetched over HTTP |
| PKSA-6dhb-gq75-qpgr | CVE-2026-11407 | Twig sandbox bypass | Emails and Text layouts render in their own `Twig\Sandbox\Sandbox` with an allow-list policy |
| PKSA-wppt-37hm-82b9 | CVE-2026-115898 | Twig injection in the password-reset email | Password-reset and invitation mails are not rendered as Twig; links come from the configured main domain |
| PKSA-v5bg-33q7-q8zj | CVE-2026-45703 | WordExport authorization bypass | Export skips elements the user cannot view; XLIFF import needs save/publish |
| PKSA-vd5r-2gyh-m6cc | CVE-2026-45704 | Custom reports share bypass | Every report endpoint checks sharing; CSV exports belong to the user who made them |
| PKSA-y4yc-6g1b-qfqz | CVE-2026-45260 | Missing authorization in WebDAV MOVE | Move, rename, overwrite and delete check the user's permissions first |

Several fixes change behaviour, for example what Twig in emails can call. See the 1.0.x section of [UPGRADE.md](UPGRADE.md).

### Advisories that match our base by version but were already fixed

Packagist lists these as affecting 11.5.14.1, because their version ranges are written without separators (for example `<=12.3<=11.5.13`). The GitHub advisories give the real fixed versions, and we checked each fix in our code on 2026-12-10:

| Advisory | CVE | Fixed upstream in | Where the fix is in Catlyn |
| --- | --- | --- | --- |
| PKSA-88th-p7sv-k9g4 | CVE-2026-23494 | 11.5.14 ([pimcore#18893](https://github.com/pimcore/pimcore/pull/18893)) | `StaticRoutesBundle/src/Controller/SettingsController.php`: `checkPermission('routes')` runs before the listing |
| PKSA-9ss4-dj21-s7vh | CVE-2026-23493 | 11.5.14 ([002ec7d](https://github.com/pimcore/pimcore/commit/002ec7d5f84973819236796e5b314703b58e8601)) | Migration `Version20251217000100` drops the cookie, POST and server columns; `SeoBundle` writes only the URI and GET parameters |
| PKSA-hpvp-zv9c-rrr4 | CVE-2026-23492 | 11.5.14 ([25ad867](https://github.com/pimcore/pimcore/commit/25ad8674886f2b938243cbe13e33e204a2e35cc3)) | `SimpleBackendSearchBundle/src/Controller/SearchController.php` strips SQL comments and catches syntax errors |
| PKSA-jxkv-3v6v-4yn3 | CVE-2024-29197 | 11.1.6.1 and 11.2.2 ([3ae43fb](https://github.com/pimcore/pimcore/commit/3ae43fb1065f9eb62ad2f542b883858d36d57e53)) | `CoreBundle/src/EventListener/Frontend/ElementListener.php` denies unpublished documents without a user |
| PKSA-nx96-fm8s-mdqg | CVE-2026-23495 | admin-ui-classic-bundle 1.7.16 ([9809594](https://github.com/pimcore/admin-ui-classic-bundle/commit/98095949fbeaf11cdf4cadb2989d7454e1b88909)) | `admin-ui-classic-bundle/src/Controller/Admin/SettingsController.php`: `checkPermission('predefined_properties')` runs before the listing |

## Fixed in Catlyn 1.0.3

- **Workflow transitions without `options`** no longer break the container build; they get default options.
- **Database connections now use the server's strict `sql_mode`** instead of an empty one. The causes found with strict mode are fixed. See UPGRADE.md for the change and how to opt out for a while.
- **The Twig sandbox** no longer uses the deprecated `enableSandbox()` / `disableSandbox()`.
