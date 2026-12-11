# Laravel Order Management

[![CI](https://github.com/fazal-urrehman/laravel-order-management/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/fazal-urrehman/laravel-order-management/actions/workflows/tests.yml)

<!-- FAZAL-VISUALS-START -->

![Project overview](docs/portfolio-visuals/cover.png)

![Conceptual architecture diagram](docs/portfolio-visuals/architecture.png)

<!-- FAZAL-VISUALS-END -->

**PHP 8.4 · Laravel 13 · MySQL 8.4**

An AI-assisted independent portfolio project demonstrating transactional business logic for a small order-processing backend. It is a local operator CLI, not a public API or production storefront.

## Domain model

```mermaid
 erDiagram
 PRODUCTS ||--o{ ORDER_ITEMS : supplies
 ORDERS ||--|{ ORDER_ITEMS : contains
 ORDERS ||--|{ ORDER_EVENTS : records
```

| Operation | Rule |
|---|---|
| Place | Validate unique SKUs and quantities; lock products; derive totals from stored prices; reserve stock atomically. |
| Fulfill | Only placed orders can be fulfilled; no further stock deduction. |
| Cancel | Only placed orders can be cancelled; restore reserved stock once. |
| Audit | Record each actual state transition in the same transaction. |

Prices are integer cents (single demo currency), captured on each line. Product rows are locked in sorted SKU order; the order row serializes status changes. A transaction rolls back if any part of the operation fails. Repeating a terminal status is a no-op; placing a new order is not idempotent. Concurrent stress testing is not included.

## Run locally

Requirements: PHP 8.4+ with PDO MySQL, Composer, MySQL 8.4. Create a dedicated empty `order_management` database and configure `.env` with a restricted database user. Do not use a production database.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan orders:seed-demo
php artisan orders:place examples/order.json
php artisan orders:show 1
php artisan orders:status 1 cancelled
```

Use the actual ID printed by `orders:place`. Demo seeding does not reset existing products. Fulfillment: `php artisan orders:status 1 fulfilled` (use a different placed order if the first was cancelled).

## Verification

```sh
php checks/domain.php
```

For integration tests, configure `DB_DATABASE=order_management_test` and a dedicated disposable MySQL database. The tests use `RefreshDatabase` and reject databases not ending in `_test`. Run `vendor/bin/phpunit` (Windows: `vendor\bin\phpunit.bat`). GitHub Actions provisions a separate MySQL container and runs both suites.

Coverage: line validation, status rules, order totals, price snapshots, insufficient stock, cancellation, repeated cancellation, forbidden transitions and rollback after an injected failure. Inspect [CI results](https://github.com/fazal-urrehman/laravel-order-management/actions) for actual runtime status.

Scope: no checkout payments, customer authentication, public endpoints, shipping or concurrent load tests. This is a backend domain demonstration, not a production-ready system.

**Fazal ur Rehman** · [Developer profile](https://github.com/fazal-urrehman)
