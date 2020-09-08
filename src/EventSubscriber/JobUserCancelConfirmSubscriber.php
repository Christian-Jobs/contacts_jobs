<?php

namespace Drupal\contacts_jobs\EventSubscriber;

use Drupal\contacts\Event\UserCancelConfirmationEvent;
use Drupal\Core\Database\Connection;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber invoked on user cancel confirmation form.
 *
 * Provides additional information, confirmations and errors about the
 * cancellation based on contacts jobs.
 *
 * @package Drupal\contacts_jobs\EventSubscriber
 */
class JobUserCancelConfirmSubscriber implements EventSubscriberInterface {

  use StringTranslationTrait;

  /**
   * The database connection for the Drupal Commerce tables.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * JobUserCancelConfirmSubscriber constructor.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Invoked when a user cancel form is created.
   *
   * @param \Drupal\contacts\Event\UserCancelConfirmationEvent $event
   *   The event representing the user cancel confirmation.
   */
  public function onCancelConfirm(UserCancelConfirmationEvent $event) {
    $user = $event->getUser();

    // Check for any contacts jobs for the event user.
    $query = $this->database->select('contacts_job', 'cj');
    $query->fields('cj', ['id']);
    $query->condition('cj.uid', $user->id());
    $user_vacancies = $query->execute()->fetchAll();
    if (count($user_vacancies)) {
      $error = $this->formatPlural(
        count($user_vacancies),
        '%user has posted a job vacancy',
        '%user has posted %count job vacancies',
        ['%count' => count($user_vacancies), '%user' => $user->label()],
      );
      $event->addError($error);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events[UserCancelConfirmationEvent::NAME][] = ['onCancelConfirm'];
    return $events;
  }

}
