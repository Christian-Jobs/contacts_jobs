<?php

namespace Drupal\Tests\contacts_jobs_commerce\Kernel;

use Drupal\Core\Entity\EntityDefinitionUpdateManagerInterface;
use Drupal\Core\Field\FieldDefinitionListenerInterface;
use Drupal\KernelTests\KernelTestBase;

/**
 * Tests field installation outside configuration synchronization.
 *
 * @group contacts_jobs_commerce
 */
class InstallReadinessTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'field', 'options'];

  /**
   * Installs the order and product fields with their concrete target bundles.
   */
  public function testInstallFields(): void {
    require_once __DIR__ . '/../../../contacts_jobs_commerce.install';
    $installed = [];
    $manager = $this->createMock(EntityDefinitionUpdateManagerInterface::class);
    $manager->expects($this->exactly(4))->method('installFieldStorageDefinition');
    $listener = $this->createMock(FieldDefinitionListenerInterface::class);
    $listener->expects($this->exactly(4))->method('onFieldDefinitionCreate')
      ->willReturnCallback(function ($definition) use (&$installed): void {
        $installed[$definition->getName()] = [$definition->getTargetEntityTypeId(), $definition->getTargetBundle()];
      });
    $this->container->set('entity.definition_update_manager', $manager);
    $this->container->set('field_definition.listener', $listener);

    contacts_jobs_commerce_install(FALSE);
    $this->assertSame(['commerce_order', 'contacts_job'], $installed['cj_placed_by']);
    foreach (['cj_post_duration', 'cj_promoted_duration', 'cj_allowed_workflows'] as $name) {
      $this->assertSame(['commerce_product', 'contacts_job_posting'], $installed[$name]);
    }
  }

}
