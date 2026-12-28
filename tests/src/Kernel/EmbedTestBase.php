<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\filter\Entity\FilterFormat;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base class for tests with a content type that adopts embedded paragraphs.
 *
 * There is a text format "embed" that shows embedded entities, a paragraph type
 * "text" and a content type "page", both with a text field.
 */
abstract class EmbedTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['system', 'user']);
    // Install in the normal way, to have the same configuration as a site.
    $this->container->get('module_installer')->install(['paragraphs_inline_entity_form_extras']);
    $this->container = \Drupal::getContainer();
    $this->container->get('theme_installer')->install(['claro']);
    $this->config('system.theme')->set('default', 'claro')->save();

    FilterFormat::create([
      'format' => 'embed',
      'name' => 'Embed',
      'filters' => ['entity_embed' => ['status' => TRUE]],
    ])->save();
    ParagraphsType::create(['id' => 'text', 'label' => 'Text'])->save();
    $this->addTextField('paragraph', 'text');
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $this->addTextField('node', 'page');
    $this->optIn('page');
    $this->setUpCurrentUser([], [], TRUE);
  }

  /**
   * Adds a text field that takes any number of values.
   */
  protected function addTextField(string $entity_type, string $bundle, string $name = 'field_text'): void {
    if (!FieldStorageConfig::loadByName($entity_type, $name)) {
      FieldStorageConfig::create([
        'entity_type' => $entity_type,
        'field_name' => $name,
        'type' => 'text_long',
        'cardinality' => -1,
      ])->save();
    }
    FieldConfig::create([
      'entity_type' => $entity_type,
      'field_name' => $name,
      'bundle' => $bundle,
      'label' => 'Text',
    ])->save();
    \Drupal::service('entity_display.repository')->getFormDisplay($entity_type, $bundle)
      ->setComponent($name, ['type' => 'text_textarea'])
      ->save();
  }

  /**
   * Lets a content type adopt embedded paragraphs.
   */
  protected function optIn(string $type): void {
    NodeType::load($type)
      ->setThirdPartySetting('paragraphs_inline_entity_form_extras', 'adopt_embedded_paragraphs', TRUE)
      ->save();
  }

  /**
   * Creates a paragraph without a parent.
   */
  protected function createParagraph(string $text = 'Hello'): ParagraphInterface {
    $paragraph = Paragraph::create([
      'type' => 'text',
      'field_text' => ['value' => $text, 'format' => 'embed'],
    ]);
    $paragraph->save();
    return $paragraph;
  }

  /**
   * Creates a paragraph in a carrier, like the embed form does.
   */
  protected function createCarrier(string $text = 'Hello'): ParagraphInterface {
    $carrier = Paragraph::create([
      'type' => 'paragraphs_ief_carrier',
      'field_ief_workpiece' => $this->createParagraph($text),
    ]);
    $carrier->save();
    return $carrier;
  }

  /**
   * Gets the tag that the editor adds for an embedded paragraph.
   */
  protected function embed(ParagraphInterface $paragraph): string {
    return '<drupal-entity data-embed-button="paragraphs_inline_entity_form" data-entity-embed-display="view_mode:paragraph.preview" data-entity-type="paragraph" data-entity-uuid="' . $paragraph->uuid() . '"></drupal-entity>';
  }

  /**
   * Saves a page with the given text values.
   */
  protected function savePage(array $texts, ?NodeInterface $node = NULL): NodeInterface {
    $node ??= Node::create(['type' => 'page', 'title' => 'Page', 'uid' => 1]);
    $node->set('field_text', array_map(static fn(string $text) => ['value' => $text, 'format' => 'embed'], $texts));
    $node->save();
    return $this->reload($node);
  }

  /**
   * Loads an entity from the database again.
   *
   * @template T of \Drupal\Core\Entity\EntityInterface
   *
   * @param T $entity
   *   The entity.
   *
   * @return T
   *   The stored entity.
   */
  protected function reload($entity) {
    foreach (['node', 'paragraph'] as $type) {
      \Drupal::entityTypeManager()->getStorage($type)->resetCache();
    }
    return \Drupal::entityTypeManager()->getStorage($entity->getEntityTypeId())->load($entity->id());
  }

  /**
   * Gets the IDs of the paragraphs that a node has adopted.
   */
  protected function adoptedIds(NodeInterface $node): array {
    return array_map('intval', array_column($node->get('field_embedded_paragraphs')->getValue(), 'target_id'));
  }

  /**
   * Checks that a paragraph belongs to a node.
   */
  protected function assertParent(NodeInterface $node, ParagraphInterface $paragraph): void {
    $paragraph = $this->reload($paragraph);
    $this->assertSame('node', $paragraph->get('parent_type')->value);
    $this->assertSame($node->id(), $paragraph->get('parent_id')->value);
    $this->assertSame('field_embedded_paragraphs', $paragraph->get('parent_field_name')->value);
    $this->assertContains((int) $paragraph->id(), $this->adoptedIds($node));
  }

  /**
   * Requests a page, or submits a form if there are values.
   */
  protected function request(string $path, array $post = []): Response {
    return \Drupal::service('http_kernel')->handle(Request::create($path, $post ? 'POST' : 'GET', $post));
  }

  /**
   * Gets the values that a browser would submit for the form in a page.
   */
  protected function formValues(string $html): array {
    $xpath = new \DOMXPath(Html::load($html));
    $pairs = [];
    /** @var \DOMElement $element */
    foreach ($xpath->query('//input[@name] | //textarea[@name] | //select[@name]') as $element) {
      $type = $element->getAttribute('type');
      if ($type === 'submit' || $type === 'image' || ($type === 'checkbox' && !$element->hasAttribute('checked'))) {
        continue;
      }
      $value = match ($element->nodeName) {
        'textarea' => ltrim($element->textContent, "\n"),
        'select' => $xpath->evaluate('string(.//option[@selected]/@value)', $element),
        default => $element->getAttribute('value'),
      };
      $pairs[] = urlencode($element->getAttribute('name')) . '=' . urlencode($value);
    }
    parse_str(implode('&', $pairs), $values);
    return $values;
  }

}
