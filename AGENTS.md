<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

---

# ReliefLink project environment notes

Toolchain paths on this machine (none are on PATH except PHP):

- PHP CLI 8.4: `php` (C:\php — php.ini was repaired to enable pgsql extensions)
- Composer: `php /c/laragon/bin/composer/composer.phar ...`
- Node/npm v22: prefix commands with `export PATH="/c/laragon/bin/nodejs/node-v22:$PATH"`
- PostgreSQL 18 runs as Windows service `postgresql-x64-18` on port 5432;
  local connections use trust auth (no password). Backup password: `postgres`.
  Database: `relieflink`.

## Apache deployment (production-like demo environment)

- Runs at http://localhost:8081 via Laragon's Apache + mod_php on the project's own
  PHP 8.4 (C:/php — NOT Laragon's bundled 8.3, which is too old for the dependencies).
- Start: `C:\Users\User\Desktop\Capstone\start-relieflink-apache.bat`
- Vhost: `C:/laragon/etc/apache2/sites-enabled/relieflink.conf`; mod_php.conf is
  rewired to C:/php — do NOT switch PHP versions in the Laragon UI (it regenerates the file).
- CAUTION: Laragon copies PHP core dlls into Apache's bin; the 8.4 copies are already
  in place. If PHP ever misreports its version under Apache, that copy is why.

## Common commands

- Dev server: `php artisan serve --port=8000`
- Feature tests (PHPUnit, TC01-TC10): `php artisan test`
- Browser tests (Playwright, needs dev server running): `npx playwright test`
- Telescope dashboard: http://localhost:8000/telescope (local env only)
- Reset DB with demo data: `php artisan migrate:fresh --seed`

## Seeded accounts (all passwords: password)

admin@relieflink.test, requester1..3@relieflink.test,
provider1..2@relieflink.test (VERIFIED), provider3@relieflink.test (PENDING)

## Schema deviations from the original proposal (document in final report)

1. Added `categories` table (category_id, name, is_active) — required by FR11.
   aid_requests.category_id is a FK to it instead of a plain varchar.
2. commitments has per-status timestamps (in_transit_at, delivered_at, cancelled_at)
   in addition to committed_at — required by FR8.
3. Request status set includes REMOVED for admin moderation (FR10).
