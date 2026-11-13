<?php

/**
 * @file
 * Builds the Drupal 11 target content model for the Northern Parks migration.
 *
 * Creates the Region vocabulary, the Park and Park notice content types and
 * their fields, with form and view displays. Safe to run more than once.
 * After running, export the result with `ddev drush config:export -y` so the
 * model lives in config/sync under version control.
 *
 * Run from the parks-d11 project root:
 *   ddev drush php:script /var/www/html/scripts/d11-content-model.php
 */

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Vocabulary;

$display_repo = \Drupal::service('entity_display.repository');

if (!Vocabulary::load('region')) {
  Vocabulary::create([
    'vid' => 'region',
    'name' => 'Region',
    'description' => 'Administrative regions used to group parks.',
  ])->save();
  print "Created vocabulary: region\n";
}

$types = [
  // Basic page ships with the standard profile, but needs a body field here
  // because the profile did not leave a shared body storage on this install.
  'page' => ['Basic page', 'Static pages such as About and visitor guidelines.'],
  'park' => ['Park', 'A territorial park or campground.'],
  'park_notice' => ['Park notice', 'Closures, advisories and news for park visitors.'],
];
foreach ($types as $id => [$label, $description]) {
  if (!NodeType::load($id)) {
    NodeType::create([
      'type' => $id,
      'name' => $label,
      'description' => $description,
    ])->save();
    print "Created content type: $id\n";
  }
  // Body field storage: reuse it if the install profile created one, else
  // create it. (Drupal 11.4 standard did not leave a shared node.body storage.)
  if (!FieldStorageConfig::loadByName('node', 'body')) {
    FieldStorageConfig::create([
      'field_name' => 'body',
      'entity_type' => 'node',
      'type' => 'text_with_summary',
      'cardinality' => 1,
    ])->save();
    print "Created field storage: body\n";
  }
  if (!FieldConfig::loadByName('node', $id, 'body')) {
    FieldConfig::create([
      'field_name' => 'body',
      'entity_type' => 'node',
      'bundle' => $id,
      'label' => 'Body',
      'settings' => ['display_summary' => TRUE],
    ])->save();
  }
  $display_repo->getFormDisplay('node', $id, 'default')
    ->setComponent('body', ['type' => 'text_textarea_with_summary', 'weight' => 5])
    ->save();
  $display_repo->getViewDisplay('node', $id, 'default')
    ->setComponent('body', ['type' => 'text_default', 'label' => 'hidden', 'weight' => 0])
    ->save();
}

/**
 * Creates a field storage (once) and attaches it to bundles with displays.
 */
function parks_field(string $name, string $type, array $bundles, string $label, array $storage_settings, array $field_settings, string $widget, string $formatter, int $weight): void {
  $display_repo = \Drupal::service('entity_display.repository');
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => $type,
      'cardinality' => 1,
      'settings' => $storage_settings,
    ])->save();
    print "Created field storage: $name\n";
  }
  foreach ($bundles as $bundle) {
    if (!FieldConfig::loadByName('node', $bundle, $name)) {
      FieldConfig::create([
        'field_name' => $name,
        'entity_type' => 'node',
        'bundle' => $bundle,
        'label' => $label,
        'settings' => $field_settings,
      ])->save();
    }
    $display_repo->getFormDisplay('node', $bundle, 'default')
      ->setComponent($name, ['type' => $widget, 'weight' => $weight])
      ->save();
    $display_repo->getViewDisplay('node', $bundle, 'default')
      ->setComponent($name, ['type' => $formatter, 'label' => 'inline', 'weight' => $weight])
      ->save();
  }
}

parks_field('field_region', 'entity_reference', ['park', 'park_notice'], 'Region',
  ['target_type' => 'taxonomy_term'],
  ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['region' => 'region']]],
  'options_select', 'entity_reference_label', 1);

parks_field('field_campsites', 'integer', ['park'], 'Campsites',
  [],
  ['min' => 0],
  'number', 'number_integer', 2);

parks_field('field_season', 'string', ['park'], 'Season',
  ['max_length' => 255],
  [],
  'string_textfield', 'string', 3);

parks_field('field_brochure', 'file', ['park'], 'Brochure',
  ['uri_scheme' => 'public', 'display_field' => TRUE, 'display_default' => TRUE],
  ['file_extensions' => 'pdf', 'file_directory' => 'brochures', 'description_field' => TRUE],
  'file_generic', 'file_default', 4);

parks_field('field_notice_type', 'list_string', ['park_notice'], 'Notice type',
  ['allowed_values' => [
    'closure' => 'Closure',
    'fire' => 'Fire advisory',
    'wildlife' => 'Wildlife',
    'general' => 'General',
  ]],
  [],
  'options_select', 'list_default', 2);

print "Content model ready.\n";
