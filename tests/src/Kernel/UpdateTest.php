<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update functions.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class UpdateTest extends EmbedTestBase {

  /**
   * Tests that the list replaces the field in the form.
   */
  public function testHideField(): void {
    $name = 'core.entity_form_display.node.page.default';
    \Drupal::service('entity_display.repository')->getFormDisplay('node', 'page')
      ->setComponent('field_embedded_paragraphs', ['type' => 'paragraphs', 'weight' => 42])
      ->removeComponent('adopted_paragraphs_for_node')
      ->save();

    \Drupal::moduleHandler()->loadInclude('paragraphs_inline_entity_form_extras', 'php', 'paragraphs_inline_entity_form_extras.post_update');
    paragraphs_inline_entity_form_extras_post_update_hide_field();
    $display = $this->config($name)->get();
    $this->assertArrayNotHasKey('field_embedded_paragraphs', $display['content']);
    $this->assertSame(42, $display['content']['adopted_paragraphs_for_node']['weight']);

    // A form that already hides the field does not change.
    \Drupal::service('entity_display.repository')->getFormDisplay('node', 'page')
      ->removeComponent('adopted_paragraphs_for_node')
      ->save();
    paragraphs_inline_entity_form_extras_post_update_hide_field();
    $this->assertArrayNotHasKey('adopted_paragraphs_for_node', $this->config($name)->get('content'));
  }

}
