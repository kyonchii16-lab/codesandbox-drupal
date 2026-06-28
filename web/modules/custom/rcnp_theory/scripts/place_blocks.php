<?php

/**
 * @file
 * Reset and place a clean set of blocks for the rcnp theme.
 *
 * Theme installation auto-creates a default block layout that conflicts with
 * our intended placement, so we delete every rcnp block and place exactly the
 * ones we want. block_content entities (hero/footers) persist and are reused.
 *
 * Run: drush php:script modules/custom/rcnp_theory/scripts/place_blocks.php
 */

use Drupal\block\Entity\Block;

$block_storage = \Drupal::entityTypeManager()->getStorage('block');

// 1. Delete all existing blocks for the rcnp theme.
$existing = $block_storage->loadByProperties(['theme' => 'rcnp']);
$block_storage->delete($existing);
echo 'deleted ' . count($existing) . " existing rcnp blocks\n";

// 2. Resolve the block_content plugin ids by their admin label.
$bc_storage = \Drupal::entityTypeManager()->getStorage('block_content');
$plugin_of = function (string $info) use ($bc_storage): ?string {
  $found = $bc_storage->loadByProperties(['info' => $info]);
  if (!$found) {
    return NULL;
  }
  return 'block_content:' . reset($found)->uuid();
};

$front_only = [
  'request_path' => ['id' => 'request_path', 'pages' => '<front>', 'negate' => FALSE],
];

$place = function (string $id, string $plugin, string $region, int $weight, array $opts = []) {
  if (!$plugin) {
    echo "SKIP $id (plugin missing)\n";
    return;
  }
  Block::create([
    'id' => $id,
    'theme' => 'rcnp',
    'region' => $region,
    'weight' => $weight,
    'plugin' => $plugin,
    'settings' => [
      'id' => $plugin,
      'label' => $opts['label'] ?? '',
      'label_display' => $opts['label_display'] ?? '0',
    ],
    'visibility' => $opts['visibility'] ?? [],
  ])->save();
  echo "placed $id -> $region\n";
};

// 3. Clean layout.
$place('rcnp_branding', 'system_branding_block', 'header', 0);
$place('rcnp_main_menu', 'system_menu_block:main', 'primary_menu', 0);
$place('rcnp_langswitch', 'language_block:language_interface', 'secondary_menu', 0);
$place('rcnp_page_title', 'page_title_block', 'content', -30);
$place('rcnp_local_tasks', 'local_tasks_block', 'content', -20);
$place('rcnp_messages', 'system_messages_block', 'highlighted', 0);
$place('rcnp_help', 'help_block', 'help', 0);
$place('rcnp_main_content', 'system_main_block', 'content', 0);
$place('rcnp_hero', $plugin_of('Welcome (front hero)'), 'hero', 0, ['visibility' => $front_only]);
$place('rcnp_news', 'rcnp_latest_news', 'content', 10, ['visibility' => $front_only]);
$place('rcnp_footer_about', $plugin_of('Footer: about'), 'footer_top', 0);
$place('rcnp_footer_links', $plugin_of('Footer: links'), 'footer_top', 1);
$place('rcnp_footer_contact', $plugin_of('Footer: contact'), 'footer_top', 2);

echo "DONE\n";
