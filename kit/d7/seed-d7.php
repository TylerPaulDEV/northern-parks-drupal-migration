<?php

/**
 * @file
 * Seeds the legacy Drupal 7 "Northern Parks" demo site.
 *
 * Builds the content model (Region vocabulary, Park and Park notice content
 * types, fields) and creates fictional content, including a few deliberate
 * legacy-data problems for the migration to handle.
 *
 * Run from the parks-d7 project root:
 *   ddev exec php scripts/seed-d7.php
 *
 * All parks in this file are fictional demo content.
 */

define('DRUPAL_ROOT', '/var/www/html/web');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'parks-d7.ddev.site';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['SERVER_SOFTWARE'] = 'cli';
chdir(DRUPAL_ROOT);
require_once DRUPAL_ROOT . '/includes/bootstrap.inc';
drupal_bootstrap(DRUPAL_BOOTSTRAP_FULL);

$GLOBALS['user'] = user_load(1);

if (variable_get('parks_seeded', FALSE)) {
  print "Already seeded. Nothing to do.\n";
  exit(0);
}

/* ------------------------------------------------------------------ */
/* Content model                                                       */
/* ------------------------------------------------------------------ */

// Region vocabulary.
$vocab = taxonomy_vocabulary_machine_name_load('region');
if (!$vocab) {
  $vocab = (object) [
    'name' => 'Region',
    'machine_name' => 'region',
    'description' => 'Administrative regions used to group parks.',
  ];
  taxonomy_vocabulary_save($vocab);
}

// Content types.
$types = [
  'park' => ['Park', 'A territorial park or campground.'],
  'park_notice' => ['Park notice', 'Closures, advisories and news for park visitors.'],
];
foreach ($types as $machine => $info) {
  if (!node_type_load($machine)) {
    $type = node_type_set_defaults([
      'type' => $machine,
      'name' => $info[0],
      'base' => 'node_content',
      'description' => $info[1],
      'custom' => 1,
      'modified' => 1,
      'locked' => 0,
    ]);
    node_type_save($type);
    node_add_body_field($type);
    // Hide comments on these types.
    variable_set('comment_' . $machine, 0);
  }
}
node_types_rebuild();

// Field storage.
$fields = [
  'field_region' => [
    'type' => 'taxonomy_term_reference',
    'cardinality' => 1,
    'settings' => ['allowed_values' => [['vocabulary' => 'region', 'parent' => 0]]],
  ],
  'field_campsites' => [
    'type' => 'number_integer',
    'cardinality' => 1,
  ],
  'field_season' => [
    'type' => 'text',
    'cardinality' => 1,
    'settings' => ['max_length' => 255],
  ],
  'field_brochure' => [
    'type' => 'file',
    'cardinality' => 1,
    'settings' => ['uri_scheme' => 'public', 'display_field' => 1, 'display_default' => 1],
  ],
  'field_notice_type' => [
    'type' => 'list_text',
    'cardinality' => 1,
    'settings' => [
      'allowed_values' => [
        'closure' => 'Closure',
        'fire' => 'Fire advisory',
        'wildlife' => 'Wildlife',
        'general' => 'General',
      ],
    ],
  ],
];
foreach ($fields as $name => $def) {
  if (!field_info_field($name)) {
    field_create_field(['field_name' => $name] + $def);
  }
}

// Field instances.
$instances = [
  ['field_region', 'park', 'Region', 'options_select', []],
  ['field_campsites', 'park', 'Campsites', 'number', ['min' => 0]],
  ['field_season', 'park', 'Season', 'text_textfield', ['text_processing' => 0]],
  ['field_brochure', 'park', 'Brochure', 'file_generic', ['file_extensions' => 'pdf', 'file_directory' => 'brochures', 'description_field' => 1]],
  ['field_region', 'park_notice', 'Region', 'options_select', []],
  ['field_notice_type', 'park_notice', 'Notice type', 'options_select', []],
];
foreach ($instances as $i) {
  list($name, $bundle, $label, $widget, $settings) = $i;
  if (!field_info_instance('node', $name, $bundle)) {
    field_create_instance([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => $bundle,
      'label' => $label,
      'widget' => ['type' => $widget],
      'settings' => $settings,
    ]);
  }
}

/* ------------------------------------------------------------------ */
/* Helpers                                                             */
/* ------------------------------------------------------------------ */

/**
 * Builds a minimal one-page PDF with a line of text.
 */
function parks_pdf($text) {
  $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
  $stream = "BT /F1 16 Tf 72 720 Td ($text) Tj 0 -28 Td (Fictional demo brochure. Not a real park.) Tj ET";
  $objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
    "<< /Length " . strlen($stream) . " >>\nstream\n$stream\nendstream",
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
  ];
  $pdf = "%PDF-1.4\n";
  $offsets = [];
  foreach ($objects as $n => $obj) {
    $offsets[] = strlen($pdf);
    $pdf .= ($n + 1) . " 0 obj\n$obj\nendobj\n";
  }
  $xref = strlen($pdf);
  $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
  foreach ($offsets as $off) {
    $pdf .= sprintf("%010d 00000 n \n", $off);
  }
  $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
  return $pdf;
}

/**
 * Saves a node with common defaults.
 */
function parks_node($type, $title, $body, array $extra = [], $alias = NULL, $days_ago = 30, $status = 1) {
  $node = new stdClass();
  $node->type = $type;
  node_object_prepare($node);
  $node->title = $title;
  $node->language = LANGUAGE_NONE;
  $node->uid = 1;
  $node->status = $status;
  $node->created = REQUEST_TIME - ($days_ago * 86400);
  $node->changed = $node->created;
  $node->body[LANGUAGE_NONE][0] = [
    'value' => $body,
    'summary' => '',
    'format' => 'filtered_html',
  ];
  foreach ($extra as $field => $items) {
    $node->{$field}[LANGUAGE_NONE] = $items;
  }
  if ($alias) {
    $node->path = ['alias' => $alias, 'pathauto' => 0];
  }
  node_save($node);
  return $node;
}

/* ------------------------------------------------------------------ */
/* Content                                                             */
/* ------------------------------------------------------------------ */

// Regions. " Dehcho " carries stray whitespace on purpose (legacy data issue).
$region_names = ['North Slave', 'South Slave', ' Dehcho ', 'Sahtu', 'Inuvik'];
$tids = [];
foreach ($region_names as $weight => $name) {
  $term = (object) [
    'vid' => $vocab->vid,
    'name' => $name,
    'description' => 'Parks in the ' . trim($name) . ' region.',
    'format' => 'filtered_html',
    'weight' => $weight,
  ];
  taxonomy_term_save($term);
  $tids[trim($name)] = $term->tid;
}

// Brochure files.
$dir = 'public://brochures';
file_prepare_directory($dir, FILE_CREATE_DIRECTORY | FILE_MODIFY_PERMISSIONS);
$brochures = [];
foreach ([
  'ptarmigan-lake' => 'Ptarmigan Lake Territorial Park',
  'burbot-bay' => 'Burbot Bay Territorial Park',
  'wolverine-falls' => 'Wolverine Falls Territorial Park',
  'long-portage' => 'Long Portage Territorial Park',
] as $slug => $name) {
  $file = file_save_data(parks_pdf($name), "$dir/$slug-brochure.pdf", FILE_EXISTS_REPLACE);
  $brochures[$slug] = $file->fid;
}

$demo = '<p><em>Demo content. This park is fictional.</em></p>';

$parks = [
  ['ptarmigan-lake', 'Ptarmigan Lake Territorial Park', 'North Slave', 42, 'May 15 to September 15',
    '<p>A lakeside campground with a sand beach, a boat launch and a 3 km shoreline trail.</p>'],
  ['burbot-bay', 'Burbot Bay Territorial Park', 'South Slave', 28, 'May 20 to September 10',
    '<p>Sheltered bay with fish cleaning stations and a day-use picnic area.</p>'],
  ['wolverine-falls', 'Wolverine Falls Territorial Park', 'Dehcho', 16, 'June 1 to September 1',
    '<p>Walk-in sites near a 12 m waterfall.</p><p><font color="#336699"><b>Bring bear spray.</b></font></p><center>Trail map at the gatehouse.</center>'],
  // Day-use park: campsites intentionally left empty (legacy data issue).
  ['cloudberry-hills', 'Cloudberry Hills Territorial Park', 'Sahtu', NULL, 'June 15 to August 31',
    '<p>Day-use only. Hilltop lookout with interpretive signs.</p>'],
  ['long-portage', 'Long Portage Territorial Park', 'Inuvik', 22, 'June 10 to August 25',
    '<p>River campground at the start of a historic canoe portage.</p>'],
  ['spruce-narrows', 'Spruce Narrows Territorial Park', 'North Slave', 35, 'May 15 to September 15',
    '<p>Forested sites along a narrow channel. Popular for paddling.</p>'],
];
$i = 0;
foreach ($parks as $p) {
  list($slug, $title, $region, $sites, $season, $body) = $p;
  $extra = [
    'field_region' => [['tid' => $tids[$region]]],
    'field_season' => [['value' => $season, 'format' => NULL]],
  ];
  if ($sites !== NULL) {
    $extra['field_campsites'] = [['value' => $sites]];
  }
  if (isset($brochures[$slug])) {
    $extra['field_brochure'] = [['fid' => $brochures[$slug], 'display' => 1, 'description' => "$title brochure"]];
  }
  parks_node('park', $title, $body . $demo, $extra, "parks/$slug", 400 - ($i++ * 20));
}

$notices = [
  ['Fire ban in effect for North Slave parks', 'fire', 'North Slave', 'notices/fire-ban-north-slave', 1,
    '<p>No open fires in North Slave parks until further notice. Gas stoves are permitted.</p>'],
  ['Boat launch closed at Burbot Bay', 'closure', 'South Slave', 'notices/burbot-bay-launch-closed', 1,
    '<p>The boat launch is closed for dock repairs. The day-use area remains open.</p>'],
  ['Bear activity reported near Wolverine Falls trail', 'wildlife', 'Dehcho', 'notices/wolverine-falls-bear', 1,
    '<p>Store food in vehicles or bear lockers. Report sightings to park staff.</p>'],
  // No region on purpose: applies to all parks.
  ['Campground reservations open', 'general', NULL, 'notices/reservations-open', 1,
    '<p>Reservations for the summer season open on the first business day of April.</p>'],
  ['Water advisory at Long Portage', 'general', 'Inuvik', 'notices/long-portage-water', 1,
    '<p>Boil tap water for one minute before drinking.</p>'],
  // Unpublished draft: status must carry over.
  ['Draft: winter road access update', 'general', 'Sahtu', NULL, 0,
    '<p>Draft notice. Not yet reviewed.</p>'],
];
$i = 0;
foreach ($notices as $n) {
  list($title, $kind, $region, $alias, $status, $body) = $n;
  $extra = ['field_notice_type' => [['value' => $kind]]];
  if ($region) {
    $extra['field_region'] = [['tid' => $tids[$region]]];
  }
  parks_node('park_notice', $title, $body . '<p><em>Demo content.</em></p>', $extra, $alias, 60 - ($i++ * 8), $status);
}

parks_node('page', 'About Northern Parks', '<p>Northern Parks is a fictional demo site built to test a Drupal 7 to Drupal 11 migration. None of the parks, notices or brochures are real.</p>', [], 'about', 500);
parks_node('page', 'Visitor guidelines', '<ul><li>Check in at the gatehouse.</li><li>Quiet hours are 11 pm to 7 am.</li><li>Pack out all garbage.</li></ul>', [], 'visitor-guidelines', 450);

variable_set('site_name', 'Northern Parks (legacy Drupal 7)');
variable_set('parks_seeded', TRUE);

$count = db_query('SELECT type, COUNT(*) AS c FROM {node} GROUP BY type')->fetchAllKeyed();
print "Seeded Drupal 7 source site:\n";
foreach ($count as $type => $c) {
  print "  $type: $c nodes\n";
}
print "  region terms: " . count($tids) . "\n";
print "  brochure files: " . count($brochures) . "\n";
