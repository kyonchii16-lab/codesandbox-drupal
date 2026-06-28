<?php

/**
 * @file
 * One-shot site builder for the RCNP Theory Group home page + skeleton.
 *
 * Run with: drush php:script modules/custom/rcnp_theory/scripts/build_site.php
 * Re-runnable: each step guards against existing config/content.
 */

use Drupal\block\Entity\Block;
use Drupal\block_content\Entity\BlockContent;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\link\LinkItemInterface;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;

$display_repo = \Drupal::service('entity_display.repository');
$ct_manager = \Drupal::service('content_translation.manager');

/* -------------------------------------------------------------------------
 * 1. "News" content type + fields
 * ---------------------------------------------------------------------- */
if (!NodeType::load('news')) {
  NodeType::create([
    'type' => 'news',
    'name' => 'News',
    'description' => 'What\'s New entries: papers, awards, announcements.',
    'new_revision' => TRUE,
    'display_submitted' => FALSE,
  ])->save();
  echo "created content type: news\n";
}

$make_field = function (string $bundle, string $name, string $type, string $label, array $field_settings = [], array $storage_settings = [], bool $translatable = TRUE) {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => $type,
      'settings' => $storage_settings,
    ])->save();
  }
  if (!FieldConfig::loadByName('node', $bundle, $name)) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => $bundle,
      'label' => $label,
      'translatable' => $translatable,
      'settings' => $field_settings,
    ])->save();
    echo "created field: $name on node.$bundle\n";
  }
};

$make_field('news', 'field_date', 'datetime', 'Date', [], ['datetime_type' => 'date'], FALSE);
$make_field('news', 'field_category', 'string', 'Category', ['max_length' => 64], [], TRUE);
$make_field('news', 'field_link', 'link', 'External link', [
  'link_type' => LinkItemInterface::LINK_GENERIC,
  'title' => DRUPAL_DISABLED,
], [], FALSE);

// Form display.
$form = $display_repo->getFormDisplay('node', 'news');
$form->setComponent('field_date', ['type' => 'datetime_default', 'weight' => 1]);
$form->setComponent('field_category', ['type' => 'string_textfield', 'weight' => 2]);
$form->setComponent('field_link', ['type' => 'link_default', 'weight' => 3]);
$form->save();

// View display.
$view = $display_repo->getViewDisplay('node', 'news');
$view->setComponent('field_date', ['type' => 'datetime_default', 'label' => 'inline', 'weight' => 0, 'settings' => ['format_type' => 'html_date']]);
$view->setComponent('field_category', ['type' => 'string', 'label' => 'inline', 'weight' => 1]);
$view->setComponent('body', ['type' => 'text_default', 'label' => 'hidden', 'weight' => 2]);
$view->setComponent('field_link', ['type' => 'link', 'label' => 'inline', 'weight' => 3]);
$view->save();

/* -------------------------------------------------------------------------
 * 2. Translation: enable for news, page, basic blocks
 * ---------------------------------------------------------------------- */
foreach ([['node', 'news'], ['node', 'page'], ['block_content', 'basic']] as [$et, $bundle]) {
  if (!$ct_manager->isEnabled($et, $bundle)) {
    $ct_manager->setEnabled($et, $bundle, TRUE);
    echo "translation enabled: $et.$bundle\n";
  }
}
foreach ([['node', 'news', 'body'], ['node', 'page', 'body'], ['block_content', 'basic', 'body']] as [$et, $bundle, $fname]) {
  $f = FieldConfig::loadByName($et, $bundle, $fname);
  if ($f && !$f->isTranslatable()) {
    $f->setTranslatable(TRUE);
    $f->save();
  }
}

/* -------------------------------------------------------------------------
 * 3. Language: URL prefixes + interface negotiation by URL
 * ---------------------------------------------------------------------- */
\Drupal::configFactory()->getEditable('language.negotiation')
  ->set('url.source', 'path_prefix')
  ->set('url.prefixes', ['en' => '', 'ja' => 'ja'])
  ->save();
\Drupal::configFactory()->getEditable('language.types')
  ->set('negotiation.language_interface.enabled', [
    'language-url' => -10,
    'language-selected' => 12,
  ])
  ->set('negotiation.language_content.enabled', [
    'language-url' => -10,
    'language-selected' => 12,
  ])
  ->save();

/* -------------------------------------------------------------------------
 * 4. Site name + front page
 * ---------------------------------------------------------------------- */
\Drupal::configFactory()->getEditable('system.site')
  ->set('name', 'RCNP Theory Group')
  ->set('slogan', 'From quarks to nuclei and the universe')
  ->set('page.front', '/home')
  ->save();

/* -------------------------------------------------------------------------
 * 5. Interior stub pages (so the nav works) — bilingual
 * ---------------------------------------------------------------------- */
$pages = [
  'member' => [
    'en' => ['Member', '<p>Faculty, research staff, postdocs and students of the RCNP Theory Group. A full member directory is being prepared.</p>'],
    'ja' => ['メンバー', '<p>RCNP理論グループの教員・研究スタッフ・ポスドク・学生を紹介します。詳細なメンバー一覧は準備中です。</p>'],
  ],
  'research' => [
    'en' => ['Research', '<p>Our research spans <strong>hadron physics</strong>, <strong>lattice QCD</strong>, and <strong>nuclear structure &amp; dynamics</strong> — from quarks to nuclei and the universe. Detailed pages are being prepared.</p>'],
    'ja' => ['研究内容', '<p>私たちの研究は<strong>ハドロン物理</strong>・<strong>格子QCD</strong>・<strong>原子核構造と動力学</strong>にわたり、クォークから原子核、そして宇宙までを対象としています。詳細ページは準備中です。</p>'],
  ],
  'supercomputer' => [
    'en' => ['Supercomputer', '<p>The theory group manages the joint use of the supercomputers at RCNP. Application and usage information is being prepared.</p>'],
    'ja' => ['スーパーコンピュータ', '<p>理論グループはRCNPのスーパーコンピュータの共同利用を運営しています。利用申請・利用方法の案内は準備中です。</p>'],
  ],
  'activities' => [
    'en' => ['Activities', '<p>RCNP Theory Seminars and the Theory Group Seminar series. Schedules and archives are being prepared.</p>'],
    'ja' => ['活動', '<p>RCNP理論セミナーおよび理論グループセミナーを開催しています。スケジュールとアーカイブは準備中です。</p>'],
  ],
  'direction' => [
    'en' => ['Direction', '<p>Research Center for Nuclear Physics (RCNP), Osaka University, 10-1 Mihogaoka, Ibaraki, Osaka 567-0047, Japan. Access details are being prepared.</p>'],
    'ja' => ['アクセス', '<p>〒567-0047 大阪府茨木市美穂ヶ丘10-1 大阪大学 核物理研究センター（RCNP）。アクセス情報は準備中です。</p>'],
  ],
];

$page_nodes = [];
foreach ($pages as $alias => $data) {
  // Find existing by alias to avoid duplicates on re-run.
  $existing = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
    'type' => 'page',
    'title' => $data['en'][0],
  ]);
  if ($existing) {
    $page_nodes[$alias] = reset($existing);
    continue;
  }
  $node = Node::create([
    'type' => 'page',
    'langcode' => 'en',
    'title' => $data['en'][0],
    'body' => ['value' => $data['en'][1], 'format' => 'full_html'],
    'status' => 1,
    'path' => ['alias' => '/' . $alias, 'langcode' => 'en'],
  ]);
  $node->save();
  $tr = $node->addTranslation('ja', [
    'title' => $data['ja'][0],
    'body' => ['value' => $data['ja'][1], 'format' => 'full_html'],
    'path' => ['alias' => '/' . $alias, 'langcode' => 'ja'],
  ]);
  $tr->save();
  $page_nodes[$alias] = $node;
  echo "created page: $alias\n";
}

/* -------------------------------------------------------------------------
 * 6. Main menu links (bilingual titles)
 * ---------------------------------------------------------------------- */
$menu_items = [
  ['Home', 'ホーム', 'internal:/home', 0],
  ['Member', 'メンバー', 'internal:/member', 1],
  ['Research', '研究内容', 'internal:/research', 2],
  ['Supercomputer', 'スパコン', 'internal:/supercomputer', 3],
  ['Activities', '活動', 'internal:/activities', 4],
  ['Direction', 'アクセス', 'internal:/direction', 5],
];
$existing_links = \Drupal::entityTypeManager()->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'main']);
if (!$existing_links) {
  foreach ($menu_items as [$en, $ja, $uri, $w]) {
    $link = MenuLinkContent::create([
      'title' => $en,
      'link' => ['uri' => $uri],
      'menu_name' => 'main',
      'weight' => $w,
      'expanded' => TRUE,
      'langcode' => 'en',
    ]);
    $link->save();
    $link->addTranslation('ja', ['title' => $ja, 'link' => ['uri' => $uri]])->save();
  }
  echo "created main menu links\n";
}

/* -------------------------------------------------------------------------
 * 7. Block content: hero welcome + footer columns (bilingual)
 * ---------------------------------------------------------------------- */
$make_block_content = function (string $info, string $en_body, string $ja_body): BlockContent {
  $existing = \Drupal::entityTypeManager()->getStorage('block_content')->loadByProperties(['info' => $info]);
  if ($existing) {
    return reset($existing);
  }
  $block = BlockContent::create([
    'type' => 'basic',
    'info' => $info,
    'langcode' => 'en',
    'body' => ['value' => $en_body, 'format' => 'full_html'],
  ]);
  $block->save();
  $block->addTranslation('ja', ['body' => ['value' => $ja_body, 'format' => 'full_html']])->save();
  echo "created block content: $info\n";
  return $block;
};

$hero = $make_block_content(
  'Welcome (front hero)',
  '<p class="rcnp-hero__eyebrow">Research Center for Nuclear Physics · Osaka University</p>'
  . '<h1>Theory Group</h1>'
  . '<p>We study quantum chromodynamics&ndash;based nuclear physics &mdash; from the confinement of quarks to the phenomena of stars &mdash; harnessing the world\'s leading supercomputers including Fugaku, in close collaboration with experimental facilities such as the RCNP cyclotron and SPring-8.</p>'
  . '<div class="rcnp-hero__cta"><a href="/research">Explore our research</a><a href="/member">Meet the group</a></div>',
  '<p class="rcnp-hero__eyebrow">大阪大学 核物理研究センター（RCNP）</p>'
  . '<h1>理論グループ</h1>'
  . '<p>クォークの閉じ込めから星の現象まで、量子色力学に基づく原子核物理を、「富岳」をはじめとする世界最高水準のスーパーコンピュータを駆使して研究しています。RCNPのサイクロトロンやSPring-8などの実験施設とも緊密に連携しています。</p>'
  . '<div class="rcnp-hero__cta"><a href="/ja/research">研究内容を見る</a><a href="/ja/member">メンバー紹介</a></div>'
);

$footer_about = $make_block_content(
  'Footer: about',
  '<div class="rcnp-footer__brand"><strong>RCNP Theory Group</strong><p>From quarks to nuclei and the universe.</p></div>',
  '<div class="rcnp-footer__brand"><strong>RCNP 理論グループ</strong><p>クォークから原子核、そして宇宙まで。</p></div>'
);
$footer_links = $make_block_content(
  'Footer: links',
  '<h3>Site</h3><ul><li><a href="/member">Member</a></li><li><a href="/research">Research</a></li><li><a href="/activities">Activities</a></li><li><a href="/direction">Direction</a></li></ul>',
  '<h3>サイト</h3><ul><li><a href="/ja/member">メンバー</a></li><li><a href="/ja/research">研究内容</a></li><li><a href="/ja/activities">活動</a></li><li><a href="/ja/direction">アクセス</a></li></ul>'
);
$footer_contact = $make_block_content(
  'Footer: contact',
  '<h3>Contact</h3><p>Research Center for Nuclear Physics (RCNP)<br>Osaka University<br>10-1 Mihogaoka, Ibaraki,<br>Osaka 567-0047, Japan</p>',
  '<h3>連絡先</h3><p>大阪大学 核物理研究センター（RCNP）<br>〒567-0047<br>大阪府茨木市美穂ヶ丘10-1</p>'
);

/* -------------------------------------------------------------------------
 * 8. Sample news (bilingual). PLACEHOLDERS — replace with real entries.
 * ---------------------------------------------------------------------- */
$news = [
  ['2026-06-15', 'Paper', 'Paper on chiral nuclear interactions published in Physical Review C', 'A new study on chiral effective-field-theory interactions has been published.', 'カイラル核力に関する論文が Physical Review C に掲載', 'カイラル有効場理論に基づく相互作用に関する研究が掲載されました。'],
  ['2026-05-28', 'Award', 'Group member receives award for research in hadron physics', 'Congratulations to our colleague on this recognition.', 'グループメンバーがハドロン物理の研究で受賞', '受賞おめでとうございます。'],
  ['2026-05-10', 'Paper', 'Manuscript on heavy-ion collisions accepted', 'The accepted manuscript is available on arXiv.', '重イオン衝突に関する論文がアクセプト', 'アクセプトされた論文は arXiv で公開されています。'],
  ['2026-04-02', 'Paper', 'Article on nuclear reaction theory published in PTEP', 'New results on direct nuclear reactions.', '核反応理論に関する論文が PTEP に掲載', '直接核反応に関する新しい結果です。'],
  ['2026-03-18', 'Paper', 'Review article published in AAPPS Bulletin', 'An invited review on QCD-based nuclear physics.', '招待レビューが AAPPS Bulletin に掲載', 'QCDに基づく原子核物理に関する招待レビューです。'],
  ['2026-02-05', 'Paper', 'New lattice QCD results submitted to Physical Review D', 'Submitted results from large-scale Fugaku computations.', '新しい格子QCDの結果を Physical Review D に投稿', '「富岳」による大規模計算の結果を投稿しました。'],
];
$existing_news = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'news']);
if (!$existing_news) {
  foreach ($news as [$date, $cat, $en_title, $en_body, $ja_title, $ja_body]) {
    $node = Node::create([
      'type' => 'news',
      'langcode' => 'en',
      'title' => $en_title,
      'body' => ['value' => $en_body, 'format' => 'basic_html'],
      'field_date' => $date,
      'field_category' => $cat,
      'status' => 1,
    ]);
    $node->save();
    $node->addTranslation('ja', [
      'title' => $ja_title,
      'body' => ['value' => $ja_body, 'format' => 'basic_html'],
      'field_category' => $cat,
    ])->save();
  }
  echo "created sample news\n";
}

/* -------------------------------------------------------------------------
 * 9. Place blocks for the rcnp theme
 * ---------------------------------------------------------------------- */
$place = function (string $id, string $plugin, string $region, int $weight, array $opts = []) {
  if (Block::load($id)) {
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
  echo "placed block: $id\n";
};

$front_only = [
  'request_path' => [
    'id' => 'request_path',
    'pages' => '<front>',
    'negate' => FALSE,
  ],
];

$place('rcnp_branding', 'system_branding_block', 'header', 0);
$place('rcnp_main_menu', 'system_menu_block:main', 'primary_menu', 0);
$place('rcnp_langswitch', 'language_block:language_interface', 'secondary_menu', 0);
$place('rcnp_page_title', 'page_title_block', 'content', -30);
$place('rcnp_messages', 'system_messages_block', 'highlighted', 0);
$place('rcnp_help', 'help_block', 'highlighted', 1);
$place('rcnp_local_tasks', 'local_tasks_block', 'content', -20);
$place('rcnp_main_content', 'system_main_block', 'content', 0);
$place('rcnp_hero', 'block_content:' . $hero->uuid(), 'hero', 0, ['visibility' => $front_only]);
$place('rcnp_news', 'rcnp_latest_news', 'content', 10, ['visibility' => $front_only]);
$place('rcnp_footer_about', 'block_content:' . $footer_about->uuid(), 'footer_top', 0);
$place('rcnp_footer_links', 'block_content:' . $footer_links->uuid(), 'footer_top', 1);
$place('rcnp_footer_contact', 'block_content:' . $footer_contact->uuid(), 'footer_top', 2);

echo "DONE\n";
