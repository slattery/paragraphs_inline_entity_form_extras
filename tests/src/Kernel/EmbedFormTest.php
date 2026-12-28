<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the forms that add and edit embedded paragraphs.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class EmbedFormTest extends EmbedTestBase {

  /**
   * The page with the form that adds a paragraph.
   */
  protected const string ADD = '/entity-browser/iframe/paragraph_items?uuid=test&original_path=/entity-embed/dialog/embed/paragraphs_inline_entity_form';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::service('module_installer')->install(['paragraphs_test']);
    ParagraphsType::load('text')
      ->set('behavior_plugins', ['test_text_color' => ['enabled' => TRUE]])
      ->save();
  }

  /**
   * Checks that a form has tabs that paragraphs.admin.js can use.
   */
  protected function assertTabs(string $html, string $form_id): void {
    $document = new \DOMDocument();
    libxml_use_internal_errors(TRUE);
    $document->loadHTML($html);
    $xpath = new \DOMXPath($document);
    $wrapper = '//div[@id="' . $form_id . '-add-more-wrapper" and contains(@class, "paragraphs-tabs-wrapper") and not(ancestor::*[contains(@class, "paragraphs-nested")])]';
    $this->assertCount(1, $xpath->query($wrapper . '/ul/li[contains(@class, "paragraphs_content_tab")]'));
    $this->assertCount(1, $xpath->query($wrapper . '/ul/li[contains(@class, "paragraphs_behavior_tab")]'));
    $this->assertGreaterThan(0, $xpath->query($wrapper . '//*[contains(@class, "paragraphs-behavior")]')->length);
    // The buttons of the form are not inside the tabs.
    $this->assertCount(1, $xpath->query('//*[@data-drupal-selector="edit-actions"]'));
    $this->assertCount(0, $xpath->query($wrapper . '//*[@data-drupal-selector="edit-actions"]'));
  }

  /**
   * Opens the form for a new paragraph.
   */
  protected function openAddForm(string $type): string {
    $values = $this->formValues($this->request(self::ADD)->getContent());
    $response = $this->request(self::ADD, ['selected_bundle' => $type, 'op' => 'Text'] + $values);
    $this->assertSame(200, $response->getStatusCode());
    return $response->getContent();
  }

  /**
   * Tests adding a paragraph with a behavior.
   */
  public function testAdd(): void {
    $html = $this->openAddForm('text');
    $this->assertTabs($html, 'entity-browser-paragraph-items-form');

    $values = $this->formValues($html);
    $item = &$values['inline_entity_form']['field_ief_workpiece'][0];
    $item['subform']['field_text'][0] = ['value' => 'Added', 'format' => 'embed'];
    $item['behavior_plugins']['test_text_color']['text_color'] = 'red';
    $this->request(self::ADD, ['selected_bundle' => 'text', 'op' => 'Save paragraph'] + $values);

    $ids = \Drupal::entityQuery('paragraph')
      ->condition('type', 'paragraphs_ief_carrier')
      ->accessCheck(FALSE)
      ->execute();
    $this->assertCount(1, $ids);
    $paragraph = Paragraph::load(reset($ids))->get('field_ief_workpiece')->entity;
    $this->assertInstanceOf(ParagraphInterface::class, $paragraph);
    $this->assertSame('text', $paragraph->bundle());
    $this->assertSame('Added', $paragraph->get('field_text')->value);
    $this->assertSame('red', $paragraph->getBehaviorSetting('test_text_color', 'text_color'));
  }

  /**
   * Tests a paragraph type whose form display was never saved.
   */
  public function testTypeWithoutFormDisplay(): void {
    ParagraphsType::create(['id' => 'empty', 'label' => 'Empty'])->save();
    $this->assertStringContainsString('paragraph-type--empty', $this->openAddForm('empty'));
  }

  /**
   * Tests the form that edits an embedded paragraph.
   */
  public function testEdit(): void {
    $carrier = $this->createCarrier();
    $response = $this->request("/entity_browser/paragraph/{$carrier->id()}/edit?_wrapper_format=drupal_ajax");
    // The commands are in a textarea if this is not an XMLHttpRequest.
    $xpath = new \DOMXPath(Html::load($response->getContent()));
    $commands = json_decode($xpath->evaluate('string(//textarea)') ?: $response->getContent(), TRUE);
    $dialog = array_values(array_filter($commands, static fn(array $command) => $command['command'] === 'openDialog'));
    $this->assertTabs($dialog[0]['data'], 'paragraph-paragraphs-ief-carrier-edit-form');
  }

  /**
   * Tests that a carrier only shows the paragraph in it.
   */
  public function testView(): void {
    $build = \Drupal::entityTypeManager()->getViewBuilder('paragraph')->view($this->createCarrier('Shown'));
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('paragraph--type--text', $html);
    $this->assertStringNotContainsString('paragraph--type--paragraphs-ief-carrier', $html);
  }

}
