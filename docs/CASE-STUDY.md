# Case study: migrating a legacy Drupal 7 site to Drupal 11

**Result:** a Drupal 7 parks site moved to Drupal 11 with 36 of 36 source records migrated, 0 failures, IDs and URLs preserved, and every count verified against the source.

Built November 2026 by Tyler Paul. The site, "Northern Parks", is fictional demo content.

## The problem

Drupal 7 reached end of life on January 5, 2025. Organizations still running it get no security fixes. There is no in-place upgrade from 7 to 11: the content has to be moved into a new site.

I built a small legacy Drupal 7 site with the kind of content model a public-sector parks site would have, then migrated it into Drupal 11 the way a production cutover would run.

## Source site (Drupal 7.103)

| Content | Count | Fields |
| --- | --- | --- |
| Parks | 6 | Region, campsites, season, PDF brochure |
| Park notices | 6 | Region, notice type (closure, fire, wildlife, general) |
| Basic pages | 2 | Body |
| Region terms | 5 | Name, description, weight |
| Brochure PDFs | 4 | Managed files |
| URL aliases | 13 | e.g. `/parks/ptarmigan-lake` |

I seeded it with problems real legacy sites have: deprecated HTML, a day-use park with no campsite count, a notice with no region, and an unpublished draft.

## Approach

1. **Snapshot, don't touch live.** Exported the D7 database and files and imported them into the D11 project as a second database. The legacy site stays live and unchanged until sign-off.
2. **Content model in code.** A script builds the D11 types and fields, then Drush exports them to `config/sync`, so the model deploys through Git like any other change.
3. **Custom migrations, not the one-click upgrade.** Six YAML migrations using core Drupal 7 source plugins. Each field has an explicit mapping (see [FIELD-MAPPING.md](FIELD-MAPPING.md)), so nothing arrives by accident.
4. **Dependency order.** Terms and files first, then nodes that reference them, then URL aliases that point at the nodes.
5. **Verify against the source.** A script compares D7 and D11 counts directly in the two databases.
6. **Rollback ready.** One command removes everything the migration created, in reverse order.

## Key mapping decisions

- **IDs preserved** for nodes, terms and files, so existing links and aliases keep working.
- **Text formats mapped** from D7 `filtered_html` to D11 `basic_html`. Without this, body text renders blank.
- **Empty stays empty.** The day-use park keeps a blank campsite count instead of a misleading 0.
- **No stub terms.** A notice with no region keeps an empty field instead of creating a placeholder term.
- **Status carried over.** The draft notice stays unpublished.

## Verification

| Check | Drupal 7 | Drupal 11 |
| --- | --- | --- |
| Basic pages | 2 | 2 |
| Parks | 6 | 6 |
| Park notices | 6 | 6 |
| Unpublished nodes | 1 | 1 |
| Region terms | 5 | 5 |
| Managed files | 4 | 4 |
| URL aliases | 13 | 13 |
| Migration errors | n/a | 0 |

All 14 migrated bodies use the `basic_html` format.

## Problems hit and fixed

Three issues came up during the build. Each is logged with symptom, cause and fix in [KNOWN-ISSUES.md](KNOWN-ISSUES.md):

1. A seed script failed because `ddev exec` runs from the docroot. Fixed with an absolute path.
2. The content model script failed because this Drupal 11.4 install had no shared body field storage. Fixed the script and resumed from the failed step rather than reinstalling.
3. The same install had no Basic page type. Caught and fixed before the migration ran, so no rows failed.

One planned data issue turned out not to exist: Drupal 7's API had already trimmed the whitespace I seeded into a term name. The trim step stays in the migration as a safeguard, and the log says so rather than claiming a fix.

## What I'd add at production scale

- Users, menus and revision history as separate migrations
- A content cleanup pass for deprecated HTML, with an accessibility check against WCAG 2.1 AA
- Redirects for any old URL patterns that don't map one to one
- `migrate:import --update` runs for content edited during the freeze window
- A CI job that runs the migration against a fresh snapshot on every merge

## Stack

Drupal 7.103 on PHP 8.1, Drupal 11.4, MariaDB 11.8, DDEV 1.25 on WSL2, Composer, Drush 13, Git. Core Migrate, Migrate Drupal, and process plugins `sub_process`, `migration_lookup`, `static_map`, `file_copy` and `callback`.
