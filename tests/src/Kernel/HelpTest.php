<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'help'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->installSchema('user', ['users_data']);
    $this->container->get('module_installer')->install(['paragraphs_inline_entity_form_extras']);
    $this->container = \Drupal::getContainer();
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/paragraphs_inline_entity_form_extras.embedded_paragraphs"',
      $this->getPage('/admin/help/paragraphs_inline_entity_form_extras'),
    );
  }

  /**
   * Tests the help topic.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/paragraphs_inline_entity_form_extras.embedded_paragraphs');
    $this->assertStringContainsString('Embedding paragraphs in text', $html);
    $this->assertStringContainsString('Adopt embedded paragraphs', $html);
  }

}
