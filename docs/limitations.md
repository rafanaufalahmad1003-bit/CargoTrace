# Known limitations & future work

Written for the UAS Web Programming 2 deliverable: the app must be honest about what it does
**not** do, and specific about what would come next.

## Scope and environment

- **Single-tenant demo.** One operator network, one dashboard, one API. There is no tenant
  isolation, no billing and no per-customer branding.
- **Fictional data only.** Seed carriers, customers, lanes and waybills are invented; coordinates
  are approximate public port/airport positions. No real carrier API is integrated — the
  `tracking_url` on a carrier is an informational link.
- **PHP 8.1 runtime → Laravel 10.** The development machine ships PHP 8.1 (XAMPP), so the LTS
  Laravel 10 line is used instead of Laravel 11/12, which require PHP 8.2+.
- **Hosting is a free-tier trial.** The Railway deployment runs on trial credit: the first request
  after a long idle period can be slow, and the environment is not sized for production traffic.
  The previous InfinityFree host was retired after hitting daily resource limits.

## Architecture limits

- **Synchronous everything.** `QUEUE_CONNECTION=sync` — notifications, audit writes and weather
  lookups run inside the request. A slow upstream (Open-Meteo) therefore slows the request that
  triggered it, within a 4 s timeout.
- **No realtime push.** The notification badge polls every 60 s; there are no websockets or SSE,
  so two operators do not see each other's changes live.
- **No email/SMS delivery.** `MAIL_MAILER=log`: messages are written to the log, and all
  notifications are in-app only.
- **No background jobs / scheduler.** Delay re-evaluation happens on read, not on a cron — a
  shipment becomes "delayed" when the dashboard refreshes the ETA, not at the exact threshold
  moment.
- **ETA is deterministic, not predictive.** Per the brief it is a rule
  (`(delivered_at | estimated_arrival | expected_arrival) − expected_arrival` with 0–6/6–24/>24 h
  bands). It ignores routes, seasonality, carrier reliability and weather; a single
  `estimated_arrival` field carries all manual re-estimation.
- **Files are not supported.** No attachments (commercial invoice, packing list, customs
  documents) can be uploaded to a shipment or exception.
- **Delete = archive.** Shipments are soft-deleted; there is no restore screen or retention
  policy. Carriers/locations referenced by data cannot be deleted (409) and must be deactivated.
- **Fixed rate limits.** Login/register throttles (10/min web, 6/min API) are static; there is
  no per-role or per-token quota, and no CAPTCHA/bot protection.
- **API is unversioned in the path.** Clients call `/api/...`; a breaking change would require a
  coordinated update (the docs note "v1" in prose only).
- **Weather is best-effort.** When Open-Meteo is unreachable the UI shows a fallback and the API
  returns `meta.available = false`; the feature is informational, never a business rule.
- **English only.** No localization layer; all copy and validation messages are English.
- **Bundled Vite scaffold is unused.** Assets are hand-written and served from `public/`; the
  `package.json`/`vite.config.js` skeleton remains from Laravel but no build step is required.

## Testing limits

- PHPUnit runs against **SQLite `:memory:`**; behaviour differences from MySQL/PostgreSQL
  (case-insensitive collation, `LIKE` semantics, JSON columns) are not covered.
- No browser/E2E automation: the Blade UI is covered by HTTP smoke tests, not by Playwright or
  Dusk.
- No load, security or accessibility audit was performed.

## Future work

1. **Queue + mail transport** (Redis + workers) for notifications and audit, plus a scheduled
   command that re-evaluates delays and emits "shipment at risk" alerts.
2. **Realtime updates** via Laravel Echo/websockets for the dashboard and notification centre.
3. **Document attachments** with object storage (S3-compatible) and signed URLs.
4. **OpenAPI 3 spec** generated from the existing endpoint set, feeding the Postman collection
   and a typed client.
5. **Configurable lifecycle** — workflow rules per lane (e.g. customs step) instead of the fixed
   five-status chain.
6. **Predictive ETA** once historical data exists (per-corridor regression), keeping the current
   rule as a fallback.
7. **Observability**: structured request logging, metrics and alerting on 5xx and queue depth.
8. **Hardening**: per-token quotas, refresh-token rotation, CAPTCHA on registration, full
   accessibility pass (WCAG AA).
9. **Restore/retention tooling** for archived shipments, with an admin screen and audit.
10. **Localization** (id/en) including validation messages and date formats.
