# Laravel Guardian

Protects a Laravel application with [Agency Firewall](https://agencyfirewall.com): the package refuses an attack as soon as it recognises one and tells the Guardian running on the same server, which bans the address on every port of the server.

```bash
composer require agencyfirewall/laravel-guardian
php artisan agency-firewall:test
```

Then turn on the rule **Attacks on Laravel** on the WAF page of your Agency Firewall dashboard.

## What it protects against

- **Livewire remote code execution** (CVE-2025-54068): a synthesizer smuggled into an update is refused (403).
- **Lifecycle and magic method calls** from the browser (`mount`, `boot`, `hydrate…`, `__construct`…): refused (403).
- **Locked properties** changed by the browser: reported.
- **Edited snapshots** (bad checksum): reported. The Guardian bans after 3 of them, since an open tab during an `APP_KEY` rotation can send one.

More protections will come in later releases.

## How it works

- Only Livewire's update route is read. Nothing else in your application changes.
- Each attack sends one small datagram to the Guardian's local socket, without waiting (about 5 µs). It holds the attack's name, the site, the visitor's address and Cloudflare's header. It never holds the request's content, cookies or session.
- Without a Guardian on the server, the package does nothing. An error in the package never changes your application's response.

## Settings

| Variable | Default | |
|---|---|---|
| `AGENCY_FIREWALL_ENABLED` | `true` | Turns the package off. |
| `AGENCY_FIREWALL_REFUSE` | `true` | `false`: report without refusing. |
| `AGENCY_FIREWALL_SOCKET` | `/run/agency-firewall-access/nginx.sock` | The Guardian's socket. |

## Requirements

PHP 8.2+, Laravel 12 or 13, behind Nginx and PHP-FPM. Livewire 3 (3.6.4 and later) or 4 for the Livewire protections.

## License

MIT.
