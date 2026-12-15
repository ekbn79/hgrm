# HGRM MIS — Harmonised Grievance Redress Mechanism

Modernised management information system for grievances, complaints, questions and suggestions across Malawi's social protection programmes (SCTP, CSE-PWP / Mthandizi, UBR and others). Built to the HGRM MIS SRS (Final Draft, revised 14-02-2025) and the institutional GRM MIS TORs.

| Part | Folder | Stack |
| --- | --- | --- |
| Web portal, API, channels, jobs | [`backend/`](backend) | Laravel 13, PHP 8.4, MySQL 8.4, Redis, Blade + Tailwind 4 + Alpine + Chart.js |
| Field officer mobile app | [`mobile/`](mobile) | Expo SDK 58 / React Native, TypeScript, SQLCipher offline store |
| Deployment | [`docker-compose.yml`](docker-compose.yml), [`deploy/`](deploy) | Docker (php-fpm, nginx, MySQL, Redis), backup scripts |
| Documentation | [`docs/`](docs) | Architecture, operations, staging, channels, interoperability, SRS traceability |

## What it does

- **Case management**: register, classify, refer, investigate, resolve, give feedback, close and reopen. Unique case numbers (`HGRM-YYYY-NNNNNN`), SLA due dates, automatic escalation (community → district → national), duplicate detection, attachments, full action history and printable case cards.
- **Citizen channels**: walk-in / field registration, **USSD** menu, **two-way SMS** (a single SMS opens a case, which suits deaf and hard-of-hearing complainants), and a **WhatsApp chatbot**. All channels work in English and Chichewa and let people check their case status and rate the service.
- **Security**: two-factor sign-in with authenticator apps, granular role-based access with role inheritance, district / programme row-level scoping, restricted handling of GBV / SEA / child-labour cases, encrypted personal data, password policy and expiry, lockout, idle-account disabling, 30-minute sessions and a full audit log.
- **Dashboards, map and reports**: KPIs, trends, a case map, breakdowns by district / programme / type / channel, overdue cases, resolution times, satisfaction; a custom report builder with saved, shared and scheduled reports; PDF and CSV export.
- **Languages**: citizen channels and the main staff screens in English and Chichewa.
- **Interoperability**: API keys with scopes for programme MISs, idempotent case intake, signed webhooks through a transactional outbox.
- **Mobile app**: a dark, card-based "wallet-style" interface for field officers, with offline registration and updates, encrypted local storage, automatic sync, GPS tagging, photo attachments and push notifications.

## Quick start (development)

```bash
# Backend
cd backend
cp .env.example .env            # then set DB_CONNECTION=sqlite for a quick local run
composer install && npm ci && npm run build
php artisan key:generate
php artisan migrate --seed      # prints the first admin password if HGRM_ADMIN_PASSWORD is empty
HGRM_DEMO_PASSWORD='choose-a-strong-one' php artisan db:seed --class=DemoDataSeeder   # optional demo data
php artisan serve

# Mobile
cd ../mobile
npm ci
EXPO_PUBLIC_API_URL=http://<your-lan-ip>:8000/api npx expo start
```

Tests: `cd backend && php artisan test` and `cd mobile && npm run typecheck`. Both run in GitHub Actions on every push.

## Production

See [docs/operations.md](docs/operations.md) for the Docker deployment, TLS, backups, scheduled jobs, firewall and monitoring, [docs/staging.md](docs/staging.md) for the staging server and automatic deployments, [docs/cpanel.md](docs/cpanel.md) for cPanel hosting without Docker, and [docs/channels.md](docs/channels.md) for setting up USSD, SMS and WhatsApp.
