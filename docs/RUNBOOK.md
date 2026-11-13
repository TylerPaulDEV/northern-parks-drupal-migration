# Runbook: Northern Parks migration release

How this migration is released, checked and rolled back. Written as it would be for a production cutover.

## 1. Change summary

| Item | Detail |
| --- | --- |
| Change | Move Northern Parks from Drupal 7.103 to Drupal 11 |
| Scope | 2 content types plus basic pages, 1 vocabulary, managed files, URL aliases |
| Out of scope | Users, comments, menus, revision history |
| Method | Core Migrate API with custom YAML migrations (`parks_migrate` module) |
| Deployment | Git: code and `config/sync`; content by Drush migration |
| Rollback | `migrate:rollback` in reverse order; D7 site stays live until sign-off |

## 2. Before the release

1. Freeze content edits on the Drupal 7 site and announce the window.
2. Take the D7 snapshot: `ddev export-db --file=d7-source.sql.gz` and copy `sites/default/files`.
3. Deploy the D11 code and import config: `drush config:import -y`.
4. Import the snapshot into the `d7` database and copy files to `legacy/`.
5. Run `drush migrate:status --tag=Parks` and confirm every migration shows Idle with 0 imported.

## 3. Release steps

Run in dependency order:

```bash
ddev drush migrate:import parks_region_terms,parks_files,parks_page,parks_park,parks_notice,parks_url_alias
```

| Order | Migration | Depends on |
| --- | --- | --- |
| 1 | parks_region_terms | none |
| 2 | parks_files | none |
| 3 | parks_page | none |
| 4 | parks_park | region terms, files |
| 5 | parks_notice | region terms |
| 6 | parks_url_alias | all node migrations |

## 4. Verification

Run `bash scripts/04-verify.sh`. A pass means:

- Node counts match per content type
- Unpublished counts match
- Region term counts match and no D11 term name has stray whitespace
- File counts match and each brochure link opens a PDF
- Alias counts match and old URLs (for example `/parks/ptarmigan-lake`) resolve
- No body uses a text format other than basic_html, full_html or plain_text
- `migrate:messages` shows no errors

Then spot-check in the browser: one park with a brochure, the day-use park, a notice with no region, and the draft notice while logged out (it must return access denied).

## 5. Rollback

If any check fails:

```bash
ddev drush migrate:rollback parks_url_alias,parks_notice,parks_park,parks_page,parks_files,parks_region_terms
```

Fix the cause, record it in `KNOWN-ISSUES.md`, and run the release steps again. Migrations are repeatable because IDs are preserved and the source snapshot does not change. The D7 site remains the live site until verification passes.

## 6. After the release

- Point DNS or the reverse proxy at the D11 site.
- Keep the D7 snapshot and files read-only for 90 days.
- Watch the 404 log for old URLs missing an alias for the first two weeks.
- Disable `migrate_drupal` and `parks_migrate` once sign-off is complete.
