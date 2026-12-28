<?php

declare(strict_types=1);

namespace Drupal\Tests\paragraphs_inline_entity_form_extras\Kernel;

use Drupal\Core\Config\PreExistingConfigException;
use Drupal\KernelTests\KernelTestBase;
use Drupal\paragraphs\Entity\ParagraphsType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('paragraphs_inline_entity_form_extras')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs with only its declared dependencies.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    \Drupal::service('module_installer')->install(['paragraphs_inline_entity_form_extras']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('paragraphs_inline_entity_form_extras'));
    $this->assertNotNull(ParagraphsType::load('paragraphs_ief_carrier'));

    \Drupal::service('module_installer')->uninstall(['paragraphs_inline_entity_form_extras']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('paragraphs_inline_entity_form_extras'));
    $this->assertNotNull(ParagraphsType::load('paragraphs_ief_carrier'), 'The carrier stays, because content uses it.');

    // The configuration that stays has to be deleted first.
    $this->expectException(PreExistingConfigException::class);
    \Drupal::service('module_installer')->install(['paragraphs_inline_entity_form_extras']);
  }

}
