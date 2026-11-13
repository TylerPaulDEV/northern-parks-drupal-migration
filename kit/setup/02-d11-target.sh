#!/usr/bin/env bash
# Step 2: build the Drupal 11 target site (parks-d11) and its content model.
set -euo pipefail
KIT="$(cd "$(dirname "$0")/.." && pwd)"
BASE="$(dirname "$KIT")"
D11="$BASE/parks-d11"

[ -f "$BASE/d7-source.sql.gz" ] || { echo "Missing $BASE/d7-source.sql.gz. Run step 1b first."; exit 1; }

mkdir -p "$D11"
cd "$D11"
if [ ! -f composer.json ]; then
  ddev config --project-name=parks-d11 --project-type=drupal11 --docroot=web
  ddev start -y
  ddev composer create-project drupal/recommended-project
  ddev composer require drush/drush
else
  ddev start -y
fi

ddev drush site:install standard --site-name="Northern Parks" \
  --account-name=admin --account-pass=admin -y

# Config sync directory under version control, plus the legacy DB connection.
chmod u+w web/sites/default web/sites/default/settings.php
mkdir -p config/sync
cat >> web/sites/default/settings.php <<'PHP'

// Northern Parks migration settings.
$settings['config_sync_directory'] = '../config/sync';
$databases['migrate']['default'] = [
  'database' => 'd7',
  'username' => 'root',
  'password' => 'root',
  'host' => 'db',
  'port' => '3306',
  'driver' => 'mysql',
  'prefix' => '',
];
PHP

echo "Importing the Drupal 7 snapshot into a second database (d7)..."
ddev import-db --database=d7 --file="$BASE/d7-source.sql.gz"

echo "Copying legacy files..."
mkdir -p legacy/sites/default
rm -rf legacy/sites/default/files
cp -R "$BASE/parks-d7/web/sites/default/files" legacy/sites/default/files

echo "Adding project code..."
mkdir -p web/modules/custom scripts docs
cp -R "$KIT/d11/web/modules/custom/parks_migrate" web/modules/custom/
cp "$KIT/d11/scripts/"* scripts/
cp -R "$KIT/docs/"* docs/
cp "$KIT/README.md" README.md
cp "$KIT/d11/gitignore" .gitignore
cp "$KIT/setup/03-migrate.sh" "$KIT/setup/04-verify.sh" "$KIT/setup/05-rollback.sh" scripts/

ddev drush php:script /var/www/html/scripts/d11-content-model.php
ddev drush en migrate migrate_drupal parks_migrate -y
ddev drush cr
ddev drush config:export -y

if ! command -v git >/dev/null; then
  echo "Git is not installed. Skipping the first commit."
elif [ ! -d .git ]; then
  git init -q -b main
  git config user.name >/dev/null || git config user.name "Tyler Paul"
  git config user.email >/dev/null || git config user.email "tyler@westcoastonlineservices.ca"
  git add -A
  git commit -qm "Drupal 11 codebase, Northern Parks content model and migration module"
  echo "Git repository initialized with first commit."
fi

echo
echo "Drupal 11 target is ready: https://parks-d11.ddev.site"
echo "Next: bash scripts/03-migrate.sh   (run from $D11)"
