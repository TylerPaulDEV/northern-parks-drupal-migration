#!/usr/bin/env bash
# Step 2b: resume the Drupal 11 build after the content model step.
# Safe to run more than once.
set -euo pipefail
KIT="$(cd "$(dirname "$0")/.." && pwd)"
BASE="$(dirname "$KIT")"
D11="$BASE/parks-d11"
cd "$D11"

echo "Refreshing project code from the kit..."
rm -rf web/modules/custom/parks_migrate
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
echo "Next: cd $D11 && bash scripts/03-migrate.sh"
