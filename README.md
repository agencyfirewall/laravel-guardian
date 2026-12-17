<p align="center"><img src="art/banner.png" alt="Laravel Guardian: the open source firewall and WAF for Laravel" width="100%"></p>

# Laravel Guardian

[![Latest version](https://img.shields.io/packagist/v/agencyfirewall/laravel-guardian)](https://packagist.org/packages/agencyfirewall/laravel-guardian)
[![Tests](https://img.shields.io/github/actions/workflow/status/agencyfirewall/laravel-guardian/test.yml?branch=main&label=tests)](https://github.com/agencyfirewall/laravel-guardian/actions/workflows/test.yml)
[![PHP version](https://img.shields.io/packagist/dependency-v/agencyfirewall/laravel-guardian/php)](https://packagist.org/packages/agencyfirewall/laravel-guardian)
[![License](https://img.shields.io/packagist/l/agencyfirewall/laravel-guardian)](LICENSE)

**A web application firewall (WAF) inside your Laravel app.** It stops attacks before they reach your code, with no proxy, no service and no configuration.

```bash
composer require agencyfirewall/laravel-guardian
```

## What it blocks

- Livewire remote code execution (CVE-2025-54068)
- Livewire methods called from the browser that should never be
- Livewire locked properties and snapshots tampered with
- More to come…

## Even stronger with Agency Firewall

Paired with the [Agency Firewall](https://agencyfirewall.com) server firewall, every attacker it catches is banned from the whole server, on every port.

## License

MIT
