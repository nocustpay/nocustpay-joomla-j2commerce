# NoCustPay for J2Commerce

Accept crypto payments in J2Commerce 6 through NoCustPay. A native J2Commerce payment plugin (`plg_j2commerce_payment_nocustpay`, element `payment_nocustpay`) that redirects the customer to a NoCustPay checkout session and updates the order from the signed webhook or the customer's return. Licence GPL-2.0-or-later.

## Requirements

- Joomla 5 or 6 with J2Commerce 6
- PHP 8.3 or newer, with `ext-curl` and `ext-json`

## Install

Inside the plugin folder:

```bash
composer install --no-dev --optimize-autoloader
```

Zip the contents of the folder so that `payment_nocustpay.xml` sits at the root of the zip (leave out `composer.json`, `composer.lock`, `README.md`, `CHANGELOG.md`, `.git` and `.DS_Store`). Upload the zip under System > Install > Extensions, enable the plugin under System > Plugins (group `j2commerce`), then enable it as a payment method in J2Commerce.

Updates: the manifest's `<updateservers>` points at `https://cdn.nocustpay.com/plugins/j2commerce/update.xml`, so Joomla's Update view offers new versions.

## Configure

| Setting | Notes |
|---|---|
| Title / Description | default `Crypto (USDT, USDC, ETH, BTC)` / `Pay with crypto through NoCustPay.` |
| API key | needs `payments:read` and `payments:write`; locked field, never echoed back, click Modify to replace it |
| Webhook signing secret | from the Webhooks page of the NoCustPay dashboard; same masking |
| Sandbox mode | off by default; calls the NoCustPay sandbox API, so use sandbox keys; payments are simulated |
| Webhook URL | read-only; sent to NoCustPay with every checkout session |
| Debug log | off by default; `administrator/logs/nocustpay.php` |

API failures are always written to that log. J2Commerce has no admin-notice channel used here, so no notice is shown (see "To verify").

## Endpoints

J2Commerce 6 plugins expose server-to-server and return URLs through `com_ajax`, like the bundled payment plugins:

| Purpose | URL |
|---|---|
| Webhook | `index.php?option=com_ajax&group=j2commerce&plugin=payment_nocustpay&format=raw&task=webhook` |
| Return (success and cancel) | `index.php?option=com_ajax&group=j2commerce&plugin=payment_nocustpay&format=raw&task=return&order_id=<id>&token=<order token>`; NoCustPay appends `&session_id=<id>` |

The return retrieves the checkout session from the API and then redirects to `index.php?option=com_j2commerce&view=confirmation&order_id=<id>&token=<token>`, J2Commerce's own thank-you page, with a "waiting for confirmation" message while the session is pending. An expired or cancelled session sends the customer back to the checkout page instead. The return is authorised by the order's own `token`; an empty token is rejected before comparison.

The plugin also subscribes to `onJ2CommerceProcessWebhook`, which the developer guide documents, and answers it with the same routine. The current J2Commerce source does not dispatch that event, so the `com_ajax` URL above is the one sent to NoCustPay.

## How an order is updated

The webhook and the return both call `OrderConfirmer::confirm()`, which uses J2Commerce's own order fields, `OrderModel::updateOrderStatus()` and admin-only order history lines.

| NoCustPay status | J2Commerce |
|---|---|
| `paid`, `overpaid` | if the order is already in a finalised status, a note only. Otherwise the currency and amount must match the order: on a match it writes `transaction_id` (session id) and `transaction_status = Completed`, moves the order to the Confirmed-type status, notifies the customer and fires `onJ2CommerceAfterPayment`; on a mismatch it records the id and status and adds a note |
| `underpaid` | records the id and status, moves the order to the Pending-type status (J2Commerce has no hold status) and adds a note |
| `expired`, `cancelled` | records the id and status and adds a note; an order still in a New- or Open-type status moves to the Failed-type status, as J2Commerce's own gateways do for failed payments |
| `pending` | nothing |

Notes say `NoCustPay payment <id>: <status>.`, plus the received amount, coin, network and transaction for webhooks. When `transaction_id` already holds the same id with `Completed` or the same status, the event is skipped, so the webhook and the return can both arrive without applying anything twice. If the paid status move is refused by the order payment rule, the transaction id is rolled back and a note says the payment could not be applied. Both paths take a MySQL named lock (`GET_LOCK('nocustpay_j2commerce_<id>', 10)`) around the check and the update, and re-read the order inside it, so a webhook and a return arriving together cannot both apply. If the lock is not free within 10 seconds, the webhook answers 503 so NoCustPay retries, and the return page shows the "waiting for confirmation" message. Any other error while processing a webhook is logged and answered with 500, so NoCustPay retries; the idempotency checks make retries safe.

If NoCustPay hands back an existing session for that external id that is expired, cancelled or older than the order, a new session is created once with `-<unix time>` appended. If it is already paid, overpaid or underpaid, the customer goes to the plugin's return route instead of the hosted checkout.

## Data sent to NoCustPay

When a customer pays: billing name and email, order total and currency, `Order #<id> – <site name>`, the external id `j2commerce-<site>-<order id>-<amount>-<CUR>` (the amount formatted as sent), the order id, the plugin version, a site fingerprint (`site`: `Site::fingerprint(Uri::root())`, the first 16 hex characters of the SHA-256 of the normalised Joomla root URL) and the success, cancel and webhook URLs. The webhook and the return ignore sessions whose `site` differs, so another Joomla site on the same NoCustPay account cannot touch these orders. The API key accompanies every request.

## Testing

Turn on Sandbox mode and use your NoCustPay sandbox API key and webhook secret, or test against the live API with a live key. Run the shop behind ngrok (`ngrok http <port>`) so NoCustPay can deliver webhooks to the plugin's webhook URL, and set the Joomla site's public URL (`$live_site` in `configuration.php`) to the ngrok URL.

Keep the shop URL (scheme and host) the same after setup: sessions are bound to the site fingerprint, so a session created under one URL is ignored under another. When testing with ngrok, use the ngrok URL consistently for setup, checkout and webhooks.

Checker to run before release: JEDChecker (Joomla Extension Directory checker).

## To verify

- Whether the webhook URL through `com_ajax` is reachable when the site uses SEF rewriting or a firewall.
- That `onJ2CommerceProcessWebhook` is dispatched by some J2Commerce 6 release (not found in the main branch on 2026-11-24).
- That `onExtensionBeforeSave` runs for this plugin on a save from System > Plugins (the `j2commerce` group must be imported by then); if not, saving the form with the locked secret fields untouched would blank them.
- Order confirmation emails: J2Commerce's `confirmPayment()` clears the cart and emails the customer as soon as the process step returns a redirect, before payment, like the bank transfer plugin does for pending orders.
- No admin notice is raised for API failures (including the `Your NoCustPay balance is too low; top up to keep accepting crypto.` copy); a dashboard message through `onJ2CommerceGetDashboardMessages` could be added.
- `lock="true"` password fields: confirm the saved API key and secret are not echoed into the page HTML.
- `onJ2CommerceAfterPayment` may fire twice (once from this plugin, once by J2Commerce on the confirmation flow); check app plugins that listen to it.
- `OrderPaymentHelper::markOrderPaid()` exists on J2Commerce main and could replace the manual transaction write if the minimum supported J2Commerce 6 release has it.

## Releasing

`.github/workflows/release.yml` builds the zip and publishes it to the CDN (`https://cdn.nocustpay.com`).

1. Bump the version in the plugin's own files (the `payment_nocustpay.xml` version must match the tag) and add a `## <version>` section to `CHANGELOG.md`; the workflow stops without it.
2. Push a tag `v<version>`, for example `v1.0.1`. The workflow uploads `plugins/j2commerce/<version>/j2commerce-<version>.zip` (never overwritten), refreshes `plugins/j2commerce/latest/j2commerce.zip`, `plugins/j2commerce/update.xml` and this plugin's entry in `plugins/manifest.json`, and creates a GitHub release with the zip and the changelog section.

To check a build first, run the workflow by hand (Actions > release > Run workflow) with a version; "Dry run" is on by default. The `cdn` environment holds the bucket secrets `S3_ENDPOINT`, `S3_BUCKET`, `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY`, and the variable `S3_REGION`.
