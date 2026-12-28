<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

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

}
