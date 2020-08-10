<?php

namespace Drupal\contacts_jobs_commerce\EventSubscriber;

use Drupal\contacts_jobs\Event\JobPostingFlowEvent;
use Drupal\contacts_jobs\JobPostingStep;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Subscriber for adding commerce steps to the job posting flow.
 */
class CommerceJobPostingFlowSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      JobPostingFlowEvent::NAME => ['addCommerceSteps'],
    ];
  }

  /**
   * Add the commerce step to the flow.
   *
   * @param \Drupal\contacts_jobs\Event\JobPostingFlowEvent $event
   *   The job posting flow event.
   */
  public function addCommerceSteps(JobPostingFlowEvent $event) {
    // Payment is not relevant for the edit workflow.
    if ($event->getWorkflow() === 'edit') {
      return;
    }

    $event->addStep('payment', new JobPostingStep(
      'contacts_jobs_commerce.contacts_job.payment',
      $event->getWorkflow() === 'repost' ?
        new TranslatableMarkup('Pay to repost your advert') :
        new TranslatableMarkup('Pay for your advert'),
      // Payment should always be near the end.
      50,
      NULL,
      NULL,
      ['workflow' => $event->getWorkflow()]
    ));
  }

}
