# Security Policy

**PLEASE DON'T DISCLOSE SECURITY-RELATED ISSUES PUBLICLY, [SEE BELOW](#reporting-a-vulnerability).**

## Reporting a Vulnerability

Laravel Guardian is a security package, so we take every report seriously. If you find a vulnerability, or a way around one of its protections, please report it privately through GitHub: **[report a vulnerability](https://github.com/agencyfirewall/laravel-guardian/security/advisories/new)**.

We answer within a few days and credit you in the release notes, unless you prefer otherwise. Only the latest release receives security fixes.

## Verifying a release

Since v1.0.1, each release ships the package's archive with a signed GitHub attestation. To check that an archive was built by this repository's CI:

```bash
gh attestation verify laravel-guardian-v1.0.1.zip --repo agencyfirewall/laravel-guardian
```
