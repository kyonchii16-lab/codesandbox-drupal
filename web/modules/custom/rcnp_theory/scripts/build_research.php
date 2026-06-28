<?php

/**
 * @file
 * Builds the "research_area" content type, fields and the three research
 * areas (bilingual) for the Research page.
 *
 * Run: drush php:script modules/custom/rcnp_theory/scripts/build_research.php
 * Re-runnable: guards against existing config/content.
 */

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

$display_repo = \Drupal::service('entity_display.repository');
$ct_manager = \Drupal::service('content_translation.manager');

/* -------------------------------------------------------------------------
 * 1. Content type
 * ---------------------------------------------------------------------- */
if (!NodeType::load('research_area')) {
  NodeType::create([
    'type' => 'research_area',
    'name' => 'Research area',
    'description' => 'A research topic shown on the Research page.',
    'new_revision' => TRUE,
    'display_submitted' => FALSE,
  ])->save();
  echo "created content type: research_area\n";
}

// The "body" field is NOT auto-added to programmatically created node types.
if (!FieldConfig::loadByName('node', 'research_area', 'body')) {
  node_add_body_field(NodeType::load('research_area'));
  echo "added body field\n";
}

/* -------------------------------------------------------------------------
 * 2. Fields
 * ---------------------------------------------------------------------- */
$make_field = function (string $name, string $type, string $label, array $field_settings = [], array $storage_settings = [], bool $translatable = TRUE) {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => $type,
      'settings' => $storage_settings,
    ])->save();
  }
  if (!FieldConfig::loadByName('node', 'research_area', $name)) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => 'research_area',
      'label' => $label,
      'translatable' => $translatable,
      'settings' => $field_settings,
    ])->save();
    echo "created field: $name\n";
  }
};

$make_field('field_summary', 'string_long', 'Summary', [], [], TRUE);
$make_field('field_icon', 'string', 'Icon (emoji)', ['max_length' => 8], [], FALSE);
$make_field('field_weight', 'integer', 'Weight', [], [], FALSE);
$make_field('field_image', 'image', 'Image', [
  'alt_field' => TRUE,
  'alt_field_required' => FALSE,
], ['default_image' => []], FALSE);

// Form display.
$form = $display_repo->getFormDisplay('node', 'research_area');
$form->setComponent('field_summary', ['type' => 'string_textarea', 'weight' => 1, 'settings' => ['rows' => 3]]);
$form->setComponent('field_icon', ['type' => 'string_textfield', 'weight' => 2]);
$form->setComponent('field_weight', ['type' => 'number', 'weight' => 3]);
$form->setComponent('field_image', ['type' => 'image_image', 'weight' => 4]);
$form->setComponent('body', ['type' => 'text_textarea_with_summary', 'weight' => 5]);
$form->save();

// View display (detail page): image, then body. Summary/icon/weight hidden.
$view = $display_repo->getViewDisplay('node', 'research_area');
// Use the original image (empty style): the GD build here lacks AVIF support,
// so the core "large" style would 500 when generating .avif derivatives.
$view->setComponent('field_image', ['type' => 'image', 'label' => 'hidden', 'weight' => 0, 'settings' => ['image_style' => '']]);
$view->setComponent('body', ['type' => 'text_default', 'label' => 'hidden', 'weight' => 1]);
foreach (['field_summary', 'field_icon', 'field_weight'] as $hidden) {
  $view->removeComponent($hidden);
}
$view->save();

/* -------------------------------------------------------------------------
 * 3. Translation
 * ---------------------------------------------------------------------- */
if (!$ct_manager->isEnabled('node', 'research_area')) {
  $ct_manager->setEnabled('node', 'research_area', TRUE);
  echo "translation enabled: node.research_area\n";
}
foreach (['body', 'field_summary'] as $fname) {
  $f = FieldConfig::loadByName('node', 'research_area', $fname);
  if ($f && !$f->isTranslatable()) {
    $f->setTranslatable(TRUE);
    $f->save();
  }
}

/* -------------------------------------------------------------------------
 * 4. Remove the old /research stub Basic page (replaced by the controller).
 * ---------------------------------------------------------------------- */
$stubs = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
  'type' => 'page',
  'title' => 'Research',
]);
if ($stubs) {
  \Drupal::entityTypeManager()->getStorage('node')->delete($stubs);
  echo 'deleted ' . count($stubs) . " old Research stub page(s)\n";
}

/* -------------------------------------------------------------------------
 * 5. The three research areas (bilingual). Descriptions are drafts to be
 *    refined by the group.
 * ---------------------------------------------------------------------- */
$areas = [
  [
    'slug' => 'hadron-physics',
    'icon' => '⚛',
    'weight' => 0,
    'en_title' => 'Hadron Physics',
    'en_summary' => 'Structure and interactions of hadrons — mesons, baryons and exotic states — built from quarks and gluons.',
    'en_body' => '<p>We study the structure and dynamics of hadrons, the particles built from quarks and gluons, within the framework of quantum chromodynamics (QCD). Our interests range from the spectroscopy of mesons and baryons to exotic states such as multiquark configurations and hadronic molecules.</p>'
      . '<p>By combining effective field theories, quark models and coupled-channel approaches, we aim to clarify how the strong interaction shapes the properties of matter at the most fundamental level, in close dialogue with experiments at facilities such as the RCNP cyclotron, SPring-8 and J-PARC.</p>',
    'ja_title' => 'ハドロン物理',
    'ja_summary' => 'クォークとグルーオンからなるハドロン（中間子・バリオン・エキゾチック状態）の構造と相互作用を研究します。',
    'ja_body' => '<p>クォークとグルーオンから構成される粒子「ハドロン」の構造と動力学を、量子色力学（QCD）の枠組みで研究しています。中間子・バリオンの分光から、マルチクォークやハドロン分子状態といったエキゾチックな状態まで、幅広いテーマを対象としています。</p>'
      . '<p>有効場理論・クォーク模型・結合チャンネル法などを組み合わせ、強い相互作用が最も基本的なレベルで物質の性質をどのように形づくるのかを、RCNPサイクロトロン・SPring-8・J-PARC などの実験と密接に連携しながら解明します。</p>',
  ],
  [
    'slug' => 'lattice-qcd',
    'icon' => '🧮',
    'weight' => 1,
    'en_title' => 'Lattice QCD',
    'en_summary' => 'First-principles numerical study of QCD on a spacetime lattice, powered by supercomputers including Fugaku.',
    'en_body' => '<p>Lattice QCD formulates quantum chromodynamics on a discretized spacetime, enabling first-principles, non-perturbative calculations of the strong interaction directly from its fundamental equations.</p>'
      . '<p>Using the world\'s leading supercomputers, including Fugaku, we compute hadron masses, nuclear forces and the properties of matter under extreme conditions. These large-scale simulations connect the underlying theory of QCD to observable nuclear and hadronic phenomena.</p>',
    'ja_title' => '格子QCD',
    'ja_summary' => '時空格子上で QCD を第一原理的に数値計算します。「富岳」をはじめとするスーパーコンピュータを駆使します。',
    'ja_body' => '<p>格子QCDは、時空を離散化した格子の上で量子色力学を定式化する手法で、強い相互作用を基礎方程式から第一原理的・非摂動的に計算することを可能にします。</p>'
      . '<p>「富岳」をはじめとする世界最高水準のスーパーコンピュータを用いて、ハドロンの質量・核力・極限状態における物質の性質などを計算します。こうした大規模シミュレーションは、QCD という基礎理論と、観測される原子核・ハドロン現象とを結びつけます。</p>',
  ],
  [
    'slug' => 'nuclear-structure-and-dynamics',
    'icon' => '🔬',
    'weight' => 2,
    'en_title' => 'Nuclear Structure and Dynamics',
    'en_summary' => 'Nuclei as quantum many-body systems: collective motion, density functionals, reactions and beta decay.',
    'en_body' => '<p>We describe atomic nuclei as quantum many-body systems of protons and neutrons bound by the strong nuclear force. Despite the intense interactions among nucleons, the concept of single-particle motion in a mean field remains a powerful organizing principle of nuclear structure.</p>'
      . '<p>Our work spans collective phenomena (vibration, rotation and superfluidity), nuclear density functional theory, direct nuclear reactions, beta-decay calculations and shape-phase transitions across isotopes, increasingly aided by computational and machine-learning techniques.</p>',
    'ja_title' => '原子核構造と動力学',
    'ja_summary' => '量子多体系としての原子核：集団運動・密度汎関数・核反応・ベータ崩壊などを研究します。',
    'ja_body' => '<p>原子核を、強い核力で結びついた陽子・中性子からなる量子多体系として記述します。核子間には激しい相互作用が働きますが、それでも「平均場中の一粒子運動」という描像は原子核構造を理解する強力な指針であり続けます。</p>'
      . '<p>集団運動（振動・回転・超流動）、原子核密度汎関数理論、直接核反応、ベータ崩壊の計算、同位体にわたる形状相転移などを対象とし、近年は計算科学・機械学習の手法も積極的に取り入れています。</p>',
  ],
];

$existing = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'research_area']);
if (!$existing) {
  foreach ($areas as $a) {
    $node = Node::create([
      'type' => 'research_area',
      'langcode' => 'en',
      'title' => $a['en_title'],
      'field_summary' => $a['en_summary'],
      'field_icon' => $a['icon'],
      'field_weight' => $a['weight'],
      'body' => ['value' => $a['en_body'], 'format' => 'full_html'],
      'status' => 1,
      'path' => ['alias' => '/research/' . $a['slug'], 'langcode' => 'en'],
    ]);
    $node->save();
    $node->addTranslation('ja', [
      'title' => $a['ja_title'],
      'field_summary' => $a['ja_summary'],
      'body' => ['value' => $a['ja_body'], 'format' => 'full_html'],
      'path' => ['alias' => '/research/' . $a['slug'], 'langcode' => 'ja'],
    ])->save();
    echo "created research area: {$a['slug']}\n";
  }
}

echo "DONE\n";
