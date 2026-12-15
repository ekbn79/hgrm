# HGRM MIS backend

Laravel 13 application that serves the web portal, the mobile API (`/api/v1`), the interoperability API (`/api/interop/v1`) and the citizen channel webhooks (`/api/channels/*`).

## Layout

- `app/Services/CaseWorkflow.php` — the only place a case changes state (register, classify, refer, investigate, resolve, feedback, close, reopen, escalate). Controllers for web, mobile, channels and interop all call it, so rules, notifications, audit entries and outbound integration events are identical whatever the entry point.
- `app/Services/ConversationEngine.php`, `UssdMenu.php` — USSD / SMS / WhatsApp dialogue (English and Chichewa strings in `lang/en` and `lang/ny`).
- `app/Services/Messaging/*` — SMS and WhatsApp gateways (`log`, Africa's Talking, Meta Cloud API).
- `app/Services/InteropService.php`, `app/Console/Commands/DeliverIntegrationEvents.php` — outbox and signed webhooks.
- `routes/console.php` — scheduled jobs (reminders, escalation, daily summary, idle accounts, webhook delivery).
- `database/seeders` — roles and permissions, districts, programmes, case types, settings; `DemoDataSeeder` for demonstrations only.

## Commands

```bash
php artisan test                 # feature tests (sqlite in memory)
vendor/bin/pint                  # code style
php artisan schedule:work        # run scheduled jobs locally
php artisan queue:work           # process notifications and outbound messages
```

Configuration is entirely through environment variables; see `.env.example`. No credentials are stored in code.
