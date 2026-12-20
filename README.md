# MovieChimbo

A Laravel 13 store for selling digital movies: customers browse, buy once, and stream or download from their library.

## Features

- **Storefront:** home page with featured/new/best-selling rows, browse with search, genre filter and sorting, movie pages with YouTube trailers and related titles
- **Cart & checkout:** session cart (one copy per movie, owned movies skipped), prices always read from the database
- **Library:** buyers stream (with seeking) or download; video files live on the private disk and are served only after an ownership check
- **Orders:** history and receipts for customers
- **Admin** (`/admin`): sales dashboard, movie CRUD with poster and video upload, genres, orders. Deleting a movie someone bought unpublishes it instead, so buyers keep access.
- **Payments:** pluggable `App\Payments\PaymentGateway`. Ships with a demo gateway (no real charges; card numbers ending in `0002` are declined).

## Setup

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Demo accounts (seeded): `admin@moviechimbo.test` / `password`, `customer@moviechimbo.test` / `password`.

Run tests with `php artisan test`.

## Configuration (.env)

| Key | Default | Purpose |
|---|---|---|
| `SHOP_NAME` | MovieChimbo | Store name |
| `SHOP_CURRENCY` | USD | Currency for prices and orders |
| `PAYMENT_GATEWAY` | demo | Key in `config/shop.php` → `gateways` |

For large video uploads, raise PHP's `upload_max_filesize` and `post_max_size`.

## Adding a real payment provider

1. Create a class implementing `App\Payments\PaymentGateway`.
2. In `charge()`, return `PaymentResult::paid($ref)` for instant payments, or `PaymentResult::redirect($url)` for hosted checkout pages (Stripe Checkout, M-Pesa, PayPal…).
3. For redirect or webhook flows, add a webhook route that verifies the provider's signature and calls `$order->markPaid($ref)`; it is idempotent.
4. Register it in `config/shop.php` and set `PAYMENT_GATEWAY`.
