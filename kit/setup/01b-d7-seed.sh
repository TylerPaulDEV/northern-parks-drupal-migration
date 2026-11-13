#!/usr/bin/env bash
# Step 1b: seed the Drupal 7 site and export its database and files.
set -euo pipefail
KIT="$(cd "$(dirname "$0")/.." && pwd)"
BASE="$(dirname "$KIT")"
cd "$BASE/parks-d7"

cp "$KIT/d7/seed-d7.php" scripts/
# ddev exec starts in the docroot (web/), so use the absolute container path.
ddev exec php /var/www/html/scripts/seed-d7.php

echo "Exporting the Drupal 7 database snapshot..."
ddev export-db --file="$BASE/d7-source.sql.gz"
echo "Saved $BASE/d7-source.sql.gz"
echo
echo "Check the legacy site: https://parks-d7.ddev.site/parks/ptarmigan-lake"
echo "Next: bash $KIT/setup/02-d11-target.sh"
