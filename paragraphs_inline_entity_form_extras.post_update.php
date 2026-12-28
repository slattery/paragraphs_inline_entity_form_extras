<?php

/**
 * @file
 * Post update functions for Paragraphs Inline Entity Form Extras.
 */

declare(strict_types=1);

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\node\Entity\NodeType;

/**
 * Show the list of adopted paragraphs instead of the field in content forms.
 */
function paragraphs_inline_entity_form_extras_post_update_hide_field(): void {
  \Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();
  foreach (NodeType::loadMultiple() as $node_type) {
    if (!_paragraphs_inline_entity_form_extras_adopts($node_type)) {
      continue;
    }
    // The setting had no config schema, so it was stored as a number.
    $node_type->save();

    $display = EntityFormDisplay::load('node.' . $node_type->id() . '.default');
    if ($field = $display?->getComponent('field_embedded_paragraphs')) {
      $display->removeComponent('field_embedded_paragraphs');
      if (!$display->getComponent('adopted_paragraphs_for_node')) {
        $display->setComponent('adopted_paragraphs_for_node', ['weight' => $field['weight'] ?? 100]);
      }
      $display->save();
    }
  }
}
