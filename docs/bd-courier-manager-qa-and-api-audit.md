# BD Courier Manager QA and Courier API Capability Audit

Date: 2026-05-21  
Environment checked: `C:\laragon\www\hafsamart\hafsamart.com`  
Plugin path: `platform/plugins/steadfast`

## 1. QA Summary

Overall result: **Mostly pass, release needs environment hardening**

The plugin modules and views rendered successfully in a local Laravel/Botble runtime check. Courier API connectivity checks passed for SteadFast, Pathao, and RedX without creating live parcels. SMS Gateway bridge is available and recent campaign/OTP logs show messages handed to the existing SMS Gateway.

Primary release blockers / warnings:

- `APP_DEBUG` is enabled while `APP_ENV=production`; disable this before live release.
- Queue connection is `sync`; acceptable for local testing, but production campaign/status jobs should use `database` or `redis` plus a queue worker.
- Scheduler last-run timestamp was not detected; production cron needs configuration.
- Pathao and RedX webhook routes exist, but webhook settings are not enabled/configured yet.
- eCourier and CarryBee remain future placeholders.
- Protected admin pages could not be browser-click-tested without an authenticated admin browser session, but direct controller/view render checks passed.

## 2. Passed Modules

Direct render checks completed successfully:

| Module | Result | Notes |
| --- | --- | --- |
| Orders Manage | Pass | Controller/table view rendered successfully. |
| Couriers | Pass | Courier settings/cards view rendered successfully. |
| Tracking Page | Pass | Internal tracking search view rendered successfully. |
| SMS Automation | Pass | View rendered successfully. |
| SMS Campaigns | Pass | Campaign dashboard view rendered successfully. |
| SMS Logs | Pass | View rendered successfully. |
| Courier Logs | Pass | View rendered successfully. |
| Webhook Logs | Pass | View rendered successfully. |
| Fraud Check | Pass | View rendered successfully. |
| Health Check | Pass | View rendered successfully and live safe checks executed. |
| Reports | Pass | View rendered successfully. |
| Public Tracking phone page | Pass | Public entry page rendered successfully. |

Route checks passed for:

- `steadfast`
- `steadfast.reports`
- `steadfast.sms-campaigns`
- `steadfast.public-tracking`
- `steadfast.tracking`
- `steadfast.health`

## 3. Failed or Buggy Modules

No module-level Blade or route failure was found during direct render checks.

Known operational warnings:

- Health Check overall status is **failed** because `APP_DEBUG=true` in production.
- Queue and scheduler are warnings until production worker/cron are configured.
- Browser visual QA for admin pages was limited by authentication redirect to admin login.

Compatibility note:

- The old `/admin/steadfasts/dashboard` route still exists. This appears to be retained for compatibility; the sidebar should remain focused on BD Courier Manager modules rather than exposing the old dashboard item.

## 4. Responsive Issues Found

Static view/render review:

- Orders Manage uses a responsive table wrapper and rendered without server-side errors.
- Internal tracking, SMS Campaigns, Reports, and Health Check views rendered without Blade errors.
- KPI cards and tables use scoped CSS patterns intended to avoid page-level overflow.

Not fully verified:

- Pixel-perfect browser checks at `360px`, `390px`, `430px`, `768px`, and desktop were not completed for authenticated admin pages because the in-app browser was not logged in. A final manual browser pass is still recommended before release.

Recommended manual visual pass:

1. Login to Botble admin.
2. Open Orders Manage, Tracking Page, SMS Campaigns, Reports, and Health Check.
3. Test responsive widths with browser dev tools.
4. Confirm table horizontal scroll stays inside the card, not the whole page.

## 5. SMS Test Result

SMS Gateway bridge status: **Pass**

Evidence:

- `SmsGatewayBridge` exists and Health Check reports SMS Gateway plugin installed.
- `Botble\SmsGateways\Services\SmsDispatcher` class exists.
- Recent campaign smoke test completed:
  - Campaign ID: `2`
  - Status: `completed`
  - Total recipients: `1`
  - Sent: `1`
  - Failed: `0`
  - Pending: `0`
  - Estimated cost: `0.35`
- Latest campaign log:
  - Campaign log ID: `2`
  - Status: `sent`
  - Gateway log ID: `172`
  - Attempts: `1`
- Recent courier SMS logs show `queued` with gateway log IDs, meaning BD Courier Manager handed messages to the SMS Gateway plugin.

No new live SMS was sent during this audit.

## 6. Tracking Test Result

Public tracking:

- Routes exist for phone entry, OTP send, verify, orders list, and order details.
- OTP table exists: `courier_tracking_otps`.
- Public tracking phone page rendered successfully.
- SMS logs show previous `tracking_otp` entries handed to SMS Gateway.

Internal tracking:

- Routes exist for phone search, orders, order detail, and clear recent searches.
- Internal tracking search view rendered successfully.
- Timeline service exists and timeline table exists.

Security review from local code:

- Public tracking uses verified phone-session flow before showing orders.
- Internal tracking has no OTP by design and is under admin middleware.
- Public views should not expose raw webhook/API payloads.

## 7. Reports Test Result

Reports module status: **Pass**

Verified:

- Reports routes exist:
  - `steadfast.reports.index`
  - `steadfast.reports.export`
- Reports view rendered successfully.
- Report controller reads normalized `courier_status` through the courier query/report helpers.
- SMS cost uses configured campaign setting/fallback cost value.
- Export route exists and is permission protected by admin route middleware.

Recommended manual check:

- Open Reports in an authenticated browser and export CSV once with a non-sensitive date filter.

## 8. Database and Migration Readiness

Required tables found:

| Table | Status |
| --- | --- |
| `steadfasts` | Present |
| `steadfasts_configs` | Present |
| `courier_timeline_logs` | Present |
| `courier_webhook_logs` | Present |
| `courier_sms_logs` | Present |
| `courier_sms_templates` | Present |
| `courier_tracking_otps` | Present |
| `courier_sms_campaigns` | Present |
| `courier_sms_campaign_logs` | Present |
| `courier_sms_campaign_templates` | Present |
| `courier_sms_contacts` | Present |
| `pathao_locations` | Present |
| `redx_locations` | Present |
| `jobs` | Present |
| `failed_jobs` | Present |

Current local data counts:

- Courier parcels: `13`
- Courier SMS logs: `40`
- SMS campaigns: `2`
- Webhook logs: `7`
- Timeline logs: `5`

## 9. Courier Flow Test

Safe live Health Check API results:

| Courier | Result | Notes |
| --- | --- | --- |
| SteadFast | Connected | Balance endpoint responded through `getCurrentBalance()`. |
| Pathao | Connected | Access token generated successfully. |
| RedX | Connected | Pickup store endpoint responded. |
| eCourier | Coming soon | Placeholder driver only. |
| CarryBee | Coming soon | Placeholder driver only. |

No real parcel creation was performed during this audit.

Status mapping command passed:

- `pending -> pending`
- `processing -> confirmed`
- `consignment_created -> sent_to_courier`
- `delivered -> delivered`
- `partial_delivered -> partial_delivered`
- `error -> failed`
- `picked_up -> picked`
- `in_transit -> in_transit`
- `out_for_delivery -> out_for_delivery`
- `hold -> on_hold`

## 10. Courier API Capability Table

This table is based on implemented local services/controllers plus the API details already integrated in the plugin. If a public official API document was not available during this audit, the capability is marked from implemented code only.

| Courier | Tracking | COD | Charge | Balance | Hold | Payout | Webhook | Notes |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| SteadFast | Yes | Yes | Partial | Yes | Not found / not implemented | Not found / not implemented | Yes | Local service supports `status_by_cid`, `status_by_invoice`, `status_by_trackingcode`, `create_order`, bulk create, and `get_balance`. Webhook processor accepts SteadFast delivery/tracking payloads. Delivery charge may arrive in webhook payload, but dedicated charge/payout storage is not fully present. |
| Pathao | Partial | Yes | Not found / not implemented | Not found / not implemented | Status only via `on_hold` webhook mapping | Not found / not implemented | Yes | Local service supports token generation, order creation, store/city/zone/area sync. Pathao driver says status sync/balance are not connected. Webhook mapping supports many Pathao order events. COD is sent as `amount_to_collect`. |
| RedX | Yes | Yes | API available, storage partial/missing | Not found / not implemented | Status mapping only | Not found / not implemented | Yes | Local service supports parcel create, parcel info, parcel track, cancel, areas, pickup stores, and charge calculator. Webhook supports tracking number/invoice matching and message timeline. No balance/payout API is implemented. |
| eCourier | Not implemented | Not implemented | Not implemented | Not implemented | Not implemented | Not implemented | Not implemented | Placeholder driver only. |
| CarryBee | Not implemented | Not implemented | Not implemented | Not implemented | Not implemented | Not implemented | Not implemented | Placeholder driver only. |

Additional capability notes:

- Return reason: RedX webhook messages (`message_en`, `message_bn`) are saved into timeline/webhook context. SteadFast/Pathao tracking messages are also accepted where present.
- Partial delivery amount: no reliable dedicated storage found. `partial_delivered` status is supported, but amount-level partial collection reporting is not complete.
- Payout/settlement: not found in implemented services. This should be treated as manual or future ERP/Business Manager work unless courier APIs expose settlement endpoints and storage is added.

## 11. Recommendations Before Release

Must fix before live/sale:

1. Set `APP_DEBUG=false` on production.
2. Configure queue connection as `database` or `redis` for SMS campaigns/webhooks/status work.
3. Start queue worker on server.
4. Configure Laravel scheduler cron.
5. Enable/configure Pathao and RedX webhook secrets if using real-time updates.
6. Run one authenticated browser QA pass for admin responsive layouts.

Useful next hardening:

1. Add a small “last successful webhook/sync” badge per courier on Health Check.
2. Store courier charge fields consistently:
   - delivery charge
   - COD charge
   - net receivable
3. Add settlement/payout only if a courier API actually supports it.
4. Keep payout and stock accounting in the future ERP/Business Manager plugin unless BD Courier Manager only needs courier-level receivable reports.

What can support payout now:

- Delivered COD totals from normalized courier status.
- RedX charge calculator response can support estimated courier charge if persisted.
- SteadFast webhook/balance can support operational balance view, not full settlement history.

What must remain manual for now:

- Courier payout/settlement history.
- Paid/unpaid reconciliation by courier unless API endpoints are added and verified.
- eCourier/CarryBee live data until drivers are implemented.

## 12. Commands Run

Route checks:

- `php artisan route:list --name=steadfast`
- `php artisan route:list --name=steadfast.reports`
- `php artisan route:list --name=steadfast.sms-campaigns`
- `php artisan route:list --name=steadfast.public-tracking`
- `php artisan route:list --name=steadfast.tracking`
- `php artisan route:list --name=steadfast.health`

Status mapping:

- `php artisan courier:debug-status-mapping`

Safe render/API/database checks:

- Direct controller/view render checks for admin/public modules.
- Safe Health Check live run for courier connection checks.
- Database table inventory via Laravel bootstrap script.

Final cache commands:

- `php artisan optimize:clear`
- `php artisan view:cache`
- `php artisan route:clear`

