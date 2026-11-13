# Northern Parks: Drupal 7 to Drupal 11 migration

A working migration of a legacy Drupal 7 site into Drupal 11, built to show the full path a government web team follows for each legacy site: audit, content model, scripted migration, verification and rollback.

The source site, "Northern Parks", is fictional. Its parks, notices and brochures are demo content and do not represent any real park or government.

## What gets migrated

| Drupal 7 source | Drupal 11 destination | Migration |
| --- | --- | --- |
| Region vocabulary (5 terms) | Region vocabulary | `parks_region_terms` |
| Managed files (PDF brochures) | Managed files | `parks_files` |
| Basic page nodes | Basic page nodes | `parks_page` |
| Park nodes (region, campsites, season, brochure) | Park nodes | `parks_park` |
| Park notice nodes (region, notice type) | Park notice nodes | `parks_notice` |
| URL aliases | Path aliases | `parks_url_alias` |

Node, term and file IDs are preserved, so existing links and aliases keep working.

## How it works

- **Source:** Drupal 7.103 (the final Drupal 7 release) on PHP 8.1, seeded by `scripts/seed-d7.php` in the source project.
- **Snapshot:** the D7 database is exported and imported into the D11 project as a second database (`d7`). The D7 files directory is copied to `legacy/`. The live legacy site is never touched during migration.
- **Target content model:** built in code by `scripts/d11-content-model.php`, then exported to `config/sync` so it deploys through Git like any other change.
- **Migrations:** YAML definitions in `web/modules/custom/parks_migrate/migrations`, using core Drupal 7 source plugins (`d7_node`, `d7_taxonomy_term`, `d7_file`, `d7_url_alias`) and process plugins (`sub_process`, `migration_lookup`, `static_map`, `file_copy`, `callback`).
- **Tooling:** DDEV, Composer, Drush, Git.

## Result

36 of 36 source records migrated with 0 failures. Node, unpublished, term, file and alias counts match the Drupal 7 source exactly. See the [case study](docs/CASE-STUDY.md).

## Run it

Requires DDEV. From a folder containing this kit:

```bash
bash kit/setup/01-d7-source.sh     # build the Drupal 7 source, then finish install in the browser
bash kit/setup/01b-d7-seed.sh      # seed content, export the D7 snapshot
bash kit/setup/02-d11-target.sh    # build Drupal 11, content model, import snapshot
cd parks-d11
bash scripts/03-migrate.sh         # run migrations in dependency order
bash scripts/04-verify.sh          # compare source and destination counts
bash scripts/05-rollback.sh        # undo everything (optional)
```

The migration database connection lives in `settings.php`, which is not committed:

```php
$databases['migrate']['default'] = [
  'database' => 'd7', 'username' => 'root', 'password' => 'root',
  'host' => 'db', 'port' => '3306', 'driver' => 'mysql', 'prefix' => '',
];
```

## Documentation

- [Case study](docs/CASE-STUDY.md): the problem, approach, verification results and what went wrong
- [Runbook](docs/RUNBOOK.md): release steps, verification and rollback
- [Field mapping](docs/FIELD-MAPPING.md): every Drupal 7 field and where it lands
- [Known issues](docs/KNOWN-ISSUES.md): legacy data problems and how the migration handles them

## Author

Tyler Paul, West Coast Online Services. linkedin.com/in/wcostyler-dev
