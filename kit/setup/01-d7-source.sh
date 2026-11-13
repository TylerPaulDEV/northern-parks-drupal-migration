#!/usr/bin/env bash
# Step 1: build the legacy Drupal 7 source site (parks-d7).
set -euo pipefail
KIT="$(cd "$(dirname "$0")/.." && pwd)"
BASE="$(dirname "$KIT")"
D7="$BASE/parks-d7"

mkdir -p "$D7"
cd "$D7"
if [ ! -d web ]; then
  echo "Downloading Drupal 7.103 (final Drupal 7 release)..."
  curl -fsSL https://ftp.drupal.org/files/projects/drupal-7.103.tar.gz -o drupal7.tar.gz
  tar xzf drupal7.tar.gz
  mv drupal-7.103 web
  rm drupal7.tar.gz
fi
mkdir -p scripts
cp "$KIT/d7/seed-d7.php" scripts/

ddev config --project-name=parks-d7 --project-type=drupal7 --docroot=web --php-version=8.1
ddev start -y

cat <<MSG

------------------------------------------------------------
Drupal 7 is running. Finish the install in your browser:

  https://parks-d7.ddev.site/install.php

  1. Choose "Standard", then "English".
  2. Site name: Northern Parks (legacy Drupal 7)
  3. Username: admin   Password: admin   Email: admin@example.com
  4. Default country: Canada. Time zone: America/Edmonton.

When the browser says "Drupal installation complete", run:

  bash $KIT/setup/01b-d7-seed.sh
------------------------------------------------------------
MSG
