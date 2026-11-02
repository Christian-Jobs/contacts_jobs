<?php

namespace Drupal\Tests\contacts_jobs_commerce\Unit;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\contacts_jobs\JobPostingFlowManager;
use Drupal\contacts_jobs_commerce\Form\PaymentProcessForm;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Tests\UnitTestCase;

/**
 * Covers payment callback workflow and missing-order handling.
 *
 * @group contacts_jobs_commerce
 */
class PaymentProcessReadinessTest extends UnitTestCase {

  /**
   * Tests callbacks retain the active workflow for returning payment providers.
   */
  public function testCallbackWorkflow(): void {
    $order = $this->createMock(OrderInterface::class);
    $order->method('id')->willReturn(42);
    $manager = $this->createMock(JobPostingFlowManager::class);
    $manager->method('getActiveWorkflow')->willReturn('repost');
    $form = new class($order, $manager) extends PaymentProcessForm {

      public function __construct(OrderInterface $order, JobPostingFlowManager $manager) {
        $this->order = $order;
        $this->flowManager = $manager;
      }

      /**
       * Exposes callback URLs for assertions.
       */
      public function callbackUrls(): array {
        return [$this->buildReturnUrl(), $this->buildCancelUrl()];
      }

    };
    foreach ($form->callbackUrls() as $url) {
      $this->assertSame(['commerce_order' => 42, 'workflow' => 'repost'], $url->getRouteParameters());
      $this->assertTrue($url->getOption('absolute'));
    }
  }

  /**
   * A missing draft order produces the domain error, not a PHP type error.
   */
  public function testMissingOrder(): void {
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('loadByProperties')->willReturn([]);
    $manager = $this->createMock(EntityTypeManagerInterface::class);
    $manager->method('getStorage')->with('commerce_order')->willReturn($storage);
    $form = new class($manager) extends PaymentProcessForm {

      public function __construct(EntityTypeManagerInterface $manager) {
        $this->entityTypeManager = $manager;
      }

      /**
       * Exercises the order lookup.
       */
      public function findOrder(JobInterface $job): void {
        $this->getOrderForJob($job);
      }

    };
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Unable to find the order for this job.');
    $form->findOrder($this->createMock(JobInterface::class));
  }

}
