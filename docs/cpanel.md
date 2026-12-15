# Deploying to cPanel hosting (no Docker)

This is the path for shared or cloud hosting managed with cPanel, such as `hgrm.dividendgroup.mw`.
It needs SSH access. Redis is not used: cache, queue and sessions are kept in MySQL, and cPanel cron
runs the scheduler and the queue.

How it works: GitHub builds a release zip (PHP libraries installed, CSS/JS built) on every push to
`main`. If the `CPANEL_*` secrets are set, it uploads the zip over SSH and runs
`deploy/cpanel/activate.sh`. That script migrates the database, switches the site to the new release
and keeps the last three. Your settings and uploads live in `~/hgrm/shared` and survive every
release.

## 1. Set PHP to 8.4 (or 8.3)

HGRM needs PHP 8.3 or newer. PHP 8.1 will not work.

1. Open **MultiPHP Manager** in cPanel, or **Select PHP Version** on CloudLinux hosts.
2. Set `hgrm.dividendgroup.mw` to **PHP 8.4**. Use 8.3 if 8.4 isn't listed.
3. Under **Extensions**, make sure these are on: `pdo_mysql`, `mbstring`, `openssl`, `dom`, `xml`,
   `fileinfo`, `tokenizer`, `ctype`, `curl`, `zip`.

The deploy stops at the start with a clear message if PHP is too old or an extension is missing.
To check yourself over SSH, run `sh activate.sh --check`.

## 2. Create the database

In **MySQL Databases**:

1. Create a database, for example `hgrm`. cPanel names it `<cpaneluser>_hgrm`.
2. Create a user with a strong password.
3. Add the user to the database with **All privileges**.

## 3. Point the domain at the app

The live code will be in `~/hgrm/current`.

In **Domains**, or **Subdomains** on older cPanel, set the document root of `hgrm.dividendgroup.mw`
to:

```
hgrm/current/public
```

Then turn on **Force HTTPS Redirect**. Get a certificate from **SSL/TLS Status → Run AutoSSL**.

## 4. Let GitHub log in over SSH

1. On your computer, make a key just for deploys:

   ```
   ssh-keygen -t ed25519 -f hgrm_deploy -N ""
   ```

2. In cPanel, open **SSH Access → Manage SSH Keys**:
   1. Click **Import Key** and paste `hgrm_deploy.pub`.
   2. Click **Manage**, then **Authorize**.
3. In GitHub, open the repo's **Settings → Environments**. Create **production** if it isn't there.
   Add these secrets:

   | Secret | Value |
   |---|---|
   | `CPANEL_HOST` | the server name or IP used for SSH, e.g. `hgrm.dividendgroup.mw` |
   | `CPANEL_USER` | your cPanel username |
   | `CPANEL_SSH_KEY` | the whole content of the private key file `hgrm_deploy` |
   | `CPANEL_PORT` | only if SSH isn't on port 22 |
   | `CPANEL_KNOWN_HOSTS` | recommended: output of `ssh-keyscan -p <port> <host>` |

4. Optional repository **variables**:
   - `CPANEL_APP_ROOT`: the folder under your home directory. Default `hgrm`.
   - `CPANEL_PHP_BIN`: the full path of PHP 8.3+, if the command-line `php` is older than the
     domain's PHP, e.g. `/opt/cpanel/ea-php84/root/usr/bin/php`. The script also looks in the usual
     cPanel places by itself.

## 5. First deploy

1. Open **Actions → Deploy to cPanel → Run workflow**.
2. The first run stops on purpose after creating `~/hgrm/shared/.env` with a fresh `APP_KEY`.
3. Open that file in **File Manager** (show hidden files) and fill in:
   - the `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` settings from step 2;
   - `HGRM_ADMIN_EMAIL` and `HGRM_ADMIN_PASSWORD`, which make the first administrator;
   - the `MAIL_*` settings, using a cPanel email account's SMTP details;
   - the channel keys (Africa's Talking, WhatsApp) when you have them. See `docs/channels.md`.
4. Run the workflow again. When it finishes, the site is live at https://hgrm.dividendgroup.mw.
5. Sign in as the administrator and set up two-step sign-in under **Security**.

After this, every merge into `main` deploys by itself.

## 6. Cron jobs

In **Cron Jobs**, add these two jobs, each set to run **every minute** (`* * * * *`). Use the
PHP path that the deploy log printed if it isn't plain `php`.

```
cd ~/hgrm/current && php artisan schedule:run >> /dev/null 2>&1
cd ~/hgrm/current && php artisan queue:work --stop-when-empty --max-time=55 --tries=3 >> /dev/null 2>&1
```

The first job runs reminders, escalations, scheduled reports and clean-up. The second sends queued
SMS, WhatsApp, email and push messages.

## 7. Channel webhooks

Use these addresses in the Africa's Talking and Meta dashboards. `CHANNEL_WEBHOOK_TOKEN` is the
value from your `.env`.

- USSD: `https://hgrm.dividendgroup.mw/api/channels/ussd?token=CHANNEL_WEBHOOK_TOKEN`
- SMS inbound: `https://hgrm.dividendgroup.mw/api/channels/sms/inbound?token=CHANNEL_WEBHOOK_TOKEN`
- WhatsApp: `https://hgrm.dividendgroup.mw/api/channels/whatsapp/webhook`. Its verify token is `WHATSAPP_VERIFY_TOKEN`.

Point the mobile app at `https://hgrm.dividendgroup.mw` on its sign-in screen. You can also set the
repository variable `HGRM_API_URL` to that address and rebuild the APK.

## Deploying without GitHub Actions

1. Download the `hgrm-cpanel-release` zip from any **Deploy to cPanel** run.
2. Upload it to `~/hgrm/incoming/` with File Manager.
3. Over SSH, run:

```
cd ~/hgrm/incoming && unzip -o -j hgrm-release-*.zip activate.sh && sh activate.sh hgrm-release-*.zip
```

## Backups

1. In cPanel, use **Backup** or **JetBackup** for a daily database backup.
2. Back up `~/hgrm/shared` too, which holds `.env` and uploads.
3. Keep a copy of `.env` somewhere safe. Its `APP_KEY` decrypts the stored personal data, so
   without it the data cannot be read.
