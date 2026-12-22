# MarketDesk

A standalone retail storefront integrated with the Atlas Payments sandbox. Built for a realistic API maintenance demonstration using Laravel 13, PHP 8.4, Blade and SQLite. All prices, orders, payments and refunds are simulated. No real customers, card details or funds are required.

## Features

- Responsive storefront with original product photography, product details, filtering, shopping bag and checkout.
- Server-calculated totals in integer USD cents; orders preserve the purchased items and amount.
- Atlas merchant authentication, idempotent charges and independent payment verification over HTTP.
- Order receipts, explicit payment retries, error codes and activity history. Unconfirmed payments remain unpaid.
- A separately protected merchant dashboard with order search, gross and net simulated sales, and independently verified full refunds.

## Local startup on Windows

Start Atlas Payments first. Clone or use your existing local copy of [Atlas Payments](https://github.com/michaelerastus/atlas-payments). Follow its README, generate its local credentials and leave its server running on port 8081. Select **Baseline** in the Atlas console.

Extract MarketDesk to `C:\kopiumapps\marketdesk`. Open PowerShell in that directory. Use PHP 8.4.1 or later in the 8.x series with Composer, cURL, PDO SQLite and the normal Laravel extensions. PHP 8.4 is recommended.

```powershell
cd C:\kopiumapps\marketdesk
herd isolate 8.4
herd php -v
herd composer install
herd php scripts/setup.php
herd php artisan marketdesk:setup
```

If not using Laravel Herd, run the same commands with `php` and `composer` directly.

Open the generated MarketDesk `.env` in your editor. Copy the **ATLAS_API_KEY** value from Atlas's local `.env` into MarketDesk's `ATLAS_API_KEY` field. Do not use Atlas's admin key. Leave the two generated MarketDesk keys unchanged. The default local configuration uses the loopback Atlas server.

```powershell
herd php artisan serve --host=127.0.0.1 --port=8082
```

- Storefront: http://127.0.0.1:8082
- Merchant: http://127.0.0.1:8082/merchant
- Atlas operator console: http://127.0.0.1:8081/console
- Atlas reference: http://127.0.0.1:8081/docs

Use the generated MarketDesk `MARKETDESK_ADMIN_TOKEN` to sign into its merchant console. The shopper uses a browser session and needs no account. Keep `.env` and both operator screens' credentials out of the recording and Git. Local orders and Atlas transactions persist across normal restarts. Stop the servers with Ctrl+C.

## Integration

The merchant integration lives in `app/Services/PaymentGateway.php`. It sends the initial Atlas contract using an authenticated JSON POST to `https://atlas.truapi.dev/v1/charges`. The development HTTP middleware redirects only that exact HTTPS origin to the configured loopback port. No mock responses, webhook dependency or browser-provided prices are used in normal execution. The public origin is fixed to make provider discovery and endpoint matching reliable. Container configuration uses the actual HTTPS origin.

| Operation | Method and path |
| --- | --- |
| Create charge | POST /v1/charges |
| Independently verify | GET /v1/charges/{id} |
| Recover conflicting attempt | GET /v1/charges?limit=50 |
| Request a full refund | POST /v1/refunds |

Each payment attempt and refund has a unique idempotency key. After an ambiguous outcome, the same attempt is retained; after an explicit decline, a new attempt is used. In a concurrent checkout the order is claimed in a short SQLite transaction before the external request. Payment state changes only after verification of the charge identity, order, amount, currency, reference and final status. Retried refunds first verify provider state. An expired processing claim can be retried after 60 seconds.

## Demo rehearsal

This is the original integration against the baseline Atlas contract. Keep this original version in the initial MarketDesk commit. The new mandatory field must be discovered and the code correction must come from the maintenance workflow during testing.

1. In the Atlas console, set the active release to **Baseline**. Open MarketDesk, add the Form desk lamp to the bag and pay $89.00. MarketDesk must show **Payment successful**, a real Atlas charge ID, and the verification event. Atlas must show one successful charge and $89.00 increase in available simulated funds.
2. Connect this MarketDesk repository to TruApi using your separate GitHub account. Add or associate the Atlas provider and stable OpenAPI URL `https://atlas.truapi.dev/openapi.json` when the approved public demo route is available. Establish the baseline capture and repository analysis before proceeding.
3. In Atlas, select **Publish requirement** and confirm. Its OpenAPI document now describes the mandatory reference field. Wait for TruApi to capture and classify the new contract. A fresh MarketDesk order still succeeds during this announcement stage.
4. Select **Enforce requirement** in Atlas. Submit a fresh $89.00 order. MarketDesk must display HTTP 422 and `reference_required`, with an unpaid order and unchanged Atlas balance. Its merchant console records the rejected charge.
5. Inspect TruApi's change evidence and impact assessment for the MarketDesk repository. Review its proposed correction and tests before merging a draft pull request. Apply the reviewed version to the running demo only after validation. Do not change Atlas back to baseline to obtain a passing demo.
6. Refresh the failed MarketDesk order and select **Retry payment**. It must retain the same order and attempt, succeed under the enforced contract, show the new payment reference and verify one charge. Refresh again to confirm the same charge ID and no duplicate payment.
7. Optionally use the merchant console to issue a full refund. Verify that both applications record the refund and that funds are subtracted once.

The live TruApi detection, repair, PR and deployment steps must be rehearsed separately before recording. This repository does not implement TruApi itself. Atlas and MarketDesk are independent demo applications.

## Tests

```powershell
herd composer test
```

The regression test uses an isolated in-memory SQLite database and fake HTTP responses; it never makes a network request. It covers verified success, duplicate processing, validation rejection, retry, reference and amount mismatch, lost responses, explicit decline, and verified refund. It also supports the later compatibility correction. For real HTTP acceptance, follow the browser rehearsal above against Atlas itself.

## Commit

Create an empty repository named `marketdesk` in the desired GitHub account. From the MarketDesk directory, run the normal Git initial commit and push. Verify local `.env`, SQLite data, caches and `vendor` are ignored; commit the Composer lock and source files. Do not copy the credentials into GitHub repository contents.

## Optional container hosting

See [HOSTING.md](HOSTING.md) for a supervised short session on the existing AWS server. No additional resources or public routes are created by these files.
