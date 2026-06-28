<?php

declare(strict_types=1);

namespace Drupal\rcnp_theory;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\node\NodeInterface;

/**
 * Builds the "news card grid" render array, shared by the block and the
 * /news listing page.
 */
final class NewsCards {

  /**
   * Returns card data for the latest published news in the current language.
   *
   * @param int|null $limit
   *   Maximum number of items, or NULL for all.
   *
   * @return array<int, array<string, mixed>>
   */
  public static function items(?int $limit = NULL): array {
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $langcode = \Drupal::languageManager()->getCurrentLanguage()->getId();

    $query = $storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', 'news')
      ->condition('status', NodeInterface::PUBLISHED)
      ->sort('field_date', 'DESC')
      ->sort('created', 'DESC');
    if ($limit !== NULL) {
      $query->range(0, $limit);
    }

    $items = [];
    foreach ($storage->loadMultiple($query->execute()) as $node) {
      /** @var \Drupal\node\NodeInterface $node */
      if ($node->hasTranslation($langcode)) {
        $node = $node->getTranslation($langcode);
      }

      if ($node->hasField('field_date') && !$node->get('field_date')->isEmpty()) {
        $value = (string) $node->get('field_date')->value;
        $date = strlen($value) > 10
          ? new DrupalDateTime($value)
          : DrupalDateTime::createFromFormat('Y-m-d', $value);
        $date_display = $date->format('Y.m.d');
      }
      else {
        $date_display = date('Y.m.d', (int) $node->getCreatedTime());
      }

      if ($node->hasField('field_link') && !$node->get('field_link')->isEmpty()) {
        $url = $node->get('field_link')->first()->getUrl()->toString();
        $external = TRUE;
      }
      else {
        $url = $node->toUrl()->toString();
        $external = FALSE;
      }

      $tag = ($node->hasField('field_category') && !$node->get('field_category')->isEmpty())
        ? $node->get('field_category')->value
        : '';

      $body = '';
      if ($node->hasField('body') && !$node->get('body')->isEmpty()) {
        $summary = $node->get('body')->summary ?: $node->get('body')->value;
        $body = mb_strimwidth(trim(strip_tags((string) $summary)), 0, 160, '…');
      }

      $items[] = [
        'date' => $date_display,
        'tag' => $tag,
        'title' => $node->label(),
        'url' => $url,
        'external' => $external,
        'body' => $body,
      ];
    }

    return $items;
  }

  /**
   * Twig template for a single grid of cards (without the section heading).
   */
  public static function gridTemplate(): string {
    return <<<'TWIG'
{% if news is empty %}
  <p class="rcnp-news__empty">{{ empty }}</p>
{% else %}
  <div class="rcnp-news">
    {% for n in news %}
      <article class="rcnp-news__card">
        <div class="rcnp-news__meta">
          <span class="rcnp-news__date">{{ n.date }}</span>
          {% if n.tag %}<span class="rcnp-news__tag">{{ n.tag }}</span>{% endif %}
        </div>
        <h3 class="rcnp-news__title">
          <a href="{{ n.url }}"{% if n.external %} target="_blank" rel="noopener"{% endif %}>{{ n.title }}</a>
        </h3>
        {% if n.body %}<p class="rcnp-news__body">{{ n.body }}</p>{% endif %}
      </article>
    {% endfor %}
  </div>
{% endif %}
TWIG;
  }

}
