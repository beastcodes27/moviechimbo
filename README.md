# MovieChimbo

A Laravel 13 store for selling digital movies: customers browse, buy once, and stream or download from their library.

## Features

- **Storefront:** home page with featured/new/best-selling rows, browse with search, genre filter and sorting, movie pages with YouTube trailers and related titles
- **Cart & checkout:** session cart (one copy per movie, owned movies skipped), prices always read from the database
- **Library:** buyers stream (with seeking) or download; video files live on the private disk and are served only after an ownership check
- **Orders:** history and receipts for customers
- **Admin** (`/admin`): sales dashboard, movie CRUD with poster and video upload, genres, orders. Deleting a movie someone bought unpublishes it instead, so buyers keep access.
- **Payments:** several gateways; an admin picks the active one under **Admin → Payments**. Ships with SonicPesa and FimiPay (mobile money USSD push + optional cards/bank) and a demo gateway (no real charges; card numbers ending in `0002` are declined).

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

## Importing the Google Drive catalog

To import the public NetAfrica movies/series catalog (Google Drive links):

```bash
php artisan catalog:import-drive
```

Each title is created as a published movie or series (with its episodes) and priced at TSh 3,500 by default. Thumbnails are downloaded from Google Drive into public posters automatically, including for existing titles that don't have a poster yet; posters uploaded by an admin are kept. Useful options:

```bash
php artisan catalog:import-drive --price=5000
php artisan catalog:import-drive --file=/path/to/catalog.md
php artisan catalog:import-drive --url=https://example.com/catalog.md
php artisan catalog:import-drive --no-thumbnails
```

Re-running it is safe: existing titles are kept, missing posters are filled in, and episodes are updated.

## Configuration (.env)

| Key | Default | Purpose |
|---|---|---|
| `SHOP_NAME` | MovieChimbo | Store name |
| `SHOP_CURRENCY` | TZS | Currency for prices and orders |
| `PAYMENT_GATEWAY` | demo | Gateway used until an admin activates one in Admin → Payments |
| `SONICPESA_API_KEY` / `SONICPESA_API_SECRET` | – | Optional fallbacks; settings saved in Admin → Payments win |
| `FIMIPAY_SECRET_KEY` / `FIMIPAY_WEBHOOK_SECRET` | – | Same, for FimiPay |

For large video uploads, raise PHP's `upload_max_filesize` and `post_max_size`.

## Payment gateways

Admins enter each gateway's credentials (stored encrypted) and choose which one checkout uses under **Admin → Payments**.

**SonicPesa:** enter the API key and secret from the SonicPesa dashboard (API Settings), then set the webhook URL shown on the admin page (`/payments/webhook/sonicpesa`) in the SonicPesa dashboard. Mobile money payments send a USSD prompt; the order page waits and updates itself (it also checks `order_status` directly, so a slow webhook doesn't leave customers stuck). Webhooks are verified with `X-SonicPesa-Signature` (HMAC-SHA256 of the body with the API secret), and amounts below the order total are refused.

**FimiPay:** enter the secret key (`sk_test_…` simulates payments with no money moving; pick the simulated outcome on the same page, or use `sk_live_…` for real payments) and the webhook secret from Dashboard → Settings → Webhooks, where you also set the URL `/payments/webhook/fimipay`. Our order reference is sent as FimiPay's `order_id`. FimiPay can complete a payment after reporting it cancelled; such late payments are still delivered (by webhook, and the order page re-checks failed orders for 2 hours).

### Adding another provider

1. Extend `App\Payments\Gateway` and implement `name()`, `label()` and `charge()`. Describe admin settings in `settingsFields()` and checkout inputs in `checkoutView()` / `checkoutRules()`.
2. `charge()` returns `PaymentResult::paid($ref)`, `PaymentResult::pending($providerId, $message, $redirectUrl)` or `PaymentResult::failed($message)`.
3. For async providers, implement `status()` and `parseWebhook()` (verify the signature there). Callbacks arrive at `/payments/webhook/{name}`.
4. Register the class in `config/shop.php` → `gateways`. It then appears in Admin → Payments.
