<?php

declare(strict_types=1);

namespace Drupal\rcnp_theory\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\rcnp_theory\NewsCards;

/**
 * Lists all News entries (the "All news" / archive page).
 */
final class NewsController extends ControllerBase {

  public function page(): array {
    return [
      '#cache' => [
        'tags' => ['node_list:news'],
        'contexts' => ['languages:language_content'],
      ],
      'content' => [
        '#type' => 'inline_template',
        '#template' => '<section class="rcnp-section rcnp-prose">'
          . NewsCards::gridTemplate()
          . '</section>',
        '#context' => [
          'news' => NewsCards::items(),
          'empty' => $this->t('No news yet. Check back soon.'),
        ],
      ],
    ];
  }

}
