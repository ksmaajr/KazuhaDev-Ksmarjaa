# PayPal Webhook dan Production — KazuhaDev

Diperbarui 4 Desember 2026 WIB.

## Status saat ini

- **Sandbox.** Setelah perbaikan verifikasi signature, event `CHECKOUT.ORDER.APPROVED` dari checkout Sandbox diterima dengan HTTP `200`. Pemilik melaporkan tes Sandbox sudah berjalan.
- **Production.** VPS mengonfirmasi mode `production`, gateway aktif, dan pemeriksaan kesiapan aplikasi lolos. OAuth Live dan pembacaan registrasi webhook melalui API PayPal sama-sama memberi HTTP `200`.
- **Temuan konfigurasi Live.** Webhook yang terdaftar untuk kredensial Live masih menunjuk ke `/api/payments/paypal/sandbox`. Ubah URL webhook pada aplikasi PayPal **Live** menjadi `https://ros.kazuhadev.com/api/payments/paypal/production`. Gunakan Webhook ID registrasi Live itu di pengaturan Production KazuhaDev. Tidak ada invoice PayPal Live berstatus `paid` di database saat pemeriksaan ini.

## Endpoint dan event

| Mode | Webhook | API PayPal |
| --- | --- | --- |
| Sandbox | `https://ros.kazuhadev.com/api/payments/paypal/sandbox` | `https://api-m.sandbox.paypal.com` |
| Production | `https://ros.kazuhadev.com/api/payments/paypal/production` | `https://api-m.paypal.com` |

Registrasi Live saat ini berlangganan `CHECKOUT.ORDER.APPROVED`, `PAYMENT.CAPTURE.PENDING`, dan `PAYMENT.CAPTURE.COMPLETED`. Simpan webhook masing-masing mode di aplikasi PayPal yang sesuai.

## Perilaku checkout

- [Perbaikan verifikasi signature](https://github.com/ksmaajr/KazuhaDev-Ksmarjaa/commit/ecc91cc843dceba1952e4204da6da780403c49a5) mengirim byte JSON asli sebagai `webhook_event` ke API verifikasi PayPal.
- [Perbaikan rekonsiliasi invoice](https://github.com/ksmaajr/KazuhaDev-Ksmarjaa/commit/ed0f76b4ed0f43b3b82bf688f6083fea732faaa2) membuat polling checkout mengecek status PayPal saat invoice berada di `pending_review`. Pengecekan berjalan sekitar setiap 10 detik selama halaman aktif dan memakai pembacaan order PayPal tanpa mengulang capture.
- `SUCCESS` pada transmisi webhook menunjukkan event terkirim. `CHECKOUT.ORDER.APPROVED` menunjukkan pembeli menyetujui checkout. Invoice baru bisa berstatus `paid` dan menerbitkan lisensi setelah capture terverifikasi `COMPLETED` serta referensi, nominal, dan mata uang cocok.

## Verifikasi Production

1. Konfirmasi URL webhook Live menunjuk ke suffix `/production` dan jalankan **Test connection** dengan pengaturan Live.
2. Untuk transaksi Live pertama yang diotorisasi, cocokkan nomor invoice dengan order dan capture PayPal. Pastikan webhook `PAYMENT.CAPTURE.COMPLETED` diterima dengan HTTP `2xx`, invoice berubah menjadi `paid`, dan lisensi terbit satu kali.
3. Jika capture masih `PENDING_REVIEW`, gunakan invoice yang sama untuk memantau status. Jika PayPal sudah melaporkan capture `COMPLETED` sementara invoice tetap menunggu, periksa delivery webhook, log verifikasi, serta kecocokan referensi, nominal, dan mata uang.

[Rujukan webhook PayPal](https://developer.paypal.com/api/rest/webhooks/rest/)

## Arsip investigasi Sandbox sebelum perbaikan

Catatan di bawah merekam kondisi sebelum perbaikan signature dan rekonsiliasi invoice. Gunakan status di atas untuk kondisi terkini.

**Updated:** 2026-12-04 (Asia/Jakarta)
**Project:** KazuhaDev / ROS Loader
**Production URL:** https://ros.kazuhadev.com
**Server path:** `/var/www/kazuhadev`
**Current server branch:** `feature/free-access-packages`

> This document records the observed state and debugging work. It is not proof that payment succeeded. Do not manually mark an invoice paid or issue a license until PayPal confirms the individual capture as `COMPLETED`.

### Current incident

PayPal Sandbox webhook requests reach Laravel at:

`https://ros.kazuhadev.com/api/payments/paypal/sandbox`

Laravel responds `401 Unauthorized` because its PayPal signature verification step receives HTTP 200 from PayPal's verification API but the response body reports `verification_status: FAILURE`.

The webhook is therefore **not authenticated** and must not be processed as a trusted payment event.

### Configuration already checked

- Sandbox Client ID and Client Secret are present through `PaypalSettings::secret(...)`.
- OAuth token acquisition has succeeded in later tests.
- Configured Sandbox webhook ID: `055920972Y473314F`.
- `GET /v1/notifications/webhooks` succeeded with HTTP 200 and previously returned a webhook whose URL matched the Laravel endpoint and whose ID matched the configured ID.
- Sandbox API base URL in service: `https://api-m.sandbox.paypal.com`.
- Route is reachable and the webhook reaches Laravel; no login middleware is expected on this endpoint.

OAuth failures with HTTP 401 were seen in earlier attempts around 12:45 UTC, but subsequent OAuth/API calls succeeded. Do not assume OAuth is the current root cause without retesting.

### Code path

Primary file: `app/Services/PaypalService.php`

Method: `handleWebhook(Request $request, string $mode)`

The service obtains an access token, reads these headers, builds the `verify-webhook-signature` request, and calls:

`POST /v1/notifications/verify-webhook-signature`

Headers read:
- `paypal-auth-algo`
- `paypal-cert-url`
- `paypal-transmission-id`
- `paypal-transmission-sig`
- `paypal-transmission-time`

Verification body fields currently include:
- `auth_algo`
- `cert_url`
- `transmission_id`
- `transmission_sig`
- `transmission_time`
- `webhook_id`
- `webhook_event` (currently sourced from `$request->all()`)

If PayPal HTTP is unsuccessful or `verification_status !== SUCCESS`, the service aborts with HTTP 401 and `Invalid PayPal webhook signature.`

Relevant supporting files:
- `app/Support/PaypalSettings.php`
- `app/Http/Controllers/PaypalWebhookController.php`
- `routes/api.php`
- `app/Models/PurchaseOrder.php`
- `app/Services/PurchaseService.php`
- payment settings and invoice status views/controllers.

### Latest diagnostics observed in production log

Log file: `storage/logs/laravel.log`

Latest event seen around 2026-12-04 13:50–13:51 UTC (20:50–20:51 WIB):

- Event ID: `WH-06H78054MH6474025-6KS58598EJ155560Y`
- Event type: `CHECKOUT.ORDER.APPROVED`
- Resource type: `checkout-order`
- All five signature headers were present.
- `auth_algo`: `SHA256withRSA`
- Certificate URL scheme: `https`
- Certificate host: `api.sandbox.paypal.com`
- Certificate path prefix: `/v1/notifications/certs/CERT-360caa42-fca2a594-9`
- Transmission ID length: 36
- Transmission signature length: 344
- Webhook ID configured: true
- Event ID matched request: true
- Raw JSON decoded successfully: true
- Raw JSON event ID matched request: true
- Verification API HTTP status: 200
- Verification status: `FAILURE`
- Laravel webhook response: 401

The log also contains a safe SHA-256 fingerprint of the configured webhook ID, raw body SHA-256 and raw body length. These can be inspected on the server. Do not log raw credentials, OAuth tokens or transmission signatures.

Earlier event:
- Event ID: `WH-2J571832B40740918-3VG56266KL4622404`
- Event type: `CHECKOUT.ORDER.APPROVED`
- Order ID: `90Y573383G273801H`
- Invoice: `KZ-261204-8U0M8HVN`
- Capture ID: `6C7414081V855163C`
- Amount: `USD 1.39`
- PayPal order status: `COMPLETED`
- Capture status: `PENDING`
- Capture reason: `PENDING_REVIEW`
- PayPal transmission response: HTTP 401 Unauthorized

The subsequent resend produced a new event ID/transmission as shown above. Do not reuse an old transmission signature with a new transmission ID or payload.

### Diagnostic changes already made on server

`app/Services/PaypalService.php` was modified to add warning-level logs:
- `paypal.webhook.verification_diagnostics`
- `paypal.webhook.signature_verification_failed`
- missing-header diagnostics

Diagnostic fields include header-presence booleans, event identifiers, auth algorithm, certificate URL metadata, transmission time, signature length (not signature value), configured webhook-ID boolean and fingerprint, raw JSON decode/event-ID checks, raw body hash and length.

The diagnostics were first logged at INFO but did not appear under the production logging threshold. They were changed to WARNING.

Backups created on server:
- `app/Services/PaypalService.php.bak-webhook-loglevel-20261204134622`
- `app/Services/PaypalService.php.bak-webhook-diag-20261204134754`

Last executed checks succeeded:
- `php -l app/Services/PaypalService.php`
- `git diff --check`
- `php artisan optimize:clear`
- `systemctl reload php8.5-fpm`

### Payment state and safety

The invoice UI currently shows:
- “Waiting for gateway confirmation”
- Gateway status: `pending_review`
- Warning not to pay again before status is confirmed.

`PaypalService::captureApproved()` calls the PayPal capture endpoint and then reconciles against the canonical PayPal order resource.

`settleCapturedOrder()` validates order ID, order status, reference ID, custom ID, amount, currency and capture ID. It deliberately leaves the invoice pending when capture status is `PENDING`, setting `gateway_status` to `pending_review`. It does not issue a license in this state.

Only a capture with status `COMPLETED` may proceed to settlement/license issuance. Preserve this guard. `CHECKOUT.ORDER.APPROVED` and order-level `COMPLETED` do not by themselves prove the individual capture completed.

### Other historical errors

- `paypal.oauth.failed` with HTTP 401 at earlier times; later OAuth requests succeeded.
- `paypal.capture.mismatch` for older invoices `KZ-261204-XTLVDDU8` (PayPal order `6UG26060PC791305C`) and `KZ-261204-YBPFDOJY` (PayPal order `4TD96836MM199302S`). These are separate historical cases; investigate their reference/custom ID, amount and currency mapping if they recur.
- An Artisan invocation previously failed with `The "--columns" option does not exist.` This was a command invocation error, not a webhook error.

### Codex investigation plan

1. Read the current production/repository implementation of `PaypalService.php`, `PaypalSettings.php`, webhook controller and API routes before editing.
2. Compare the exact verification request structure with PayPal's official API documentation: https://developer.paypal.com/docs/api/webhooks/v1/#verify-webhook-signature_post
3. Reconfirm the webhook ID against the exact Sandbox webhook that delivered the event, and verify Sandbox mode consistency.
4. Inspect certificate URL, auth algorithm and all transmission headers without exposing signature values.
5. Audit whether `$request->all()` is an appropriate `webhook_event` value. Compare it to `json_decode($request->getContent(), true)` and the exact raw request body. Do not make speculative payload changes.
6. Use a fresh PayPal webhook transmission for reproduction. Keep the event body and five transmission headers from the same transmission.
7. Capture and inspect the full non-secret verification response structure, including any debug fields PayPal returns. Never log client secrets, access tokens or raw transmission signatures.
8. Check for proxy/middleware/body transformations, while noting that all five headers and valid JSON were observed at the application.
9. Once verification succeeds, ensure event handling is idempotent and reconcile capture status with PayPal's canonical API resource.
10. Run Sandbox end-to-end tests for completed, pending-review, failed and duplicate webhook scenarios.

### Non-negotiable safeguards

- Never bypass signature verification to silence 401.
- Never trust an unauthenticated webhook.
- Never mark a pending invoice paid manually as a workaround.
- Never issue a license while capture is `PENDING`, `PENDING_REVIEW`, missing or otherwise not `COMPLETED`.
- Preserve amount/currency/order ownership checks and idempotency.
- Do not break the existing SumoPod payment integration.
- Back up files before production edits; run PHP syntax checks, tests and `git diff --check` before deployment.

### Repository/server synchronization caveat

At the time this handover was written, the server branch was `feature/free-access-packages`, HEAD `ec53513` (`Unify free access licenses with main license system`). The production worktree contained many unrelated modified and untracked files, including the PayPal integration files and UI/checkout changes. Do not stage or commit the entire worktree as part of this handover. Commit this documentation file alone unless the other changes have been separately reviewed and intentionally selected.

The current incident is not resolved. The next milestone is a verified PayPal webhook (`verification_status: SUCCESS`) followed by a capture status of `COMPLETED` and a successful idempotent settlement.
