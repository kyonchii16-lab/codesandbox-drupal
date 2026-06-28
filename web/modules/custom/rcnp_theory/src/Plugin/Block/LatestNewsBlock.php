<?php

declare(strict_types=1);

namespace Drupal\rcnp_theory\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\rcnp_theory\NewsCards;

/**
 * Displays the latest "News" entries as cards (the "What's New" section).
 */
#[Block(
  id: 'rcnp_latest_news',
  admin_label: new TranslatableMarkup('RCNP: Latest news'),
  category: new TranslatableMarkup('RCNP'),
)]
final class LatestNewsBlock extends BlockBase {

  /**
   * Number of news items to display.
   */
  private const LIMIT = 6;

  public function build(): array {
    $items = NewsCards::items(self::LIMIT);

    return [
      '#cache' => [
        'tags' => ['node_list:news'],
        'contexts' => ['languages:language_content'],
      ],
      'content' => [
        '#type' => 'inline_template',
        '#template' => '<section class="rcnp-section rcnp-news-section">'
          . '<div class="rcnp-section__head"><h2>{{ heading }}</h2>'
          . '<span class="rcnp-section__more"><a href="{{ more_url }}">{{ more }} →</a></span></div>'
          . NewsCards::gridTemplate()
          . '</section>',
        '#context' => [
          'news' => $items,
          'heading' => $this->t("What's New"),
          'more' => $this->t('All news'),
          'more_url' => Url::fromUri('internal:/news')->toString(),
          'empty' => $this->t('No news yet. Check back soon.'),
        ],
      ],
    ];
  }

  public function getCacheContexts(): array {
    return array_merge(parent::getCacheContexts(), ['languages:language_content']);
  }

}
