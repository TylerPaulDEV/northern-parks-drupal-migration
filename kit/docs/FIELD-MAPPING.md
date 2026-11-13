# Field mapping

How each Drupal 7 field maps to Drupal 11, and what the migration does to it on the way.

## Park (`park`)

| Drupal 7 field | D7 type | Drupal 11 field | D11 type | Process |
| --- | --- | --- | --- | --- |
| title | node title | title | string | `callback: trim` |
| body | text_with_summary | body | text_with_summary | `sub_process`; format `static_map` (filtered_html to basic_html) |
| field_region | taxonomy_term_reference | field_region | entity_reference (taxonomy_term, region) | `migration_lookup` on `parks_region_terms` |
| field_campsites | number_integer | field_campsites | integer | `sub_process`; empty stays empty |
| field_season | text | field_season | string | `sub_process`; D7 format column dropped |
| field_brochure | file | field_brochure | file | `migration_lookup` on `parks_files`; display and description kept |
| status, promote, sticky, created, changed | node properties | same | same | direct |
| uid | node author | uid | entity_reference (user) | default to user 1 (users are out of scope) |

## Park notice (`park_notice`)

| Drupal 7 field | D7 type | Drupal 11 field | D11 type | Process |
| --- | --- | --- | --- | --- |
| title | node title | title | string | `callback: trim` |
| body | text_with_summary | body | text_with_summary | as for Park |
| field_region | taxonomy_term_reference | field_region | entity_reference | `migration_lookup`; optional, empty for site-wide notices |
| field_notice_type | list_text | field_notice_type | list_string | `sub_process`; same allowed values |

## Basic page (`page`)

Title, body and node properties, as above.

## Taxonomy: Region

| Drupal 7 | Drupal 11 | Process |
| --- | --- | --- |
| tid | tid | preserved |
| name | name | `callback: trim` |
| description, format | description | format set to basic_html |
| weight | weight | direct |

## Files

| Drupal 7 | Drupal 11 | Process |
| --- | --- | --- |
| fid | fid | preserved |
| uri (public://brochures/...) | uri (public://brochures/...) | `file_copy` from `legacy/sites/default/files` |
| filename, filemime, status, timestamp | same | direct |

## URL aliases

| Drupal 7 | Drupal 11 | Process |
| --- | --- | --- |
| source (node/12) | path (/node/12) | prefix slash |
| alias (parks/burbot-bay) | alias (/parks/burbot-bay) | prefix slash |

## Out of scope

Users, comments, revisions history beyond the current revision, and menus. On a real site each would get its own migration and its own line in this table.
