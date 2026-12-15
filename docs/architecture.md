# Architecture

```
 Citizens                    Staff                         Partner systems
 ─────────                   ─────                         ───────────────
 USSD *xxx#  ─┐              Web portal (Blade/Tailwind)   SCTP / UBR / Mthandizi MIS
 SMS shortcode├─► /api/channels ─┐   │                         │  ▲
 WhatsApp    ─┘                  │   │   Mobile app (Expo) ──┐ │  │ signed webhooks
                                 ▼   ▼                       ▼ ▼  │
                      ┌──────────────────────────────────────────────┐
                      │ Laravel 13 (php-fpm)                         │
                      │  Controllers (web / api v1 / interop / chan) │
                      │  ──► CaseWorkflow (single state machine)     │
                      │       ├─ DuplicateDetector                   │
                      │       ├─ AuditLogger                         │
                      │       ├─ Notifier ─► mail / SMS / push / DB  │
                      │       └─ InteropService ─► integration_events│
                      └───────┬────────────────────────┬─────────────┘
                              │                        │
                        MySQL 8.4                 Redis (queue, cache)
                                                  ▲
                         queue worker + scheduler ┘
```

## Layers (SRS NFFRQ001–012)

- **Presentation**: Blade views with Tailwind CSS 4, Alpine.js and Chart.js (responsive, dark/light). The mobile app is a separate client of the REST API.
- **Business logic**: services in `backend/app/Services`. `CaseWorkflow` is the only code that changes a case's status, so the same rules apply to web, mobile, USSD, SMS, WhatsApp and partner systems.
- **Data**: Eloquent models over MySQL in third normal form; reference data (regions, districts, traditional authorities, programmes, case types) in their own tables. Personal data (names, phone, ID numbers) is encrypted at rest with the application key; phones are also stored as an HMAC hash for duplicate detection and status look-ups without decryption.

## Case life cycle

`registered → classified → referred → under_investigation → resolved → feedback_given → closed`, with `reopen` from resolved/closed. Each step records a `case_actions` row and an audit entry. A due date is set from the case type's SLA; overdue cases are escalated daily one level (call centre → district → national; programme-level cases go to national) and the responsible officers are notified.

Sensitive case types (GBV, SEA, child labour, human rights) are visible only to users holding `cases.view_sensitive` (the scope is applied in every list, dashboard and export), and their description is never sent to partner systems.

## Access control

Roles (admin, operator, supervisor, district officer, programme officer, manager, auditor, IT support, policy maker) hold permissions; roles can inherit from a parent role and individual users can be granted extra permissions. Row-level scope: district officers see their district, programme officers their programme, national roles everything (sensitive cases aside).

## Mobile offline model

The app keeps cases, reference data and an outbox in an SQLCipher-encrypted SQLite database whose key lives in the device keystore. New cases get a client UUID, so re-sending after a dropped connection cannot create duplicates. Sync pushes the outbox, then pulls changes since the last sync; it runs on sign-in, when connectivity returns, and on demand.
