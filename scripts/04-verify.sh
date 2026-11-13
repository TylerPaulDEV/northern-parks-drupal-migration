#!/usr/bin/env bash
# Step 4: compare source and destination counts. Run from the parks-d11 root.
set -euo pipefail
q() { ddev mysql -uroot -proot -N -e "$1" 2>/dev/null; }
echo "Nodes by type (D7 source | D11 destination)"
q "SELECT type, COUNT(*) FROM d7.node GROUP BY type ORDER BY type;" | sed 's/^/  D7   /'
q "SELECT type, COUNT(*) FROM db.node_field_data GROUP BY type ORDER BY type;" | sed 's/^/  D11  /'
echo "Unpublished nodes"
q "SELECT COUNT(*) FROM d7.node WHERE status = 0;" | sed 's/^/  D7   /'
q "SELECT COUNT(*) FROM db.node_field_data WHERE status = 0;" | sed 's/^/  D11  /'
echo "Region terms"
q "SELECT COUNT(*) FROM d7.taxonomy_term_data t JOIN d7.taxonomy_vocabulary v ON v.vid = t.vid WHERE v.machine_name = 'region';" | sed 's/^/  D7   /'
q "SELECT COUNT(*) FROM db.taxonomy_term_field_data WHERE vid = 'region';" | sed 's/^/  D11  /'
echo "Term names with stray whitespace"
q "SELECT COUNT(*) FROM d7.taxonomy_term_data WHERE name <> TRIM(name);" | sed 's/^/  D7   /'
q "SELECT COUNT(*) FROM db.taxonomy_term_field_data WHERE name <> TRIM(name);" | sed 's/^/  D11  /'
echo "Managed files"
q "SELECT COUNT(*) FROM d7.file_managed;" | sed 's/^/  D7   /'
q "SELECT COUNT(*) FROM db.file_managed;" | sed 's/^/  D11  /'
echo "URL aliases"
q "SELECT COUNT(*) FROM d7.url_alias;" | sed 's/^/  D7   /'
q "SELECT COUNT(*) FROM db.path_alias;" | sed 's/^/  D11  /'
echo "Body text formats in D11"
q "SELECT body_format, COUNT(*) FROM db.node__body GROUP BY body_format;" | sed 's/^/  D11  /'
echo "Migration messages (errors and warnings)"
ddev drush migrate:messages parks_park || true
ddev drush migrate:messages parks_notice || true
