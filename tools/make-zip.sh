#!/bin/bash
# Builds the upload package for the host: dist/barbershop-upload-YYYYMMDD.zip
# Contents = everything under site/ EXCEPT local/private data:
#   app/config.php (DB password, keys, debug), app/storage/* (sessions, logs, cache, backups),
#   uploads/* (local test uploads), .DS_Store. The empty folders are kept through their .htaccess files.
# The script then lists the zip and refuses to finish if anything private slipped in.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/dist"
ZIP="$OUT/barbershop-upload-$(date +%Y%m%d).zip"
mkdir -p "$OUT"
rm -f "$ZIP"

cd "$ROOT/site"
zip -qr -X "$ZIP" . \
  -x "app/config.php" "app/storage/*" "uploads/*" "*.DS_Store" "*/.DS_Store" "*.log" "*/.git/*"
# Keep the private folders (empty) with their deny rules.
zip -q -X "$ZIP" app/storage/.htaccess app/storage/cache/.htaccess app/storage/sessions/.htaccess \
  app/storage/logs/.htaccess app/storage/backups/.htaccess uploads/.htaccess uploads/.gitkeep

# Safety check.
LIST="$(unzip -Z1 "$ZIP")"
BAD="$( { echo "$LIST" | grep -E '^app/config\.php$|sess_|\.log$|\.DS_Store|local-credentials|\.sql\.gz$' ; echo "$LIST" | grep -E '^(app/storage|uploads)/' | grep -vE '/(\.htaccess|\.gitkeep)$|/$' ; } || true)"
if [ -n "$BAD" ]; then
  echo "REFUSED: private files in the package:"; echo "$BAD"; rm -f "$ZIP"; exit 1
fi
for need in index.php cron.php .htaccess install/index.php app/bootstrap.php app/.htaccess app/database/schema.sql app/storage/sessions/.htaccess uploads/.htaccess; do
  echo "$LIST" | grep -qx "$need" || { echo "MISSING in package: $need"; rm -f "$ZIP"; exit 1; }
done
echo "OK: $ZIP ($(echo "$LIST" | wc -l | tr -d ' ') files, $(du -h "$ZIP" | cut -f1))"
