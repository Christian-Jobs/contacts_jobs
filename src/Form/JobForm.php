<?php

namespace Drupal\contacts_jobs\Form;

use Drupal\Component\Render\MarkupInterface;
use Drupal\contacts_jobs\Entity\JobInterface;
use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\user\UserInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form controller for Job edit forms.
 *
 * @ingroup contacts_jobs
 */
class JobForm extends ContentEntityForm {

  use JobPostingFlowFormTrait;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    /** @var static $form */
    $form = parent::create($container);
    $form->flowManager = $container->get('contacts_jobs.job_posting_flow_manager');
    $form->currentUser = $container->get('current_user');
    $form->setMessenger($container->get('messenger'));
    return $form;
  }

  /**
   * Page title callback for the repost form.
   *
   * @param \Drupal\contacts_jobs\Entity\JobInterface $contacts_job
   *   The job being reposted.
   *
   * @return \Drupal\Component\Render\MarkupInterface
   *   The page title.
   */
  public function repostTitle(JobInterface $contacts_job): MarkupInterface {
    if ($contacts_job->isPublished()) {
      return new TranslatableMarkup('Extend @title', ['@title' => $contacts_job->label()]);
    }
    elseif ($contacts_job->getPublishStartTime()) {
      return new TranslatableMarkup('Re-post @title', ['@title' => $contacts_job->label()]);
    }
    else {
      return new TranslatableMarkup('Post @title', ['@title' => $contacts_job->label()]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    if ($redirect = $this->buildSteps($form, $this->entity)) {
      return $redirect;
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function form(array $form, FormStateInterface $form_state) {
    $form = parent::form($form, $form_state);

    /** @var \Drupal\contacts_jobs\Entity\Job $job */
    $job = $this->entity;

    if (isset($form['job_type'])) {
      $type_paid_state = [
        'visible' => [
          ':input[name=job_type]' => ['value' => 'paid'],
        ],
      ];
      if (isset($form['job_salary'])) {
        $form['job_salary']['#states'] = $type_paid_state;
      }
      if (isset($form['job_salary_max'])) {
        $form['job_salary_max']['#states'] = $type_paid_state;
      }
    }

    if (isset($form['job_hours']) && isset($form['job_hours_per_week'])) {
      $form['job_hours_per_week']['#states'] = [
        'visible' => [
          ':input[name=job_hours]' => ['value' => 'part_time'],
        ],
      ];
    }

    // Fix the closing date description.
    if (isset($form['closing'])) {
      $form['closing']['widget'][0]['value']['#description'] = $form['closing']['widget']['#description'];

      if (!$form['closing']['widget'][0]['value']['#default_value'] && !$form_state->getUserInput()) {
        $form['closing']['widget'][0]['value']['#value'] = [
          'date' => NULL,
          'time' => '23:59:59',
        ];
      }
    }

    // Display a warning if withdrawn.
    if ($this->flowManager->getActiveWorkflow() == 'update' && $job->isWithdrawn()) {
      $this->messenger->addWarning($this->t('This job has been withdrawn.'));
    }

    // Show organisations as a select if we don't have global edit permission.
    if (!$this->currentUser->hasPermission('edit job entities')) {
      $options = [];

      // The current organisation.
      /** @var \Drupal\user\UserInterface|null $org */
      if ($org = $this->entity->get('organisation')->entity) {
        $options[$org->id()] = new TranslatableMarkup('@label (current)', [
          '@label' => $org->label(),
        ]);
      }

      /** @var \Drupal\user\UserInterface $user */
      $user = $this->entityTypeManager
        ->getStorage('user')
        ->load($this->currentUser->id());
      $options += $this->getOrganisationOptions($user);

      $form['organisation']['widget'][0]['target_id']['#type'] = 'select';
      $form['organisation']['widget'][0]['target_id']['#options'] = $options;
      $form['organisation']['widget'][0]['target_id']['#size'] = 1;
      if (isset($form['organisation']['widget'][0]['target_id']['#default_value'])) {
        $form['organisation']['widget'][0]['target_id']['#default_value'] = $form['organisation']['widget'][0]['target_id']['#default_value']->id();
      }
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  protected function actions(array $form, FormStateInterface $form_state) {
    $actions = parent::actions($form, $form_state);
    $this->flowManager->actions($actions, $form, $form_state, $this->steps, $this->entity);

    if ($this->flowManager->getActiveWorkflow()) {
      unset($actions['delete']);
    }

    return $actions;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state) {
    // Store the saved job on the form state for the flow manager submission
    // handlers.
    $result = parent::save($form, $form_state);
    $form_state->set('job', $this->entity);

    // If we're not in an active workflow, we should set a message and redirect.
    if (!$this->flowManager->getActiveWorkflow()) {
      $this->messenger->addMessage($this->t('Your changes to %job have been saved.', ['%job' => $this->entity->label()]));
      $form_state->setRedirect('entity.contacts_job.canonical', ['contacts_job' => $this->entity->id()]);
    }

    return $result;
  }

  /**
   * Get the organisation options for a user.
   *
   * @param \Drupal\user\UserInterface $user
   *   The user.
   *
   * @return array
   *   The options - labels keyed by ID.
   */
  protected function getOrganisationOptions(UserInterface $user): array {
    $options = [];

    if (!$user->isAnonymous()) {
      /** @var \Drupal\contacts_group\Plugin\Field\FieldType\GroupMembershipItem $membership */
      foreach ($user->organisations as $membership_item) {
        /** @var \Drupal\group\GroupMembership $membership */
        $membership = $membership_item->membership;
        $allowed = FALSE;
        foreach ($membership->getRoles() as $role) {
          if ($role->id() == 'contacts_org-member') {
            $allowed = TRUE;
            break;
          }
        }
        if ($allowed) {
          $org = $membership->getGroup()->contacts_org->entity;
          $options[$org->id()] = $org->label();
        }
      }
    }

    asort($options);
    return $options;
  }

}
