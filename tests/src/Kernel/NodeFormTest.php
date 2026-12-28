<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the form for content.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class NodeFormTest extends EmbedTestBase {

  /**
   * The style sheet that hides the embed button.
   */
  protected const string CSS = 'cke-button-paragraphs-disable.css';

  /**
   * Tests that the button is hidden if the content type has not opted in.
   */
  public function testButton(): void {
    $this->config('system.performance')->set('css.preprocess', FALSE)->save();
    NodeType::create(['type' => 'plain', 'name' => 'Plain'])->save();
    $plain = Node::create(['type' => 'plain', 'title' => 'Plain', 'uid' => 1]);
    $plain->save();
    $page = $this->savePage(['Text']);

    $this->assertStringContainsString(self::CSS, $this->request('/node/add/plain')->getContent());
    $this->assertStringContainsString(self::CSS, $this->request("/node/{$plain->id()}/edit")->getContent());
    $this->assertStringNotContainsString(self::CSS, $this->request('/node/add/page')->getContent());
    $this->assertStringNotContainsString(self::CSS, $this->request("/node/{$page->id()}/edit")->getContent());
  }

  /**
   * Tests the list of adopted paragraphs.
   */
  public function testList(): void {
    $node = $this->savePage([
      $this->embed($this->createCarrier('In a carrier')) . $this->embed($this->createParagraph('Without a carrier')),
    ]);
    $html = $this->request("/node/{$node->id()}/edit")->getContent();
    $this->assertStringContainsString('Adopted Paragraphs', $html);
    $this->assertStringContainsString('In a carrier', $html);
    $this->assertStringContainsString('Without a carrier', $html);
    $this->assertStringNotContainsString('name="field_embedded_paragraphs', $html);

    // Only administrators see the list.
    $this->setUpCurrentUser([], ['access content', 'edit any page content']);
    $response = $this->request("/node/{$node->id()}/edit");
    $this->assertSame(200, $response->getStatusCode());
    $this->assertStringNotContainsString('Adopted Paragraphs', $response->getContent());
  }

  /**
   * Tests that saving the form keeps changes made in the embed dialog.
   */
  public function testChangesInDialog(): void {
    $paragraph = $this->createParagraph('Old');
    $node = $this->savePage([$this->embed($paragraph)]);
    $path = "/node/{$node->id()}/edit";
    $values = $this->formValues($this->request($path)->getContent());

    // From here on, Drupal keeps the form in its cache.
    $response = $this->request("$path?ajax_form=1&_wrapper_format=drupal_ajax", $values + [
      '_triggering_element_name' => 'field_text_add_more',
      '_triggering_element_value' => 'Add another item',
      '_drupal_ajax' => '1',
    ]);
    $this->assertSame(1, preg_match('/"update_build_id","old":"[^"]+","new":"([^"]+)"/', $response->getContent(), $matches));
    $values['form_build_id'] = $matches[1];

    // The dialog saves the paragraph while the form is open.
    $this->reload($paragraph)->set('field_text', ['value' => 'New', 'format' => 'embed'])->save();
    $this->reload($paragraph);

    $this->assertSame(303, $this->request($path, $values + ['op' => 'Save'])->getStatusCode());
    $this->assertSame('New', $this->reload($paragraph)->get('field_text')->value);
  }

}
