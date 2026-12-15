#!/bin/sh
# Builds an upload-ready release zip for cPanel hosting (no Docker): PHP dependencies installed,
# CSS/JS built, tests and development files left out. Needs PHP 8.3+, Composer and Node 22.
# Usage: deploy/cpanel/build-release.sh [output-dir]      (run from the repository root)
set -eu
OUT=$(mkdir -p "${1:-dist}" && cd "${1:-dist}" && pwd)
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
ID=${RELEASE_ID:-$(date -u +%Y%m%d%H%M%S)-$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo local)}
STAGE=$(mktemp -d)
trap 'rm -rf "$STAGE"' EXIT

cd "$ROOT/backend"
npm ci --no-audit --no-fund
npm run build

mkdir -p "$STAGE/hgrm"
# Copy the app without development-only and machine-specific files
tar -cf - --exclude=./node_modules --exclude=./vendor --exclude=./tests --exclude=./docker \
  --exclude=./Dockerfile --exclude=./phpunit.xml --exclude='./.env*' --exclude=./public/hot \
  --exclude='./storage/logs/*' --exclude='./storage/framework/*/*' --exclude='./bootstrap/cache/*.php' \
  --exclude=./database/database.sqlite . | tar -xf - -C "$STAGE/hgrm"
cd "$STAGE/hgrm"
composer install --no-dev --prefer-dist --optimize-autoloader --classmap-authoritative --no-interaction --no-progress
cp "$ROOT/deploy/cpanel/activate.sh" "$ROOT/deploy/cpanel/env.example" .
echo "$ID" > RELEASE

ZIP="$OUT/hgrm-release-$ID.zip"
rm -f "$ZIP"
(cd "$STAGE/hgrm" && zip -qr "$ZIP" . -x "*/.git/*" "*/.github/*")
echo "$ZIP"
