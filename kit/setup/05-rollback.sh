#!/usr/bin/env bash
# Rollback: remove all migrated content in reverse dependency order.
set -euo pipefail
ddev drush migrate:rollback parks_url_alias,parks_notice,parks_park,parks_page,parks_files,parks_region_terms
ddev drush migrate:status --tag=Parks
