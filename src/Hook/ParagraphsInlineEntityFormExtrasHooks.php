<?php

declare(strict_types=1);

namespace Drupal\paragraphs_inline_entity_form_extras\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for paragraphs_inline_entity_form_extras.
 */
class ParagraphsInlineEntityFormExtrasHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.paragraphs_inline_entity_form_extras') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'paragraphs_inline_entity_form_extras.embedded_paragraphs']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The Paragraphs Inline Entity Form Extras module keeps the paragraphs embedded in text fields together with their content, so that they are not orphaned, and shows paragraph behaviors in the forms that embed them. See <a href=":topic">Embedding paragraphs in text</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
