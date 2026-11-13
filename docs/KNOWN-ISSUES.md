# Known issues

Legacy data problems found during the content audit, and how the migration handles each one.

| # | Issue in Drupal 7 | Risk if migrated as-is | Handling |
| --- | --- | --- | --- |
| 1 | Region term " Dehcho " has leading and trailing spaces | Duplicate-looking terms, broken filters and sorting | `callback: trim` on term names; verified by `04-verify.sh` |
| 2 | Text format IDs differ (`filtered_html` in D7, `basic_html` in D11) | Body text saved with a format that does not exist, so it renders blank | `static_map` with a `basic_html` fallback |
| 3 | Legacy markup in park bodies (`<font>`, `<center>`) | Invalid HTML, inconsistent styling, accessibility problems | Kept in the stored value; Basic HTML strips disallowed tags on output. Flagged for content cleanup |
| 4 | Day-use park has no campsite count | A false zero would tell visitors there are no sites | `sub_process` keeps the field empty instead of writing 0 |
| 5 | Site-wide notice has no region | Lookup failure or a stub term created | `no_stub: true` on the lookup, so the field stays empty |
| 6 | One notice is an unpublished draft | Draft content published on the new site | `status` mapped directly; verified by the unpublished count |
| 7 | Files live on the old server's file system | Missing PDFs after migration | Files copied to `legacy/` and imported with `file_copy`; counts verified |

## Found during the build

Issues hit while building and running the migration, with cause and fix.

| Date | Symptom | Cause | Fix |
| --- | --- | --- | --- |
| 2026-11-13 | Seed step failed: "Could not open input file: scripts/seed-d7.php" | `ddev exec` runs commands from the docroot (`web/`), not the project root, so the relative path didn't resolve | Called the script by its absolute container path, `/var/www/html/scripts/seed-d7.php` |
| 2026-11-13 | Content model script stopped: "Attempt to create a field without a field_name" | The script assumed the standard profile's shared `node.body` field storage existed. On this Drupal 11.4 install it did not, so the body field was created with no storage | Script now creates the `body` storage when it is missing and passes `field_name` and `entity_type` explicitly. Re-ran from the failed step with `02b-d11-continue.sh` |
