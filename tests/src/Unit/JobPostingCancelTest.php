<?php

namespace Drupal\Tests\contacts_jobs\Unit;

use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\contacts_jobs\JobPostingFlowManager;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Url;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Tests cancellation destinations across the CJ posting flow.
 *
 * @group contacts_jobs
 */
class JobPostingCancelTest extends UnitTestCase {

  /**
   * Tests cancellation hooks without changing existing destination precedence.
   *
   * @dataProvider cancelProvider
   */
  public function testCancellation(?string $route, ?string $destination, ?bool $new, bool $hook, ?string $expected): void {
    $container = new ContainerBuilder();
    $validator = $this->createMock(PathValidatorInterface::class);
    $validator->method('getUrlIfValidWithoutAccessCheck')->willReturn(FALSE);
    $container->set('path.validator', $validator);
    \Drupal::setContainer($container);
    $request = new Request($destination === NULL ? [] : ['destination' => $destination]);
    $stack = new RequestStack();
    $stack->push($request);
    $modules = $this->createMock(ModuleHandlerInterface::class);
    $modules->expects($hook ? $this->once() : $this->never())
      ->method('invokeAll')
      ->with('contacts_jobs_alter_cancel_route', $this->anything())
      ->willReturnCallback(function ($name, array $args) use ($route) {
        $this->assertSame('view.contacts_jobs_list.listings', $args[0]);
        $args[0] = $route;
        return [];
      });
    $manager = new JobPostingFlowManager($stack, $this->createMock(RouteMatchInterface::class), $this->createMock(EventDispatcherInterface::class), $modules);
    $job = NULL;
    if ($new !== NULL) {
      $job = $this->createMock(JobInterface::class);
      $job->method('isNew')->willReturn($new);
      $job->method('toUrl')->willReturn(Url::fromRoute('entity.contacts_job.canonical', ['contacts_job' => 123]));
    }
    $actions = [];
    $manager->actions($actions, [], new FormState(), NULL, $job);
    if ($expected === NULL) {
      $this->assertArrayNotHasKey('cancel', $actions);
    }
    elseif ($destination !== NULL) {
      $this->assertSame('base:' . ltrim($destination, '/'), $actions['cancel']['#url']->getUri());
    }
    else {
      $this->assertSame($expected, $actions['cancel']['#url']->getRouteName());
      if ($new === FALSE) {
        $this->assertSame(['contacts_job' => 123], $actions['cancel']['#url']->getRouteParameters());
      }
    }
  }

  /**
   * Cancellation scenarios, including forms before a job entity exists.
   */
  public static function cancelProvider(): array {
    return [
      'default' => ['view.contacts_jobs_list.listings', NULL, TRUE, TRUE, 'view.contacts_jobs_list.listings'],
      'custom' => ['user.page', NULL, TRUE, TRUE, 'user.page'],
      'before job creation' => ['user.page', NULL, NULL, TRUE, 'user.page'],
      'disabled' => [NULL, NULL, TRUE, TRUE, NULL],
      'explicit destination' => [NULL, '/dashboard', TRUE, FALSE, '/dashboard'],
      'existing job' => [NULL, NULL, FALSE, FALSE, 'entity.contacts_job.canonical'],
    ];
  }

}
