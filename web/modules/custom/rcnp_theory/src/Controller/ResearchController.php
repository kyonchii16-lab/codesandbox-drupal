<?php

declare(strict_types=1);

namespace Drupal\rcnp_theory\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\node\NodeInterface;

/**
 * Research overview page: tagline + research-area cards.
 */
final class ResearchController extends ControllerBase {

  /**
   * Bilingual tagline for the Research overview.
   */
  private const TAGLINE = [
    'en' => 'From quarks to nuclei, from nuclei to the universe',
    'ja' => 'クォークから原子核へ、原子核から宇宙へ',
  ];

  public function page(): array {
    $langcode = $this->languageManager()->getCurrentLanguage()->getId();
    $storage = $this->entityTypeManager()->getStorage('node');

    $ids = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'research_area')
      ->condition('status', NodeInterface::PUBLISHED)
      ->sort('field_weight', 'ASC')
      ->sort('title', 'ASC')
      ->execute();

    $file_url_generator = \Drupal::service('file_url_generator');
    $areas = [];
    foreach ($storage->loadMultiple($ids) as $node) {
      /** @var \Drupal\node\NodeInterface $node */
      if ($node->hasTranslation($langcode)) {
        $node = $node->getTranslation($langcode);
      }

      $image = NULL;
      if ($node->hasField('field_image') && !$node->get('field_image')->isEmpty()) {
        $file = $node->get('field_image')->entity;
        if ($file) {
          $image = $file_url_generator->generateString($file->getFileUri());
        }
      }

      $areas[] = [
        'title' => $node->label(),
        'summary' => $node->hasField('field_summary') ? (string) $node->get('field_summary')->value : '',
        'icon' => $node->hasField('field_icon') ? (string) $node->get('field_icon')->value : '',
        'image' => $image,
        'url' => $node->toUrl()->toString(),
      ];
    }

    return [
      '#cache' => [
        'tags' => ['node_list:research_area'],
        'contexts' => ['languages:language_content'],
      ],
      'content' => [
        '#type' => 'inline_template',
        '#template' => <<<'TWIG'
<div class="rcnp-research-intro">
  <p class="rcnp-tagline">{{ tagline }}</p>
</div>
{% if areas is empty %}
  <p class="rcnp-news__empty">{{ empty }}</p>
{% else %}
  <div class="rcnp-areas">
    {% for a in areas %}
      <article class="rcnp-area__card">
        <a class="rcnp-area__media" href="{{ a.url }}"{% if a.image %} style="background-image:url('{{ a.image }}')"{% endif %}>
          {% if not a.image %}<span class="rcnp-area__icon" aria-hidden="true">{{ a.icon }}</span>{% endif %}
        </a>
        <div class="rcnp-area__body">
          <h3 class="rcnp-area__title"><a href="{{ a.url }}">{{ a.title }}</a></h3>
          {% if a.summary %}<p class="rcnp-area__summary">{{ a.summary }}</p>{% endif %}
          <a class="rcnp-area__more" href="{{ a.url }}">{{ more }} →</a>
        </div>
      </article>
    {% endfor %}
  </div>
{% endif %}
TWIG,
        '#context' => [
          'tagline' => self::TAGLINE[$langcode] ?? self::TAGLINE['en'],
          'areas' => $areas,
          'more' => $this->t('Read more'),
          'empty' => $this->t('No research areas yet.'),
        ],
      ],
    ];
  }

}
