<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\Node;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that nodes adopt the paragraphs embedded in their text.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class CollectorTest extends EmbedTestBase {

  /**
   * Tests embeds in a new and in an existing node.
   */
  public function testAdopt(): void {
    $first = $this->createCarrier();
    $node = $this->savePage([$this->embed($first)]);
    $this->assertParent($node, $first);

    // Paragraphs without a carrier are adopted too.
    $second = $this->createParagraph();
    $node = $this->savePage([$this->embed($first) . $this->embed($second)], $node);
    $this->assertParent($node, $second);
    $this->assertSame([(int) $first->id(), (int) $second->id()], $this->adoptedIds($node));

    // Paragraphs that are removed from the text stay.
    $node = $this->savePage(['No embeds'], $node);
    $this->assertCount(2, $this->adoptedIds($node));
  }

  /**
   * Tests that a paragraph stays with the node that adopted it.
   */
  public function testCopiedEmbed(): void {
    $paragraph = $this->createCarrier();
    $original = $this->savePage([$this->embed($paragraph)]);
    $copy = $this->savePage([$this->embed($paragraph)]);
    $this->assertSame([], $this->adoptedIds($copy));
    $this->assertParent($original, $paragraph);
  }

  /**
   * Tests text whose format does not show embeds, or has no format.
   */
  public function testOtherFormats(): void {
    $paragraph = $this->createCarrier();
    foreach (['plain_text', NULL] as $format) {
      $node = Node::create(['type' => 'page', 'title' => 'Page', 'uid' => 1]);
      $node->set('field_text', ['value' => $this->embed($paragraph), 'format' => $format]);
      $node->save();
      $this->assertSame([], $this->adoptedIds($node));
    }
  }

  /**
   * Tests that an embed of a deleted paragraph does not stop the others.
   */
  public function testMissingParagraph(): void {
    $deleted = $this->createCarrier();
    $paragraph = $this->createCarrier();
    $text = $this->embed($deleted) . $this->embed($paragraph);
    $deleted->delete();
    $node = $this->savePage([$text]);
    $this->assertSame([(int) $paragraph->id()], $this->adoptedIds($node));
  }

  /**
   * Tests that every value of a text field is searched.
   */
  public function testSeveralValues(): void {
    $first = $this->createCarrier();
    $second = $this->createCarrier();
    $node = $this->savePage([$this->embed($first), $this->embed($second)]);
    $this->assertParent($node, $first);
    $this->assertParent($node, $second);
  }

  /**
   * Tests that a paragraph that is embedded several times is adopted once.
   */
  public function testRepeatedEmbed(): void {
    $paragraph = $this->createCarrier();
    $node = $this->savePage([str_repeat($this->embed($paragraph), 3)]);
    $this->assertSame([(int) $paragraph->id()], $this->adoptedIds($node));
  }

  /**
   * Tests saving a node many times in a request, for example in a migration.
   */
  public function testManySaves(): void {
    \Drupal::service('module_installer')->install(['dblog']);
    $node = NULL;
    $texts = [];
    foreach (range(1, 4) as $i) {
      $texts[] = $this->embed($this->createCarrier());
      $node = $this->savePage($texts, $node);
      $this->assertCount($i, $this->adoptedIds($node));
    }
    $errors = \Drupal::database()->select('watchdog')->condition('type', 'entity')->countQuery()->execute()->fetchField();
    $this->assertSame(0, (int) $errors);
  }

  /**
   * Tests embeds in the text of a paragraph in a field of the node.
   */
  public function testNestedText(): void {
    FieldStorageConfig::create([
      'entity_type' => 'node',
      'field_name' => 'field_paragraphs',
      'type' => 'entity_reference_revisions',
      'settings' => ['target_type' => 'paragraph'],
    ])->save();
    FieldConfig::create(['entity_type' => 'node', 'field_name' => 'field_paragraphs', 'bundle' => 'page'])->save();

    $embedded = $this->createCarrier();
    $node = Node::create([
      'type' => 'page',
      'title' => 'Page',
      'uid' => 1,
      'field_paragraphs' => $this->createParagraph($this->embed($embedded)),
    ]);
    $node->save();
    $this->assertParent($this->reload($node), $embedded);

    // Embeds inside an embedded paragraph are not found.
    $inner = $this->createCarrier();
    $outer = $this->createCarrier($this->embed($inner));
    $node = $this->savePage([$this->embed($outer)]);
    $this->assertSame([(int) $outer->id()], $this->adoptedIds($node));
  }

}
