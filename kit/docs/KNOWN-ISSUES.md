# Known issues

Legacy data problems planned for in the content audit, how the migration handles each one, and what verification showed.

| # | Issue planned for | Risk if migrated as-is | Handling | Result |
| --- | --- | --- | --- | --- |
| 1 | Region term seeded as " Dehcho " with stray spaces | Duplicate-looking terms, broken filters and sorting | `callback: trim` on term names | Drupal 7's `taxonomy_term_save()` had already trimmed the name, so the source held 0 dirty names. The trim stays as a safeguard for sites where names were imported directly into the database |
| 2 | Text format IDs differ (`filtered_html` in D7, `basic_html` in D11) | Body text saved with a format that does not exist, so it renders blank | `static_map` with a `basic_html` fallback | All 14 migrated bodies use `basic_html` |
| 3 | Legacy markup in a park body (`<font>`, `<center>`) | Invalid HTML, inconsistent styling, accessibility problems | Kept in the stored value; Basic HTML strips disallowed tags on output | Flagged for content cleanup rather than silently rewritten |
| 4 | Day-use park has no campsite count | A false zero would tell visitors there are no sites | `sub_process` keeps the field empty instead of writing 0 | Field empty on Cloudberry Hills |
| 5 | Site-wide notice has no region | Lookup failure or a stub term created | `no_stub: true` on the lookup | Field empty; no stub terms (5 of 5 terms, no extras) |
| 6 | One notice is an unpublished draft | Draft published on the new site | `status` mapped directly | 1 unpublished in D7, 1 in D11 |
| 7 | Files live on the old server's file system | Missing PDFs after migration | Files copied to `legacy/` and imported with `file_copy` | 4 of 4 files |

## Found during the build

Problems hit while building and running the migration, with cause and fix.

| Date | Symptom | Cause | Fix |
| --- | --- | --- | --- |
| 2026-11-13 | Seed step failed: "Could not open input file: scripts/seed-d7.php" | `ddev exec` runs commands from the docroot (`web/`), not the project root, so the relative path didn't resolve | Called the script by its absolute container path, `/var/www/html/scripts/seed-d7.php` |
| 2026-11-13 | Content model script stopped: "Attempt to create a field without a field_name" | The script assumed the standard profile's shared `node.body` field storage existed. On this Drupal 11.4 install it did not | Script now creates the `body` storage when missing and passes `field_name` and `entity_type` explicitly. Resumed from the failed step with `02b-d11-continue.sh` instead of reinstalling |
| 2026-11-13 | Re-run of the content model created a `page` content type | The install had no Basic page type at all, so the two D7 pages had nowhere to land | Added `page` to the content model with a body field before running the migration. Caught before migrating, so no failed rows |
