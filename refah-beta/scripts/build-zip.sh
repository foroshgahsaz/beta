#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${ROOT}/../refah-beta.zip"
rm -f "$OUT"
cd "$ROOT"
php "${COMPOSER_BIN:-/tmp/composer}" install --no-dev --optimize-autoloader --quiet
zip -r "$OUT" . \
  -x 'vendor/bin/*' \
  -x '.git/*' \
  -x '.phpunit.cache/*' \
  -x 'tests/*' \
  -x 'composer-setup.php'
echo "Created $OUT"