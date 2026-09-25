# Steadfast courier sync starvation fix — checkpoint

Status: **investigation + fix + local verification complete.** Ready to commit/push (pending final diff review).

## Root cause (confirmed, not assumed)
`SyncCourierStatusCommand` (`courier:sync-status --limit=25 --queue`, scheduled every 15 min) selects the batch via
`ORDER BY updated_at ASC LIMIT 25` over every sent parcel with a consignment ID (no terminal-status exclusion).
`CourierStatusSyncService::syncParcel()` reassigns identical values to `courier_status`/`raw_courier_status`/
`stdf_delivery_status` and calls `$parcel->save()` even when nothing changed — Eloquent's `save()` skips the
UPDATE (and `updated_at` touch) entirely when there is nothing dirty. So an unchanged parcel's `updated_at` is
frozen forever at whenever it last actually changed status.

This has been the query's behavior since it was introduced (`3c0d850 Add scheduled courier status sync`) — not a
recent code regression. It only became symptomatic once the number of old, already-settled (mostly `delivered`)
parcels grew past 25: those permanently occupy every batch (oldest `updated_at` first, and their `updated_at`
never advances), so parcels newer than the oldest 25 are never reached by the scheduler. Confirmed directly:
first 25 rows by `updated_at ASC` were July 1 – Aug 4; September parcels were unreachable. Confirmed further: a
known-delivered row (id 15, `updated_at` 2026-07-03) stayed byte-identical after a real API sync (`changed=false`,
`updated_at` unchanged).

Everything downstream of a sync actually happening is healthy and unmodified:
- `PaymentAutomationService::autoConfirmIfEligible()` — correct, idempotent, COD-gated; proven end-to-end via the
  user's manual test on order #HM-337 (consignment 300086711).
- Server-Side Tracking (Meta CAPI) — driven by `PaymentObserver`/`OrderObserver` (Eloquent model observers on
  `Payment`/`Order`), not `OrderPaymentConfirmedEvent` — fires identically regardless of who/what calls
  `OrderHelper::confirmPayment()`. No change needed or made.
- Admin "payment confirmed" **email**: investigated and confirmed **not implemented anywhere in this codebase**,
  not a regression. `OrderPaymentConfirmedEvent` → `OrderPaymentConfirmedNotification` → `AdminNotificationEvent`
  → `AdminNotificationListener` only ever writes a dashboard `admin_notifications` row — no `Mail::` call, no
  mailable, on any path (this is stock Botble core behavior, identical for manual admin confirms too). This is a
  pre-existing feature gap, not something that broke. Flagged in the final report; not built speculatively since
  it's outside "restore automatic courier status sync" and wasn't confirmed as a regression.

## Fix
Add a dedicated `last_synced_at` cursor, decoupled from `updated_at`, and order the scheduler batch by it.

Files changed:
1. `database/migrations/2026_09_25_000000_add_last_synced_at_to_steadfasts_table.php` — new nullable
   `last_synced_at` timestamp column (indexed), backfilled to each row's existing `updated_at` so old rows don't
   tie with (and starve behind) genuinely-new NULL rows.
2. `src/Models/Steadfast.php` — `last_synced_at` added to `$fillable` and cast as `datetime`.
3. `src/Services/CourierStatusSyncService.php` — new `markSynced()` helper, called after every API call that
   returns a usable response (both the normal path and the "skip unknown downgrade" path), **not** called on
   license-inactive / invalid-consignment / API-exception / non-200 paths. Implemented as
   `DB::table('steadfasts')->where('id', ...)->update(['last_synced_at' => now()])` — a **plain query-builder**
   update, not `Steadfast::query()->update()`, because Eloquent's query builder auto-touches `updated_at` on
   every mass update in Laravel 8+ (confirmed empirically locally — first attempt used `Steadfast::query()`,
   which incorrectly advanced `updated_at` too; switched to `DB::table()` and re-verified `updated_at` then
   stays untouched). This preserves "updated_at means last real status change" exactly as it always has.
4. `src/Console/Commands/SyncCourierStatusCommand.php` — batch query now
   `orderByRaw('last_synced_at IS NOT NULL')->orderBy('last_synced_at')` instead of `orderBy('updated_at')`:
   never-synced parcels (NULL) sort first (new parcels get priority), then oldest-last-checked first, so the
   batch now rotates through every sent parcel instead of getting stuck on the same 25.

## Local verification performed (treviews_hafsa_shofy, this machine's dev DB — not production)
- `php -l` clean on all 4 changed files.
- Migration ran in isolation (`--path=`, since an unrelated pre-existing migration-table/schema drift in this
  local DB — `botble_sst_payloads` already exists but wasn't marked "Ran" — blocks a plain `migrate` batch; not
  touched, out of scope, pre-existing and unrelated).
- Confirmed via tinker: `markSynced()`'s exact mechanism (`DB::table()->update(['last_synced_at'=>now()])`)
  leaves `updated_at` unchanged and advances `last_synced_at` — both directions verified.
- Confirmed via tinker: the new `orderByRaw('last_synced_at IS NOT NULL')->orderBy('last_synced_at')` query
  correctly returns a forced-NULL row first among candidates.
- No PHPUnit test suite exists for this plugin (only vendor package tests); none added — plugin has no existing
  test structure to extend, and building one from scratch is out of scope for this fix.
- Did NOT fire the command against the real Steadfast API (local .env likely points at the real/production
  courier account, not a sandbox — an uncontrolled live API call wasn't an appropriate way to "test").

## Remaining / not done
- Not yet committed or pushed (pending: show diff to user first, per their explicit instruction).
- Admin payment-confirmation **email** is a real gap but NOT built — flagged for a decision, not assumed in scope.
- Have not deployed/verified on the actual hafsamart.com production server (this session only has local dev DB
  access here; production deployment mechanism for hafsamart.com was not covered by this task's instructions).

## If resuming after a restart
Read this file first. The code changes above are already made and locally verified. Next step: show the user
`git diff --stat` + the real diff for `platform/plugins/steadfast`, then commit + push per their instructions,
once they've reviewed.
