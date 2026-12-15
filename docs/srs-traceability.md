# SRS traceability (HGRM MIS Report, final draft revised 14-02-2025)

Status: **Done** = implemented and covered by tests or visible in the UI; **Partial** = core need met, a part noted is still open; **Open** = not yet built. The SRS reuses requirement numbers across sections, so rows are grouped by section.

## Case management and grievance handling

| Requirement | Status | Where |
| --- | --- | --- |
| Case creation, detailed documentation, follow-up actions | Done | `CaseWorkflow`, web `cases/create`, mobile wizard |
| Multi-channel intake (walk-in, call centre, mobile, USSD, SMS, WhatsApp, partner MIS) | Done | `CaseChannel`, `/api/channels/*`, interop API |
| Unique case ID and tracking | Done | `HGRM-YYYY-NNNNNN`, status check on all channels |
| Configurable workflow, assignment, escalation | Done | statuses, SLA per case type, `hgrm:escalate-overdue` |
| Time tracking, real-time status | Done | `due_at`, overdue flags, dashboards |
| Beneficiary feedback on resolution | Done | feedback step, satisfaction rating via SMS / WhatsApp |
| Integration with programme MIS (SCTP, UBR, Mthandizi) | Done | `docs/interoperability.md` |
| Historical case look-up, duplicate detection | Done | search filters, `DuplicateDetector` |
| Confidentiality, anonymised data, sensitive cases | Done | encrypted PII, `cases.view_sensitive`, PII hidden after feedback |
| Audit trail | Done | `audit_logs`, Administration → Audit log |

## Notifications

| Requirement | Status | Where |
| --- | --- | --- |
| New case, escalation, due reminders, resolution, feedback alerts | Done | `Notifier`, `CaseAlert` |
| Multi-channel alerts (in-app, email, SMS, push) | Done | database + mail + SMS to complainant + Expo push |
| Duplicate case alert | Done | flagged on registration |
| Periodic summaries | Done | daily summary e-mail; saved reports e-mailed daily, weekly or monthly as PDF |
| Administrator alerts (system updates, data breach) | Partial | locked accounts and failed sign-ins logged and shown; no automatic breach e-mail |

## Mobile application

| Requirement | Status | Where |
| --- | --- | --- |
| Offline registration, update, categorisation | Done | outbox + SQLite |
| Automatic sync, error handling, retry / discard | Done | `sync.ts`, Profile screen |
| Encrypted local storage, secure login (incl. offline) | Done | SQLCipher, SecureStore, salted verifier |
| GPS tagging, photo attachments | Done | new-case wizard |
| Push notifications | Done | registers after sign-in; needs an EAS project id (`eas init`) |
| Offline reports | Done | monthly summary on Profile |
| Role-aligned offline access | Done | pull limited to user's scope |
| Periodic device backup | Partial | data is safe on the server after each sync; no separate on-device backup |

## Dashboards and reports

| Requirement | Status | Where |
| --- | --- | --- |
| Interactive dashboard, KPIs, status summary, trends | Done | `/dashboard` |
| Filter, search, drill-down, comparison by district / programme / period | Done | case list filters, reports page |
| Predefined reports, export (CSV) | Done | `/reports`, `/cases/export` |
| Role-based data access in reports | Done | `visibleTo` scope on every query; `reports.national` gives policy makers national totals without case details |
| Custom report builder, scheduled report e-mails | Done | `/reports/custom`: group by 9 dimensions, 9 filters, save, share, schedule |
| Geographical view | Done | `/map`: district circles and GPS-tagged cases (sensitive cases never plotted) |
| PDF / Excel export | Done | PDF (dompdf) and CSV for standard and custom reports |

## Interoperability

| Requirement | Status | Where |
| --- | --- | --- |
| Secure APIs, authentication, two-way exchange, audit of API calls | Done | API keys + scopes, webhooks, `api_request_logs` |
| Data mapping, validation of incoming data, idempotency | Done | code lists in `/reference`, validation, `external_ref` |
| Import of reference data | Done | traditional authorities CSV import |
| GIS, payment systems, national ID integration | Open | API ready; partner endpoints not yet agreed |
| Failover | Partial | daily encrypted backups and mirroring; no hot standby |

## Non-functional

| Requirement | Status | Where |
| --- | --- | --- |
| Web-based, responsive, Laravel + Blade, PHP 8, MySQL, layered architecture | Done | `backend/` |
| Third normal form, data access through models only | Done | migrations, Eloquent |
| Containerised, platform independent | Done | images built in CI and published to GHCR; staging deploy workflow (`docs/staging.md`) |
| Password policy, lockout, session time-out, idle accounts, no hard-coded credentials | Done | `PasswordPolicy`, `LoginService`, env-only secrets |
| Two-factor authentication | Done | authenticator app (TOTP) with recovery codes; can be made mandatory in Settings |
| Backups and recovery | Done | `deploy/scripts/backup.sh` |
| Multilingual (English, Chichewa) | Partial | citizen channels bilingual; staff portal main screens in Chichewa (admin screens and validation messages in English); translations need review by a native speaker |
