<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests letting a content type adopt embedded paragraphs, and stopping it.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class ContentTypeTest extends EmbedTestBase {

  /**
   * Tests that the field is added, but that the form has the list instead.
   */
  protected function assertAdopts(string $type): void {
    $this->assertNotNull(FieldConfig::loadByName('node', $type, 'field_embedded_paragraphs'));
    $display = \Drupal::service('entity_display.repository')->getFormDisplay('node', $type);
    $this->assertNull($display->getComponent('field_embedded_paragraphs'));
    $this->assertNotNull($display->getComponent('adopted_paragraphs_for_node'));
  }

  /**
   * Tests an existing and a new content type.
   */
  public function testOptIn(): void {
    $this->assertAdopts('page');

    $values = ['type' => 'news', 'name' => 'News'];
    NodeType::create($values)
      ->setThirdPartySetting('paragraphs_inline_entity_form_extras', 'adopt_embedded_paragraphs', TRUE)
      ->save();
    $this->assertAdopts('news');
  }

  /**
   * Tests content types that have not opted in.
   */
  public function testNoOptIn(): void {
    NodeType::create(['type' => 'plain', 'name' => 'Plain'])
      ->setThirdPartySetting('paragraphs_inline_entity_form_extras', 'adopt_embedded_paragraphs', FALSE)
      ->save();
    $this->assertNull(FieldConfig::loadByName('node', 'plain', 'field_embedded_paragraphs'));

    // The field is left to the import when configuration is synchronized.
    $type = NodeType::create(['type' => 'synced', 'name' => 'Synced'])
      ->setThirdPartySetting('paragraphs_inline_entity_form_extras', 'adopt_embedded_paragraphs', TRUE);
    $type->setSyncing(TRUE)->save();
    $this->assertNull(FieldConfig::loadByName('node', 'synced', 'field_embedded_paragraphs'));
  }

  /**
   * Tests the setting in the form of the content type.
   */
  public function testForm(): void {
    $path = '/admin/structure/types/manage/page';
    $values = $this->formValues($this->request($path)->getContent());
    $this->assertSame('1', $values['adopt_embedded_paragraphs']);

    unset($values['adopt_embedded_paragraphs']);
    $this->assertSame(303, $this->request($path, $values + ['op' => 'Save'])->getStatusCode());
    $this->assertSame([], NodeType::load('page')->getThirdPartySettings('paragraphs_inline_entity_form_extras'));

    // The field stays, and still adopts paragraphs.
    $paragraph = $this->createCarrier();
    $this->assertParent($this->savePage([$this->embed($paragraph)]), $paragraph);
  }

}
