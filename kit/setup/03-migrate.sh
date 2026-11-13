#!/usr/bin/env bash
# Step 3: run the migrations in dependency order. Run from the parks-d11 root.
set -euo pipefail
echo "== Before =="
ddev drush migrate:status --tag=Parks
ddev drush migrate:import parks_region_terms,parks_files,parks_page,parks_park,parks_notice,parks_url_alias
echo "== After =="
ddev drush migrate:status --tag=Parks
ddev drush cr
echo "Check: https://parks-d11.ddev.site/parks/ptarmigan-lake"
echo "Next: bash scripts/04-verify.sh"
