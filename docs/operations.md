# Operations: deployment, backups and monitoring

> CI builds both Docker images on every push. Try each release on the staging server first (see [staging.md](staging.md)).

## Server

Ubuntu 24.04 LTS (or any Linux with Docker Engine 27+ and the compose plugin), 4 vCPU, 8 GB RAM, 100 GB disk for a national roll-out. Open only ports 80 and 443 to the internet; allow SSH from the ministry's management network only (`ufw allow from <mgmt-cidr> to any port 22`).

## First deployment

```bash
git clone https://github.com/ekbn79/hgrm.git /opt/hgrm && cd /opt/hgrm
cp backend/.env.example .env
# Edit .env: APP_URL, APP_KEY (see below), DB_PASSWORD, DB_ROOT_PASSWORD, HGRM_ADMIN_EMAIL,
# HGRM_ADMIN_PASSWORD, MAIL_*, SMS / WhatsApp settings, CHANNEL_WEBHOOK_TOKEN.
docker compose run --rm --no-deps app php artisan key:generate --show   # paste into APP_KEY
cp /path/to/fullchain.pem deploy/certs/fullchain.pem
cp /path/to/privkey.pem   deploy/certs/privkey.pem
docker compose up -d --build
```

On start the `app` container runs migrations, seeds reference data and the first administrator (only when no users exist), and caches configuration, routes and views. Sign in as the administrator, change the password, then create users under **Administration → Users**.

Keep `APP_KEY` safe and backed up separately: personal data is encrypted with it, and data cannot be read without it.

## Services

| Service | Purpose |
| --- | --- |
| `web` | nginx: TLS, HTTP→HTTPS redirect, static files, security headers |
| `app` | php-fpm running Laravel |
| `queue` | background jobs: notifications, SMS / WhatsApp sending |
| `scheduler` | scheduled jobs (below) |
| `db` | MySQL 8.4 (data in the `mysql` volume) |
| `redis` | queue and cache |

## Scheduled jobs

| Job | When |
| --- | --- |
| `hgrm:deliver-integration-events` (partner webhooks) | every minute |
| `hgrm:prune-channel-sessions` | hourly |
| `hgrm:escalate-overdue` | daily 06:30 |
| `hgrm:remind-due` | daily 07:00 |
| `hgrm:send-scheduled-reports` (saved reports as PDF) | daily 06:00 |
| `hgrm:daily-summary` | daily 17:00 |
| `hgrm:disable-idle-accounts` (90 days) | daily 01:00 |
| `sanctum:prune-expired` | daily |

## Map tiles

The case map loads OpenStreetMap tiles by default, which is fine for light use. For heavy use set `MAP_TILE_URL` and `MAP_TILE_ATTRIBUTION` to a commercial or self-hosted tile server.

## Updates

```bash
cd /opt/hgrm && git pull && docker compose up -d --build
```

## Backups

`deploy/scripts/backup.sh` dumps the database and uploaded files, optionally encrypts them (`BACKUP_PASSPHRASE_FILE`), keeps `BACKUP_KEEP_DAYS` days (default 30) and mirrors to a second server (`BACKUP_MIRROR`). Schedule it with cron:

```
0 2 * * * /opt/hgrm/deploy/scripts/backup.sh >> /var/log/hgrm-backup.log 2>&1
```

Restore: `gunzip -c hgrm-db-<stamp>.sql.gz | docker compose exec -T db sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'` and untar the files archive into the `storage` volume. Test a restore every quarter.

## Monitoring

- Health check: `GET /up` returns 200 when the application boots. Point an uptime monitor at it.
- **Administration → System** checks the database, queue backlog, failed jobs, pending and failed webhooks, failed outbound SMS / WhatsApp messages, free disk space and locked accounts.
- Logs: `docker compose logs -f app queue scheduler web`.
- The audit log (**Administration → Audit log**) records sign-ins, failed sign-ins, every case view and change, exports and administrative changes.

## Security checklist

- TLS certificates in `deploy/certs` (Let's Encrypt or the government CA); renew before expiry.
- Turn on **Settings → auth.two_factor_required** to make every staff user use an authenticator app.
- `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true` in production.
- Set `TRUSTED_PROXIES` if a load balancer sits in front of nginx.
- Rotate the WhatsApp token, Africa's Talking key, channel token and partner API keys yearly or when staff leave.
