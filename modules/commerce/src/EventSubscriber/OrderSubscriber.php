<?php

namespace Drupal\contacts_jobs_commerce\EventSubscriber;

use Drupal\commerce_order\Event\OrderEvent;
use Drupal\commerce_order\Event\OrderEvents;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Contacts Jobs Commerce Orders subscriber.
 */
class OrderSubscriber implements EventSubscriberInterface {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected $time;

  /**
   * Constructs event subscriber.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, TimeInterface $time) {
    $this->entityTypeManager = $entity_type_manager;
    $this->time = $time;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      OrderEvents::ORDER_PAID => 'onPaid',
    ];
  }

  /**
   * Set the publish start and end on the job upon payment.
   *
   * @param \Drupal\commerce_order\Event\OrderEvent $event
   *   The event.
   */
  public function onPaid(OrderEvent $event) {
    $order = $event->getOrder();
    if ($order->bundle() != 'contacts_job') {
      return;
    }

    /** @var \Drupal\contacts_jobs\Entity\JobInterface $job */
    $job = $order->get('contacts_job')->entity;

    /** @var \Drupal\commerce_order\Entity\OrderItemInterface $order_item */
    $order_item = $order->get('order_items')->get(0)->entity;
    $product_variation = $order_item->getPurchasedEntity();
    $product = $product_variation->getProduct();

    // Get the posting duration.
    $post_duration = $product->get('cj_post_duration')->value;

    // If the job is already published, and the publish end is in the future,
    // extend the publish end by the posting duration. Otherwise, use now's
    // time.
    if ($job->isPublished() && $job->getPublishEndTime() > $this->time->getRequestTime()) {
      $start_timestamp = $job->getPublishEndTime();
    }
    else {
      $start_timestamp = $this->time->getRequestTime();
    }

    // Clear any withdrawn flag.
    $job->setWithdrawn(FALSE);

    // Set the publish start time if it's not already set.
    if (!$job->getPublishStartTime()) {
      $job->setPublishStartTime($this->time->getRequestTime());
    }

    $end = DrupalDateTime::createFromTimestamp($start_timestamp)
      ->add(new \DateInterval($post_duration));
    $job->setPublishEndTime($end->getTimestamp());

    // Check if we should promote the job.
    if ($promoted_duration = $product->get('cj_promoted_duration')->value) {
      // Promotion starts at the later of the publish start and now.
      $start_timestamp = max($job->getPublishStartTime(), $this->time->getRequestTime());
      $job->setPromotedStartTime($start_timestamp);

      $end = DrupalDateTime::createFromTimestamp($start_timestamp)
        ->add(new \DateInterval($promoted_duration));
      $job->setPromotedEndTime($end->getTimestamp());
    }

    $job->save();
  }

}
