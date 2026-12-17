# Laravel Guardian

**Protect your Laravel application from known attacks, in one command.** Free and open source.

```bash
composer require agencyfirewall/laravel-guardian
```

Attacks are refused on the spot. With [Agency Firewall](https://agencyfirewall.com) on the server, the attacker is also banned from the whole server.

## What it protects

- Livewire remote code execution (CVE-2025-54068)
- Livewire methods called from the browser that should never be
- Livewire locked properties and snapshots tampered with

Each protection turns on by itself when your application uses what it protects. More protections are coming.

## License

MIT
