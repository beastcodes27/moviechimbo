# MovieChimbo

A Laravel 13 store for selling digital movies: customers browse, buy once, and stream or download from their library.

## Features

- **Storefront:** home page with featured/new/most-watched rows, browse with search, genre filter and sorting, movie pages with YouTube trailers and related titles
- **Packages:** no single-title sales; customers buy a time-limited package (set up by the admin) that unlocks every published movie and series, and package prices are always read from the database
- **Library:** viewers with an active package stream (with seeking) or download; video files live on the private disk and are served only after an access check. Admins can watch everything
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

Each title is created as a published movie or series (with its episodes) that every package can stream. Thumbnails are downloaded from Google Drive automatically: a poster for each movie, and a still for every episode (the first episode's still doubles as the series poster). Re-running fills in whatever is still missing, including for titles imported earlier; posters uploaded by an admin are kept. Useful options:

```bash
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
| `SONICPESA_KEY` / `SONICPESA_BUSINESS` / `SONICPESA_WEBHOOK_SECRET` | – | Optional fallbacks; settings saved in Admin → Payments win |
| `FIMIPAY_SECRET_KEY` / `FIMIPAY_WEBHOOK_SECRET` | – | Same, for FimiPay |

For large video uploads, raise PHP's `upload_max_filesize` and `post_max_size`.

## Payment gateways

Admins enter each gateway's credentials (stored encrypted) and choose which one checkout uses under **Admin → Payments**.

**SonicPesa:** in the SonicPesa app, open **Developers**, create an API key and copy the **Business ID**; under **Webhooks**, add the URL shown on the admin page (`/payments/webhook/sonicpesa`) and copy the signing secret. Enter the API key, Business ID and webhook signing secret under **Admin → Payments**. Mobile money payments send a USSD prompt; card payments redirect to SonicPesa's hosted checkout page. Our order reference is sent as SonicPesa's `reference`, so status checks (`gateway.payment.check`) and callbacks are matched to the order. Webhooks are verified with `X-Siliconie-Signature` (HMAC-SHA256 of `<timestamp>.<raw body>` with the signing secret; timestamps older than five minutes are refused), and amounts below the order total are refused.

**FimiPay:** enter the secret key (`sk_test_…` simulates payments with no money moving; pick the simulated outcome on the same page, or use `sk_live_…` for real payments) and the webhook secret from Dashboard → Settings → Webhooks, where you also set the URL `/payments/webhook/fimipay`. Our order reference is sent as FimiPay's `order_id`. FimiPay can complete a payment after reporting it cancelled; such late payments are still delivered (by webhook, and the order page re-checks failed orders for 2 hours).

### Adding another provider

1. Extend `App\Payments\Gateway` and implement `name()`, `label()` and `charge()`. Describe admin settings in `settingsFields()` and checkout inputs in `checkoutView()` / `checkoutRules()`.
2. `charge()` returns `PaymentResult::paid($ref)`, `PaymentResult::pending($providerId, $message, $redirectUrl)` or `PaymentResult::failed($message)`.
3. For async providers, implement `status()` and `parseWebhook()` (verify the signature there). Callbacks arrive at `/payments/webhook/{name}`.
4. Register the class in `config/shop.php` → `gateways`. It then appears in Admin → Payments.
