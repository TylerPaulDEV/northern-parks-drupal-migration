# Security check: Northern Parks test site

Prepared by Tyler Paul, December 29, 2026

The site had 83 known security problems on December 28, 2026. After updating Drupal and its supporting packages, it has none.

## What I checked

I checked my Drupal test site for software with known security problems. The site was running Drupal 11.4.12. I used Composer, the tool that installs Drupal’s packages, to compare every package with a public list of security advisories.

## What I found

The check found 83 known problems. Four were in Drupal itself:

| Advisory | Drupal’s rating | What it could allow |
| --- | --- | --- |
| SA-CORE-2026-017 | Highly critical | An attacker running their own code on the server |
| SA-CORE-2026-019 | Highly critical | Someone taking over the site through the installer, in unusual or unfinished installs |
| SA-CORE-2026-020 | Critical | Sensitive information being exposed |
| SA-CORE-2026-018 | Moderately critical | Extra help for an attacker who already has another way in |

I treated the first one as the most serious because it could give an attacker control of the site. The remaining problems were in packages that Drupal and its tools depend on.

## How I protected the site

Before making any changes, I backed up the database and confirmed that all the code was saved in Git. If the update had broken the site, I could have gone back to the last working version.

## What I changed

- Rehearsed the update first to see what it would change.
- Updated Drupal from 11.4.12 to 11.5.1, along with its supporting packages.
- Ran the database updates that came with the new version.
- Updated two remaining packages, composer/installers and symfony/cache.
- Saved the 14 site settings that the update changed.

## What got in the way

The first rehearsal was blocked. Drupal’s recommended package list only allowed version 2.12 of a package called masterminds/html5, and new security warnings about that version had been published the same day. Composer refused to install it.

I considered waiting for Drupal to fix its list, ignoring the warnings, or using a newer version of the package. Waiting would have left the serious Drupal problems open, and ignoring the warnings would have meant installing a package with known problems. I used the newer version, 2.15.1, by adding a temporary override.

## How I tested it

After the update, I opened the home page and two park pages. I checked each park’s region, campsites, season and brochure link. Everything worked.

## Result

A final check found no known security problems. The changes are saved in Git and published to the project’s GitHub repository.

## Still to do

- [ ] Remove the masterminds/html5 override once Drupal’s recommended list accepts a fixed version.
- [ ] Repeat this check every month, and sooner when Drupal announces a critical update.

I did this work with step-by-step guidance from an AI assistant, which also helped write this report.
