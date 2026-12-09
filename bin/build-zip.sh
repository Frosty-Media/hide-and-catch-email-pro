#!/usr/bin/env bash
# Build the installable plugin zip (hide-and-catch-email-pro.zip) from the production files.
# Run `composer install --no-dev --optimize-autoloader` first so vendor/ holds only runtime dependencies.
set -euo pipefail

SLUG="hide-and-catch-email-pro"
FILES=(
  blocks
  src
  templates
  vendor
  CHANGELOG.md
  hide-catch-email-pro.php
  README.md
)

cd "$(dirname "$0")/.."

if [[ ! -f vendor/autoload.php ]]; then
  echo "vendor/autoload.php is missing; run composer install --no-dev first." >&2
  exit 1
fi

STAGING="$(mktemp -d)"
trap 'rm -rf "${STAGING}"' EXIT

mkdir "${STAGING}/${SLUG}"
cp -R "${FILES[@]}" "${STAGING}/${SLUG}/"
rm -f "${SLUG}.zip"
(cd "${STAGING}" && zip -qr -X - "${SLUG}") > "${SLUG}.zip"

echo "Built ${SLUG}.zip"
