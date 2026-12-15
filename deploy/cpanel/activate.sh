#!/bin/sh
# Installs a release zip on cPanel hosting and switches the site to it with no downtime.
# Run over SSH on the server:   sh activate.sh /path/to/hgrm-release-<id>.zip
# Only check that the server's PHP is suitable:   sh activate.sh --check
#
# Layout (APP_ROOT defaults to ~/hgrm):
#   APP_ROOT/releases/<id>   unpacked releases (the last 3 are kept)
#   APP_ROOT/shared/.env     your settings, kept between releases
#   APP_ROOT/shared/storage  uploads, logs, sessions cache, kept between releases
#   APP_ROOT/current         link to the live release; point the domain's document root at APP_ROOT/current/public
set -eu
ZIP=${1:?usage: sh activate.sh /path/to/hgrm-release.zip}
APP_ROOT=${APP_ROOT:-$HOME/hgrm}
MIN_PHP=80300

fail() { echo "ERROR: $*" >&2; exit 1; }

# 1. Find a PHP binary new enough. cPanel's command-line "php" can be older than the domain's PHP.
if [ -z "${PHP_BIN:-}" ]; then
  for c in /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php \
           /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php php; do
    if command -v "$c" >/dev/null 2>&1 && "$c" -r "exit(PHP_VERSION_ID >= $MIN_PHP ? 0 : 1);" 2>/dev/null; then
      PHP_BIN=$c; break
    fi
  done
fi
[ -n "${PHP_BIN:-}" ] || fail "PHP 8.3 or newer was not found on this server (found: $(php -r 'echo PHP_VERSION;' 2>/dev/null || echo none)).
In cPanel open MultiPHP Manager (or Select PHP Version) and set this domain to PHP 8.4 or 8.3, then run this again.
If the command-line PHP stays older, set PHP_BIN to the full path of PHP 8.3+, e.g. PHP_BIN=/opt/cpanel/ea-php84/root/usr/bin/php"
"$PHP_BIN" -r "exit(PHP_VERSION_ID >= $MIN_PHP ? 0 : 1);" || fail "$PHP_BIN is PHP $("$PHP_BIN" -r 'echo PHP_VERSION;'); HGRM needs 8.3 or newer. Switch the domain to PHP 8.4 or 8.3 in cPanel's MultiPHP Manager."
echo "Using $PHP_BIN (PHP $("$PHP_BIN" -r 'echo PHP_VERSION;'))"

missing=$("$PHP_BIN" -r 'foreach (["pdo_mysql","mbstring","openssl","dom","fileinfo","tokenizer","ctype","xml","curl","zip"] as $e) if (!extension_loaded($e)) echo "$e ";')
[ -z "$missing" ] || fail "PHP extensions missing: $missing- turn them on in cPanel's Select PHP Version > Extensions (or ask your host)."
command -v unzip >/dev/null 2>&1 || fail "unzip is not available on this server"
[ "$ZIP" = "--check" ] && { echo "Server check passed."; exit 0; }
[ -f "$ZIP" ] || fail "release zip not found: $ZIP"

# 2. Shared settings and storage, created on the first run
mkdir -p "$APP_ROOT/releases" "$APP_ROOT/shared/storage/app/public" "$APP_ROOT/shared/storage/logs" \
  "$APP_ROOT/shared/storage/framework/cache/data" "$APP_ROOT/shared/storage/framework/sessions" \
  "$APP_ROOT/shared/storage/framework/views"
ENV="$APP_ROOT/shared/.env"
if [ ! -f "$ENV" ]; then
  unzip -p "$ZIP" env.example > "$ENV"
  chmod 600 "$ENV"
  KEY=$("$PHP_BIN" -r 'echo "base64:".base64_encode(random_bytes(32));')
  sed -i "s|^APP_KEY=.*|APP_KEY=$KEY|" "$ENV"
  fail "First run: created $ENV with a new APP_KEY. Fill in APP_URL, the DB_* settings (from cPanel > MySQL Databases), HGRM_ADMIN_EMAIL/HGRM_ADMIN_PASSWORD and mail settings, then run this again."
fi
grep -q '^DB_PASSWORD=.\+' "$ENV" || fail "DB_PASSWORD is empty in $ENV. Fill in the database settings, then run this again."

# 3. Unpack the release and link shared files into it
ID=$(unzip -p "$ZIP" RELEASE 2>/dev/null || date +%Y%m%d%H%M%S)
DIR="$APP_ROOT/releases/$ID"
rm -rf "$DIR"; mkdir -p "$DIR"
unzip -q "$ZIP" -d "$DIR"
rm -rf "$DIR/storage"
ln -s "$APP_ROOT/shared/storage" "$DIR/storage"
ln -sf "$ENV" "$DIR/.env"
mkdir -p "$DIR/bootstrap/cache"

# 4. Database changes, reference data, caches
cd "$DIR"
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan db:seed --force --class='Database\Seeders\DatabaseSeeder'
"$PHP_BIN" artisan storage:link --relative 2>/dev/null || "$PHP_BIN" artisan storage:link 2>/dev/null || true
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

# 5. Switch the live link, then let running queue workers pick up the new code
ln -sfn "$DIR" "$APP_ROOT/current.new"
mv -Tf "$APP_ROOT/current.new" "$APP_ROOT/current"
"$PHP_BIN" artisan queue:restart || true

# Keep the 3 newest releases
ls -1dt "$APP_ROOT"/releases/*/ | tail -n +4 | xargs -r rm -rf
rm -f "$ZIP"
echo "HGRM release $ID is live. Document root must be: $APP_ROOT/current/public"
echo "Cron jobs (cPanel > Cron Jobs), each every minute:"
echo "  cd $APP_ROOT/current && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
echo "  cd $APP_ROOT/current && $PHP_BIN artisan queue:work --stop-when-empty --max-time=55 --tries=3 >> /dev/null 2>&1"
