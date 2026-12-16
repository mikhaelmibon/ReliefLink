# ReliefLink

A web-based flood relief aid coordination system for Malaysia, built as a
capstone project (IMS568, UiTM). ReliefLink connects flood-affected communities
with relief providers in a single structured platform, replacing the fragmented
coordination that currently happens through chat groups, viral posts and shared
spreadsheets.

## What it does

- **Aid requesters** post structured requests (what, how much, how urgent, where),
  edit or withdraw them while open, and confirm when aid arrives.
- **Relief providers** browse and filter open requests, commit to fulfilling them,
  and update delivery status as aid moves. Providers must be verified by an
  administrator before they can commit.
- **Administrators** verify provider accounts, moderate fraudulent or duplicate
  requests, manage aid categories and review impact reports.

Every request follows a tracked lifecycle — `OPEN → COMMITTED → FULFILLED` —
with timestamps at each step, so there is always a shared, auditable record of
who needs what, who committed to provide it, and whether it arrived.

## Tech stack

- **Laravel** (PHP) with Blade templates, HTML and CSS — no frontend build step
- **PostgreSQL** with foreign keys, check constraints and a partial unique index
  enforcing lifecycle and integrity rules at the database level
- **PHPUnit** feature tests and **Playwright** browser tests (43 scenarios)

## Local setup

1. Clone this repository
2. `composer install`
3. Copy `.env.example` to `.env` and configure your PostgreSQL connection
4. `php artisan key:generate`
5. `php artisan migrate:fresh --seed` — creates the schema and synthetic demo data
6. `php artisan serve` — the app runs at http://localhost:8000

Seeded demo accounts (password `password` for all):

| Role | Email |
|---|---|
| Administrator | admin@relieflink.test |
| Requester | requester1@relieflink.test |
| Provider (verified) | provider1@relieflink.test |
| Provider (pending verification) | provider3@relieflink.test |

## Running the tests

- Feature tests: `php artisan test`
- Browser tests (dev server must be running): `npx playwright test`

All test data is synthetic in line with the project's data ethics requirement;
no real personal or organisational data is used.
