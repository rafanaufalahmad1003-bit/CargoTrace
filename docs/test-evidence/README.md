# Test evidence

![PHPUnit run — 36 passed, 116 assertions](phpunit-run.png)

`phpunit-output.txt` is the captured console output of the automated test suite on this machine:

| Metric | Value |
|---|---|
| Date | 2026-12-08 16:07 (SEAST) |
| PHP | 8.1.25 (XAMPP, Windows) |
| PHPUnit | 10.5.67 |
| Command | `php artisan test` |
| Database | SQLite `:memory:` (configured in `phpunit.xml`) |
| Result | **36 passed, 116 assertions, 0 failed** |

## Breakdown by suite

| Suite | Tests | Covers |
|---|---:|---|
| `tests/Unit/DomainTest.php` | 3 | Forward-only lifecycle transitions, terminal `DELIVERED` |
| `tests/Unit/EtaServiceTest.php` | 6 | Severity bands (0–6/6–24/>24 h), lane-threshold breach, delivered-precedence |
| `tests/Feature/ApiAuthTest.php` | 6 | API login success/failure, deactivated account, `401`, customer-only register, logout revocation |
| `tests/Feature/ShipmentApiTest.php` | 11 | Customer scoping (`403`), creation + validation, lifecycle advance, tracking ordering, exception lifecycle, lane-threshold RBAC |
| `tests/Feature/WebSmokeTest.php` | 10 | Guest redirects, login page, per-role dashboard/shipment/admin pages, `403`/`404`, API docs page, notifications |

## Reproduce locally

```bash
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate    # required — tests use the app key from .env
php artisan test
```

The suite never touches the demo database: `phpunit.xml` pins `DB_CONNECTION=sqlite` and
`DB_DATABASE=:memory:`, so every run starts from an empty schema and fresh factories.
