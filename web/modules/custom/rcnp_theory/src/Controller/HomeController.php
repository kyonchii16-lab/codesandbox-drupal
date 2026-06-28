<?php

declare(strict_types=1);

namespace Drupal\rcnp_theory\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Front page controller.
 *
 * The visible front-page content (hero welcome + latest news) is supplied by
 * blocks placed in the "hero" and "content" regions with front-page
 * visibility, so this controller only needs to render an (almost) empty main
 * content area that participates in the page render pipeline.
 */
final class HomeController extends ControllerBase {

  public function page(): array {
    return [
      '#cache' => [
        'contexts' => ['url.path.is_front', 'languages:language_interface'],
      ],
      // Marker wrapper so the front content region is never completely empty.
      '#markup' => '<div class="rcnp-front-anchor"></div>',
    ];
  }

}
