# Staging server

A staging server runs the same Docker stack as production with demo data and no real SMS / WhatsApp sending, so the ministry can test new versions before they go live. Every push to `main` builds the images, publishes them to GitHub Container Registry (`ghcr.io/ekbn79/hgrm-app`, `ghcr.io/ekbn79/hgrm-web`) and, once the secrets below exist, updates the staging server automatically.

## 1. Prepare the server (once)

Ubuntu 24.04, 2 vCPU, 4 GB RAM is enough. Install Docker Engine and the compose plugin, then:

```bash
sudo mkdir -p /opt/hgrm && sudo chown $USER /opt/hgrm
git clone https://github.com/ekbn79/hgrm.git /opt/hgrm && cd /opt/hgrm
cp backend/.env.example .env
```

Edit `.env` for staging:

```
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://staging.hgrm.example.mw
HGRM_SEED_DEMO=true            # fills the system with realistic sample cases
HGRM_DEMO_PASSWORD=...         # password for the demo accounts (choose a strong one)
SMS_DRIVER=log                 # messages are written to the log, not sent
WHATSAPP_DRIVER=log
MAIL_MAILER=log
```

Also set `APP_KEY` (`docker compose run --rm --no-deps app php artisan key:generate --show`), `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `HGRM_ADMIN_EMAIL`, `HGRM_ADMIN_PASSWORD` and `CHANNEL_WEBHOOK_TOKEN`.

TLS: point the staging DNS name at the server and get a certificate, for example with certbot:

```bash
sudo certbot certonly --standalone -d staging.hgrm.example.mw
sudo cp /etc/letsencrypt/live/staging.hgrm.example.mw/fullchain.pem deploy/certs/
sudo cp /etc/letsencrypt/live/staging.hgrm.example.mw/privkey.pem deploy/certs/
```

## 2. Connect GitHub to the server (once)

1. Create a deploy user's SSH key pair; put the public key in that user's `~/.ssh/authorized_keys` on the server. The user must be in the `docker` group and own `/opt/hgrm`.
2. In GitHub, go to **Settings → Environments → New environment**, name it `staging`, and add these secrets:
   - `STAGING_HOST`: server name or IP
   - `STAGING_USER`: the deploy user
   - `STAGING_SSH_KEY`: the private key
   - `STAGING_SSH_PORT`: only if SSH is not on port 22
3. Optionally add yourself as a required reviewer on the environment, so each deployment waits for your approval.

## 3. Deploy

Push or merge to `main`, or run **Actions → Deploy to staging → Run workflow**. The job pulls the new images, restarts the stack (migrations run automatically) and checks `/up`. Without the secrets the workflow still builds and publishes the images and skips the server step.

Demo sign-ins after seeding: `supervisor@hgrm.local`, `district_officer@hgrm.local`, `operator@hgrm.local` and others listed by `DemoDataSeeder`, all with `HGRM_DEMO_PASSWORD`.

## Production

Production uses the same images. Pin a tested tag in the production server's `.env` (`HGRM_APP_IMAGE=ghcr.io/ekbn79/hgrm-app:<commit>` and the same for `HGRM_WEB_IMAGE`), then `docker compose pull && docker compose up -d --no-build`.
