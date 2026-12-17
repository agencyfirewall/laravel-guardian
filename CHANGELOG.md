# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## v1.0.1 - 2026-12-17

- Signed releases: each release now ships the package's archive with a GitHub attestation (Sigstore).
- New README.
- Code style and static analysis fixes, with no change in behaviour.

## v1.0.0 - 2026-12-17

First release.

- Blocks Livewire remote code execution (CVE-2025-54068): an update that smuggles one of Livewire's own synthesizers is refused with a 403.
- Blocks Livewire lifecycle and magic methods called from the browser.
- Detects Livewire locked properties and snapshots tampered with.
- Works on its own, behind PHP-FPM, Apache, Octane, FrankenPHP or RoadRunner; with the [Agency Firewall](https://agencyfirewall.com) Guardian on the server, the attacker's address is also banned.
- `php artisan agency-firewall:test` checks the connection to the Guardian.
- PHP 8.2+, Laravel 12 and 13, Livewire 3 and 4.
