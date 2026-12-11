# Security Policy

## Supported Versions

| Version | Status | Bug fixes until | Security fixes until (end of life) |
| --- | --- | --- | --- |
| 1.x (LTS) | Current | 31 December 2030 | 31 December 2030 |

- Fixes are released as patch versions of the latest 1.x release. Stay on the latest 1.x
  release to receive them.
- After the end-of-life date a version gets no more fixes, including security fixes. Plan the
  upgrade to the next major version before then.
- Free community support happens in the
  [issue tracker](https://github.com/catlynmdm/catlyn/issues). Commercial support with response
  times is available from [Vezo Labs](https://catlyn.io/#contact).

## Reporting a Vulnerability

If you think that you have found a security issue,
don't use the bug tracker and don't publish it publicly.
Report it privately via a
[GitHub private vulnerability report](https://github.com/catlynmdm/catlyn/security/advisories/new).

We acknowledge receipt within 72 hours and keep you informed until a fix is
released. Please give us reasonable time to publish a patch before disclosing
the issue publicly.

Where the EU Cyber Resilience Act applies, we may be required to report actively
exploited vulnerabilities to the competent authorities. This does not replace the
coordinated disclosure process described here.

## Resolving Process

Every submitted security issue is handled with top priority by following these
steps:

1. Confirm the vulnerability
2. Determine the severity
3. Contact the reporter
4. Work on a patch
5. Get a CVE identification number (may be done by the reporter or a security service provider)
6. Review the patch
7. Tag a new release for supported versions
8. Publish a security announcement

## Known Issues

Since Catlyn 1.0.3, no known security advisory against its upstream base is open.
[KNOWN_ISSUES.md](KNOWN_ISSUES.md) lists each advisory with its CVE number and the fix.
CI checks for new upstream advisories on every change; a new one is fixed in a 1.x
patch release.
