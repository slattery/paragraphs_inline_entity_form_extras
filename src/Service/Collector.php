<?php

declare(strict_types=1);

namespace Drupal\paragraphs_inline_entity_form_extras\Service;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\filter\FilterFormatInterface;
use Drupal\filter\FilterPluginManager;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\paragraphs_inline_entity_form_extras\Plugin\Filter\EmbeddedParagraphsCollector;

/**
 * Finds the paragraphs embedded in the text of a node and adopts them.
 */
class Collector {

  /**
   * The field that refers to the adopted paragraphs.
   */
  protected const string FIELD_NAME = 'field_embedded_paragraphs';

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected FilterPluginManager $filterManager,
  ) {}

  /**
   * Makes a node the parent of the embedded paragraphs that have no parent.
   *
   * This does not save the node, because it runs when the node is being saved.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $node
   *   The node.
   *
   * @return string[]
   *   The UUIDs of the adopted paragraphs.
   */
  public function adoptParagraphsFromNode(ContentEntityInterface $node): array {
    if (!$node->hasField(self::FIELD_NAME)) {
      return [];
    }
    $uuids = $this->collectUuids($node);
    return $uuids ? $this->adoptParagraphs($uuids, $node) : [];
  }

  /**
   * Finds the paragraphs embedded in an entity and the paragraphs in its fields.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   A node, paragraph or library item.
   * @param \SplObjectStorage|null $seen
   *   The entities that were searched before, so that library items that contain
   *   each other do not cause endless recursion.
   *
   * @return string[]
   *   The UUIDs, keyed by UUID.
   */
  protected function collectUuids(ContentEntityInterface $entity, ?\SplObjectStorage $seen = NULL): array {
    $seen ??= new \SplObjectStorage();
    if ($seen->contains($entity)) {
      return [];
    }
    $seen->attach($entity);

    $uuids = [];
    foreach ($entity->getFieldDefinitions() as $name => $definition) {
      if ($name === self::FIELD_NAME) {
        continue;
      }
      switch ($definition->getType()) {
        case 'entity_reference_revisions':
        case 'entity_reference':
          $target = $definition->getType() === 'entity_reference' ? 'paragraphs_library_item' : 'paragraph';
          if ($definition->getSetting('target_type') === $target) {
            /** @var \Drupal\Core\Field\EntityReferenceFieldItemListInterface $items */
            $items = $entity->get($name);
            foreach ($items->referencedEntities() as $child) {
              $uuids += $this->collectUuids($child, $seen);
            }
          }
          break;

        case 'text_long':
        case 'text_with_summary':
          $uuids += $this->collectUuidsFromText($entity, $name);
          break;
      }
    }
    return $uuids;
  }

  /**
   * Finds the paragraphs embedded in a text field.
   *
   * Only text formats that show embedded entities are searched.
   *
   * @return string[]
   *   The UUIDs, keyed by UUID.
   */
  protected function collectUuidsFromText(ContentEntityInterface $entity, string $field_name): array {
    $uuids = [];
    foreach ($entity->get($field_name)->getValue() as $value) {
      if (!$this->showsEmbeds($value['format'] ?? NULL)) {
        continue;
      }
      $filter = $this->filterManager->createInstance('embedded_paragraphs_collector');
      assert($filter instanceof EmbeddedParagraphsCollector);
      $filter->process(($value['value'] ?? '') . ($value['summary'] ?? ''), $entity->language()->getId());
      $found = $filter->getParagraphUuids();
      $uuids += array_combine($found, $found);
    }
    return $uuids;
  }

  /**
   * Checks whether a text format shows embedded entities.
   */
  protected function showsEmbeds(?string $format_id): bool {
    if ($format_id === NULL) {
      return FALSE;
    }
    $format = $this->entityTypeManager->getStorage('filter_format')->load($format_id);
    return $format instanceof FilterFormatInterface
      && $format->filters()->has('entity_embed')
      && $format->filters('entity_embed')->getConfiguration()['status'];
  }

  /**
   * Adds the paragraphs that have no parent to the field of the node.
   *
   * The field makes the node their parent when the node has been saved.
   *
   * @return string[]
   *   The UUIDs of the paragraphs without a parent.
   *
   * @see \Drupal\entity_reference_revisions\Plugin\Field\FieldType\EntityReferenceRevisionsItem::postSave()
   */
  protected function adoptParagraphs(array $uuids, ContentEntityInterface $node): array {
    $field = $node->get(self::FIELD_NAME);
    $existing = array_column($field->getValue(), 'target_id');
    $adopted = [];
    $storage = $this->entityTypeManager->getStorage('paragraph');
    foreach ($uuids as $uuid) {
      $paragraphs = $storage->loadByProperties(['uuid' => $uuid]);
      $paragraph = reset($paragraphs);
      assert($paragraph instanceof ParagraphInterface);
      if (!$paragraph->get('parent_id')->isEmpty()) {
        continue;
      }
      if (!in_array($paragraph->id(), $existing)) {
        $field->appendItem($paragraph);
      }
      $adopted[] = $uuid;
    }
    return $adopted;
  }

}
