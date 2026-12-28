<?php

declare(strict_types=1);

namespace Drupal\paragraphs_inline_entity_form_extras\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Drupal\paragraphs\ParagraphInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Finds the paragraphs that are embedded in a text.
 *
 * The collector service uses this filter when a node is saved. It does not
 * change the text, so it has no effect if it is enabled in a text format.
 *
 * @see \Drupal\paragraphs_inline_entity_form_extras\Service\Collector
 */
#[Filter(
  id: 'embedded_paragraphs_collector',
  title: new TranslatableMarkup('Embedded Paragraphs Collector'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  description: new TranslatableMarkup('Used when content is saved. There is no need to enable it.'),
  weight: 10,
)]
class EmbeddedParagraphsCollector extends FilterBase implements ContainerFactoryPluginInterface {

  /**
   * The UUIDs of the paragraphs in the text that was processed last.
   *
   * @var string[]
   */
  protected array $paragraphUuids = [];

  /**
   * Constructs an EmbeddedParagraphsCollector object.
   */
  final public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('logger.factory'),
    );
  }

  /**
   * Gets the paragraphs in the text that was processed last.
   *
   * @return string[]
   *   The UUIDs, each of them once.
   */
  public function getParagraphUuids(): array {
    return array_values($this->paragraphUuids);
  }

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode): FilterProcessResult {
    $this->paragraphUuids = [];
    $result = new FilterProcessResult($text);
    if (!str_contains((string) $text, 'data-entity-type')) {
      return $result;
    }

    $storage = $this->entityTypeManager->getStorage('paragraph');
    $xpath = new \DOMXPath(Html::load($text));
    /** @var \DOMElement $element */
    foreach ($xpath->query('//drupal-entity[@data-entity-type="paragraph" and @data-entity-uuid]') as $element) {
      // Old embeds can have an ID instead of a UUID.
      if ($uuid = $element->getAttribute('data-entity-uuid')) {
        $paragraphs = $storage->loadByProperties(['uuid' => $uuid]);
        $paragraph = reset($paragraphs);
      }
      else {
        $paragraph = $storage->load($element->getAttribute('data-entity-id'));
      }

      if ($paragraph instanceof ParagraphInterface) {
        $this->paragraphUuids[$paragraph->uuid()] = $paragraph->uuid();
        $result->addCacheableDependency($paragraph);
      }
      else {
        $this->loggerFactory->get('entity')->error('The embedded paragraph %id does not exist.', [
          '%id' => $uuid ?: $element->getAttribute('data-entity-id'),
        ]);
      }
    }
    return $result;
  }

}
